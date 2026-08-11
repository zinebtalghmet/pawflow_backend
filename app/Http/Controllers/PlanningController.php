<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\DayOfWeek;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\User;
use App\Notifications\AppointmentStatusChanged;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Epic 6 — Planning vétérinaire (US-20 → US-22).
 *
 * Le planning n'affiche que les rendez-vous qui occupent vraiment une place
 * (créneau proposé, confirmé ou terminé — c'est le scope « scheduled »). Les
 * demandes en cours d'analyse n'ont pas encore de créneau : elles sont dans
 * l'Epic 3.
 *
 * Accès : vétérinaire ou administrateur uniquement.
 */
class PlanningController extends Controller
{
    use AuthorizesRequests;

    /** Durée d'un rendez-vous quand la colonne n'est pas remplie. */
    private const DEFAULT_DURATION = 30;

    /** US-20 : rendez-vous du jour et de la semaine. */
    public function index(Request $request): View
    {
        $user = $this->authorizeVeterinarian($request);

        // Deux affichages possibles : la journée (par défaut) ou la semaine.
        $mode = 'day';

        if ($request->query('view') === 'week') {
            $mode = 'week';
        }

        $date = $this->resolveDate($request->query('date'));
        $veterinarianId = $this->resolveVeterinarianId($request, $user);

        // Le premier et le dernier jour affichés.
        if ($mode === 'week') {
            $start = $date->copy()->startOfWeek();
            $end = $date->copy()->endOfWeek();
        } else {
            $start = $date->copy();
            $end = $date->copy();
        }

        $appointments = $this->plannedAppointments($veterinarianId)
            ->whereDate('scheduled_date', '>=', $start)
            ->whereDate('scheduled_date', '<=', $end)
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_time')
            ->get();

        // Une case par jour affiché : une seule pour la journée, sept pour la
        // semaine (y compris les jours vides, pour voir les trous du planning).
        $days = [];
        $day = $start->copy();

        while ($day <= $end) {
            $dayAppointments = [];

            foreach ($appointments as $appointment) {
                if ($appointment->scheduled_date !== null && $appointment->scheduled_date->isSameDay($day)) {
                    $dayAppointments[] = $appointment;
                }
            }

            $days[] = [
                'date' => $day->copy(),
                'label' => $this->dayLabel($day),
                'isToday' => $day->isToday(),
                // La vue compte les rendez-vous du jour : on lui passe une
                // collection plutôt qu'un simple tableau.
                'appointments' => new Collection($dayAppointments),
            ];

            $day = $day->copy()->addDay();
        }

        // Les flèches « précédent / suivant » et le titre de la page.
        if ($mode === 'week') {
            $previousDate = $date->copy()->subWeek();
            $nextDate = $date->copy()->addWeek();
            $periodLabel = 'Semaine du '.$start->format('d/m/Y').' au '.$end->format('d/m/Y');
        } else {
            $previousDate = $date->copy()->subDay();
            $nextDate = $date->copy()->addDay();
            $periodLabel = $this->dayLabel($date);
        }

        // Même définition que la page dédiée (US-21) : ni annulée, ni traitée.
        $emergencyCount = $this->emergencyQuery($veterinarianId)
            ->where('status', '!=', AppointmentStatus::Completed->value)
            ->count();

        return view('planning.index', [
            'mode' => $mode,
            'date' => $date,
            'days' => $days,
            'appointments' => $appointments,
            'previousDate' => $previousDate,
            'nextDate' => $nextDate,
            'periodLabel' => $periodLabel,
            'availabilities' => $this->availabilitiesOn($veterinarianId, $date),
            'freeSlots' => $this->freeSlots($veterinarianId, $date),
            'emergencyCount' => $emergencyCount,
            'veterinarians' => $this->selectableVeterinarians($user),
            'veterinarianId' => $veterinarianId,
        ]);
    }

    /** US-21 : identifier rapidement les urgences. */
    public function emergencies(Request $request): View
    {
        $user = $this->authorizeVeterinarian($request);
        $veterinarianId = $this->resolveVeterinarianId($request, $user);

        $emergencies = $this->emergencyQuery($veterinarianId)
            ->with(['animal.user', 'veterinarian', 'triageAssessment'])
            ->get();

        // Les urgences encore à traiter d'un côté, celles déjà traitées de
        // l'autre. La clé du tableau sert à les trier par date et par heure.
        $pending = [];
        $handled = [];

        foreach ($emergencies as $appointment) {
            $key = $this->sortKey($appointment).'-'.$appointment->id;

            if ($appointment->status === AppointmentStatus::Completed) {
                $handled[$key] = $appointment;
            } else {
                $pending[$key] = $appointment;
            }
        }

        // À traiter : de la plus proche à la plus lointaine.
        ksort($pending);
        // Déjà traitées : de la plus récente à la plus ancienne.
        krsort($handled);

        return view('planning.emergencies', [
            'pending' => new Collection(array_values($pending)),
            'handled' => new Collection(array_values($handled)),
            'veterinarians' => $this->selectableVeterinarians($user),
            'veterinarianId' => $veterinarianId,
        ]);
    }

    /** US-22 : déplacer un rendez-vous (interdit si terminé, §7). */
    public function reschedule(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeVeterinarian($request);
        // La policy refuse un rendez-vous terminé (§7) et tout rendez-vous qui
        // n'appartient pas à ce vétérinaire.
        $this->authorize('update', $appointment);

        // Chaque rendez-vous a son propre formulaire dans la page : ses erreurs
        // sont rangées dans un « sac » à part, sinon le message s'afficherait
        // sur toutes les fiches en même temps.
        $errorBag = $this->errorBag($appointment);

        // « 9:30 » est réécrit en « 09:30 » avant la vérification du format.
        $request->merge([
            'scheduled_time' => $this->normalizeTime($request->input('scheduled_time')),
        ]);

        $validated = $request->validateWithBag($errorBag, [
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['required', 'date_format:H:i'],
        ], [
            'scheduled_date.required' => 'La nouvelle date est obligatoire.',
            'scheduled_date.date' => 'La nouvelle date est invalide.',
            'scheduled_date.after_or_equal' => 'Un rendez-vous ne peut pas être déplacé dans le passé.',
            'scheduled_time.required' => 'La nouvelle heure est obligatoire.',
            'scheduled_time.date_format' => "L'heure doit être au format HH:MM.",
        ]);

        // Le nouveau créneau est-il déjà pris par un autre rendez-vous ?
        $conflict = $this->conflictingAppointment(
            $appointment,
            $validated['scheduled_date'],
            $validated['scheduled_time'],
        );

        if ($conflict !== null) {
            $otherName = 'un autre patient';

            if ($conflict->animal !== null) {
                $otherName = $conflict->animal->name;
            }

            $message = 'Ce créneau chevauche le rendez-vous de '.$otherName
                .' à '.$this->normalizeTime($conflict->scheduled_time).'.';

            return back()
                ->withErrors(['scheduled_time' => $message], $errorBag)
                ->withInput();
        }

        $newDate = Carbon::parse($validated['scheduled_date']);

        $appointment->update([
            'scheduled_date' => $newDate->toDateString(),
            'scheduled_time' => $validated['scheduled_time'],
        ]);

        // US-28 : déplacer un rendez-vous ne change pas son statut, d'où cette
        // notification écrite exprès pour le déplacement.
        $owner = $appointment->owner();

        if ($owner !== null) {
            $owner->notify(AppointmentStatusChanged::rescheduled($appointment));
        }

        // On revient sur le planning, au jour où le rendez-vous a été déplacé,
        // en gardant l'affichage et le vétérinaire choisis.
        $parameters = ['date' => $newDate->toDateString()];

        if ($request->filled('view')) {
            $parameters['view'] = $request->input('view');
        }

        if ($request->filled('veterinarian_id')) {
            $parameters['veterinarian_id'] = $request->input('veterinarian_id');
        }

        $name = 'ce patient';

        if ($appointment->animal !== null) {
            $name = $appointment->animal->name;
        }

        return redirect()
            ->route('planning.index', $parameters)
            ->with('status', 'Le rendez-vous de '.$name.' a été déplacé au '
                .$newDate->format('d/m/Y').' à '.$validated['scheduled_time'].'.');
    }

    /** US-22 : annuler un rendez-vous pour libérer le créneau. */
    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeVeterinarian($request);
        // La policy refuse un rendez-vous terminé ou déjà annulé (§7).
        $this->authorize('cancel', $appointment);

        $validated = $request->validate(
            ['cancellation_reason' => ['nullable', 'string', 'max:500']],
            ['cancellation_reason.max' => "Le motif d'annulation ne peut pas dépasser :max caractères."],
        );

        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['cancellation_reason'] ?? null,
        ]);

        // US-28 : prévenir le propriétaire de l'annulation.
        $owner = $appointment->owner();

        if ($owner !== null) {
            $owner->notify(new AppointmentStatusChanged($appointment));
        }

        $name = 'ce patient';

        if ($appointment->animal !== null) {
            $name = $appointment->animal->name;
        }

        return back()->with(
            'status',
            'Le rendez-vous de '.$name.' a été annulé, le créneau est de nouveau libre.'
        );
    }

    // --- Planning -----------------------------------------------------------

    /** Rendez-vous qui occupent une place, pour un vétérinaire donné (US-20). */
    private function plannedAppointments(?int $veterinarianId): Builder
    {
        $query = Appointment::query()
            ->scheduled()
            ->with(['animal.user', 'veterinarian', 'triageAssessment']);

        // Sans vétérinaire choisi (cas de l'admin), on garde tout le cabinet.
        if ($veterinarianId !== null) {
            $query->forVeterinarian($veterinarianId);
        }

        return $query;
    }

    /**
     * Urgences encore à l'écran du vétérinaire (US-21).
     *
     * Une urgence annulée n'a plus à l'occuper ; une urgence traitée reste
     * consultable, d'où l'absence de filtre sur « terminé ».
     */
    private function emergencyQuery(?int $veterinarianId): Builder
    {
        $query = Appointment::query()
            ->emergencies()
            ->where('status', '!=', AppointmentStatus::Cancelled->value);

        if ($veterinarianId !== null) {
            $query->forVeterinarian($veterinarianId);
        }

        return $query;
    }

    /** Horaires déclarés pour le jour de la semaine qui correspond à la date. */
    private function availabilitiesOn(?int $veterinarianId, CarbonInterface $date): Collection
    {
        if ($veterinarianId === null) {
            return new Collection;
        }

        return Availability::query()
            ->active()
            ->forVeterinarian($veterinarianId)
            ->onDay($this->dayOfWeek($date))
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Créneaux encore libres dans la journée : on découpe les plages horaires
     * déclarées en créneaux, et on enlève ceux que les rendez-vous occupent.
     *
     * Ce calcul est fait ici pour l'affichage du planning ; l'attribution
     * automatique d'un créneau (§5) reste le travail du service dédié.
     *
     * @return list<string> heures au format H:i
     */
    private function freeSlots(?int $veterinarianId, CarbonInterface $date): array
    {
        $availabilities = $this->availabilitiesOn($veterinarianId, $date);

        if ($availabilities->isEmpty()) {
            return [];
        }

        // 1) Les rendez-vous déjà posés ce jour-là, convertis en minutes depuis
        //    minuit : 9h30 devient 570.
        $booked = [];

        $appointments = $this->plannedAppointments($veterinarianId)
            ->onDate($date)
            ->whereNotNull('scheduled_time')
            ->get();

        foreach ($appointments as $appointment) {
            $duration = $appointment->duration;

            if (! $duration) {
                $duration = self::DEFAULT_DURATION;
            }

            $bookedStart = $this->minutes($appointment->scheduled_time);

            $booked[] = [
                'start' => $bookedStart,
                'end' => $bookedStart + $duration,
            ];
        }

        // 2) On découpe chaque plage horaire en créneaux et on ne garde que
        //    ceux qui ne touchent aucun rendez-vous.
        $slots = [];

        foreach ($availabilities as $availability) {
            $duration = $availability->consultation_duration;

            if ($duration < 5) {
                $duration = 5;
            }

            $start = $this->minutes($availability->start_time);
            $end = $this->minutes($availability->end_time);

            while ($start + $duration <= $end) {
                $slotEnd = $start + $duration;
                $taken = false;

                foreach ($booked as $slot) {
                    // Deux créneaux se chevauchent si chacun commence avant que
                    // l'autre ne se termine.
                    if ($slot['start'] < $slotEnd && $slot['end'] > $start) {
                        $taken = true;
                    }
                }

                if (! $taken) {
                    $slots[] = $this->formatMinutes($start);
                }

                $start = $start + $duration;
            }
        }

        // array_unique enlève les doublons si deux plages se recouvrent.
        return array_values(array_unique($slots));
    }

    /** Rendez-vous qui occupe déjà le créneau visé, s'il y en a un (US-22). */
    private function conflictingAppointment(Appointment $appointment, string $date, string $time): ?Appointment
    {
        if ($appointment->veterinarian_id === null) {
            return null;
        }

        $duration = $appointment->duration;

        if (! $duration) {
            $duration = self::DEFAULT_DURATION;
        }

        $start = $this->minutes($time);
        $end = $start + $duration;

        $others = Appointment::query()
            ->scheduled()
            ->forVeterinarian($appointment->veterinarian_id)
            ->onDate($date)
            ->where('id', '!=', $appointment->id)
            ->whereNotNull('scheduled_time')
            ->with('animal')
            ->get();

        foreach ($others as $other) {
            $otherDuration = $other->duration;

            if (! $otherDuration) {
                $otherDuration = self::DEFAULT_DURATION;
            }

            $otherStart = $this->minutes($other->scheduled_time);
            $otherEnd = $otherStart + $otherDuration;

            if ($otherStart < $end && $otherEnd > $start) {
                return $other;
            }
        }

        return null;
    }

    /** Nom du sac d'erreurs du formulaire de déplacement d'un rendez-vous. */
    public static function errorBag(Appointment $appointment): string
    {
        return 'reschedule_'.$appointment->getKey();
    }

    // --- Contrôles d'accès --------------------------------------------------

    /** Le planning est réservé au vétérinaire et à l'administrateur (US-20). */
    private function authorizeVeterinarian(Request $request): User
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if (! $user->isVeterinarian() && ! $user->isAdmin()) {
            abort(403);
        }

        return $user;
    }

    /**
     * Un vétérinaire ne voit que son propre planning. L'administrateur voit
     * tout le cabinet, avec un filtre facultatif par vétérinaire.
     */
    private function resolveVeterinarianId(Request $request, User $user): ?int
    {
        if (! $user->isAdmin()) {
            return $user->id;
        }

        $filter = (int) $request->query('veterinarian_id');

        if ($filter > 0) {
            return $filter;
        }

        return null;
    }

    /** Liste déroulante proposée à l'administrateur. */
    private function selectableVeterinarians(User $user): Collection
    {
        if (! $user->isAdmin()) {
            return new Collection;
        }

        return User::query()
            ->veterinarians()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    // --- Utilitaires --------------------------------------------------------

    /** La date demandée dans l'URL, ou aujourd'hui si elle est absente ou fausse. */
    private function resolveDate(mixed $value): Carbon
    {
        if (! is_string($value) || $value === '') {
            return Carbon::today();
        }

        // strtotime renvoie false quand le texte n'est pas une date.
        if (strtotime($value) === false) {
            return Carbon::today();
        }

        return Carbon::parse($value)->startOfDay();
    }

    /** « Lundi 03/08/2026 », sans dépendre de la langue de Carbon. */
    private function dayLabel(CarbonInterface $date): string
    {
        return $this->dayOfWeek($date)->label().' '.$date->format('d/m/Y');
    }

    private function dayOfWeek(CarbonInterface $date): DayOfWeek
    {
        return DayOfWeek::from(strtolower($date->englishDayOfWeek));
    }

    /** Clé de tri « date + heure », qui accepte les rendez-vous sans créneau. */
    private function sortKey(Appointment $appointment): string
    {
        $date = '0000-00-00';

        if ($appointment->scheduled_date !== null) {
            $date = $appointment->scheduled_date->toDateString();
        }

        $time = '00:00';

        if ($appointment->scheduled_time !== null) {
            $time = $this->normalizeTime($appointment->scheduled_time);
        }

        return $date.' '.$time;
    }

    /** « 9:30 » ou « 09:30:00 » deviennent « 09:30 ». */
    private function normalizeTime(mixed $time): mixed
    {
        if (! is_string($time) || ! str_contains($time, ':')) {
            return $time;
        }

        $parts = explode(':', $time);

        return str_pad($parts[0], 2, '0', STR_PAD_LEFT).':'.$parts[1];
    }

    /** L'heure « 09:30 » en minutes depuis minuit : 570. */
    private function minutes(?string $time): int
    {
        if ($time === null || ! str_contains($time, ':')) {
            return 0;
        }

        $parts = explode(':', $time);

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }

    /** L'inverse : 570 minutes redonnent « 09:30 ». */
    private function formatMinutes(int $minutes): string
    {
        $hours = (int) ($minutes / 60);
        $rest = $minutes % 60;

        return str_pad((string) $hours, 2, '0', STR_PAD_LEFT)
            .':'.str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
    }
}
