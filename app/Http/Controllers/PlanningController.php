<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\DayOfWeek;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\User;
use App\Notifications\AppointmentStatusChanged;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Epic 6 — Planning vétérinaire (US-20 → US-22).
 *
 * Le planning ne montre que les rendez-vous qui occupent réellement une place
 * (scope « scheduled » : créneau proposé, confirmé, terminé). Les demandes en
 * cours d'analyse n'ont pas encore de créneau et relèvent de l'Epic 3.
 *
 * Accès : vétérinaire ou administrateur uniquement.
 */
class PlanningController extends Controller
{
    use AuthorizesRequests;

    /** Durée d'un rendez-vous quand la colonne n'est pas renseignée. */
    private const DEFAULT_DURATION = 30;

    /** US-20 : rendez-vous du jour et de la semaine. */
    public function index(Request $request): View
    {
        $user = $this->authorizeVeterinarian($request);

        $mode = $request->query('view') === 'week' ? 'week' : 'day';
        $date = $this->resolveDate($request->query('date'));
        $veterinarianId = $this->resolveVeterinarianId($request, $user);

        $start = $mode === 'week' ? $date->copy()->startOfWeek() : $date->copy();
        $end = $mode === 'week' ? $date->copy()->endOfWeek() : $date->copy();

        $appointments = $this->plannedAppointments($veterinarianId)
            ->when(
                $mode === 'day',
                fn ($query) => $query->onDate($date),
                fn ($query) => $query
                    ->whereDate('scheduled_date', '>=', $start)
                    ->whereDate('scheduled_date', '<=', $end),
            )
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_time')
            ->get();

        // Une journée = une entrée ; une semaine = sept entrées, y compris vides,
        // pour que le vétérinaire voie aussi ses jours creux.
        $days = collect(range(0, (int) $start->diffInDays($end)))
            ->map(function (int $offset) use ($start, $appointments) {
                $day = $start->copy()->addDays($offset);

                return [
                    'date' => $day,
                    'label' => $this->dayLabel($day),
                    'isToday' => $day->isToday(),
                    'appointments' => $appointments->filter(
                        fn (Appointment $appointment) => $appointment->scheduled_date?->isSameDay($day)
                    )->values(),
                ];
            });

        return view('planning.index', [
            'mode' => $mode,
            'date' => $date,
            'days' => $days,
            'appointments' => $appointments,
            'previousDate' => $mode === 'week' ? $date->copy()->subWeek() : $date->copy()->subDay(),
            'nextDate' => $mode === 'week' ? $date->copy()->addWeek() : $date->copy()->addDay(),
            'periodLabel' => $mode === 'week'
                ? sprintf('Semaine du %s au %s', $start->format('d/m/Y'), $end->format('d/m/Y'))
                : $this->dayLabel($date),
            'availabilities' => $this->availabilitiesOn($veterinarianId, $date),
            'freeSlots' => $this->freeSlots($veterinarianId, $date),
            // Même définition que la vue dédiée (US-21) : ni annulée, ni traitée.
            'emergencyCount' => $this->emergencyQuery($veterinarianId)
                ->where('status', '!=', AppointmentStatus::Completed->value)
                ->count(),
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

        // À traiter d'abord, de la plus proche à la plus lointaine ; les cas déjà
        // traités restent consultables plus bas, du plus récent au plus ancien.
        [$pending, $handled] = $emergencies->partition(
            fn (Appointment $appointment) => $appointment->status !== AppointmentStatus::Completed
        );

        return view('planning.emergencies', [
            'pending' => $pending->sortBy(fn (Appointment $a) => $this->sortKey($a))->values(),
            'handled' => $handled->sortByDesc(fn (Appointment $a) => $this->sortKey($a))->values(),
            'veterinarians' => $this->selectableVeterinarians($user),
            'veterinarianId' => $veterinarianId,
        ]);
    }

    /** US-22 : déplacer un rendez-vous (interdit si terminé, §7). */
    public function reschedule(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeVeterinarian($request);
        // La policy refuse un rendez-vous terminé (§7) et tout rendez-vous qui
        // n'est pas confié à ce vétérinaire.
        $this->authorize('update', $appointment);

        $request->merge(['scheduled_time' => $this->normalizeTime($request->input('scheduled_time'))]);

        $validator = Validator::make($request->all(), [
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['required', 'date_format:H:i'],
        ], [
            'scheduled_date.required' => 'La nouvelle date est obligatoire.',
            'scheduled_date.date' => 'La nouvelle date est invalide.',
            'scheduled_date.after_or_equal' => 'Un rendez-vous ne peut pas être déplacé dans le passé.',
            'scheduled_time.required' => 'La nouvelle heure est obligatoire.',
            'scheduled_time.date_format' => "L'heure doit être au format HH:MM.",
        ]);

        $validator->after(function ($validator) use ($request, $appointment): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $conflict = $this->conflictingAppointment(
                $appointment,
                $request->input('scheduled_date'),
                $request->input('scheduled_time'),
            );

            if ($conflict !== null) {
                $validator->errors()->add('scheduled_time', sprintf(
                    'Ce créneau chevauche le rendez-vous de %s à %s.',
                    $conflict->animal?->name ?? 'un autre patient',
                    $this->normalizeTime($conflict->scheduled_time),
                ));
            }
        });

        if ($validator->fails()) {
            // Chaque rendez-vous a son propre formulaire dans la page : un sac
            // d'erreurs dédié évite d'afficher le message sur toutes les fiches.
            return back()
                ->withErrors($validator, $this->errorBag($appointment))
                ->withInput();
        }

        $validated = $validator->validated();
        $newDate = Carbon::parse($validated['scheduled_date']);

        $appointment->update([
            'scheduled_date' => $newDate->toDateString(),
            'scheduled_time' => $validated['scheduled_time'],
        ]);

        // US-28 : le statut ne change pas lors d'un déplacement, d'où la
        // notification dédiée.
        $appointment->owner()?->notify(AppointmentStatusChanged::rescheduled($appointment));

        return redirect()
            ->route('planning.index', array_filter([
                'date' => $newDate->toDateString(),
                'view' => $request->input('view'),
                'veterinarian_id' => $request->input('veterinarian_id'),
            ]))
            ->with('status', sprintf(
                'Le rendez-vous de %s a été déplacé au %s à %s.',
                $appointment->animal?->name ?? 'ce patient',
                $newDate->format('d/m/Y'),
                $validated['scheduled_time'],
            ));
    }

    /** US-22 : annuler un rendez-vous pour libérer le créneau. */
    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeVeterinarian($request);
        // La policy refuse un rendez-vous terminé ou déjà annulé (§7).
        $this->authorize('cancel', $appointment);

        $validated = $request->validate(
            ['cancellation_reason' => ['nullable', 'string', 'max:500']],
            ['cancellation_reason.max' => 'Le motif d\'annulation ne peut pas dépasser :max caractères.'],
        );

        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['cancellation_reason'] ?? null,
        ]);

        // US-28 : prévenir le propriétaire de l'annulation.
        $appointment->owner()?->notify(new AppointmentStatusChanged($appointment));

        return back()->with('status', sprintf(
            'Le rendez-vous de %s a été annulé, le créneau est de nouveau libre.',
            $appointment->animal?->name ?? 'ce patient',
        ));
    }

    // --- Planning -----------------------------------------------------------

    /** Rendez-vous occupant une place, pour un vétérinaire donné (US-20). */
    private function plannedAppointments(?int $veterinarianId)
    {
        return Appointment::query()
            ->scheduled()
            ->when($veterinarianId, fn ($query) => $query->forVeterinarian($veterinarianId))
            ->with(['animal.user', 'veterinarian', 'triageAssessment']);
    }

    /**
     * Urgences encore à l'écran du vétérinaire (US-21).
     *
     * Une urgence annulée n'a plus à mobiliser son attention ; une urgence
     * traitée reste consultable, d'où l'absence de filtre sur « completed ».
     */
    private function emergencyQuery(?int $veterinarianId)
    {
        return Appointment::query()
            ->emergencies()
            ->when($veterinarianId, fn ($query) => $query->forVeterinarian($veterinarianId))
            ->where('status', '!=', AppointmentStatus::Cancelled->value);
    }

    /** Horaires déclarés pour le jour de la semaine correspondant à la date. */
    private function availabilitiesOn(?int $veterinarianId, CarbonInterface $date): Collection
    {
        if ($veterinarianId === null) {
            return collect();
        }

        return Availability::query()
            ->active()
            ->forVeterinarian($veterinarianId)
            ->onDay($this->dayOfWeek($date))
            ->get()
            ->sortBy('start_time')
            ->values();
    }

    /**
     * Créneaux encore libres sur la journée : les plages déclarées découpées à
     * la durée de consultation, moins ce que les rendez-vous occupent déjà.
     *
     * Logique volontairement locale au planning : l'attribution automatique
     * (§5) reste du ressort du service dédié.
     *
     * @return list<string> heures au format H:i
     */
    private function freeSlots(?int $veterinarianId, CarbonInterface $date): array
    {
        $availabilities = $this->availabilitiesOn($veterinarianId, $date);

        if ($availabilities->isEmpty()) {
            return [];
        }

        $booked = $this->plannedAppointments($veterinarianId)
            ->onDate($date)
            ->whereNotNull('scheduled_time')
            ->get()
            ->map(fn (Appointment $appointment) => [
                'start' => $this->minutes($appointment->scheduled_time),
                'end' => $this->minutes($appointment->scheduled_time)
                    + ($appointment->duration ?: self::DEFAULT_DURATION),
            ]);

        $slots = [];

        foreach ($availabilities as $availability) {
            $duration = max(5, $availability->consultation_duration);
            $end = $this->minutes($availability->end_time);

            for ($start = $this->minutes($availability->start_time); $start + $duration <= $end; $start += $duration) {
                $slotEnd = $start + $duration;

                $taken = $booked->contains(
                    fn (array $slot) => $slot['start'] < $slotEnd && $slot['end'] > $start
                );

                if (! $taken) {
                    $slots[] = sprintf('%02d:%02d', intdiv($start, 60), $start % 60);
                }
            }
        }

        return array_values(array_unique($slots));
    }

    /** Rendez-vous qui occuperait déjà le créneau visé (US-22). */
    private function conflictingAppointment(Appointment $appointment, string $date, string $time): ?Appointment
    {
        if ($appointment->veterinarian_id === null) {
            return null;
        }

        $start = $this->minutes($time);
        $end = $start + ($appointment->duration ?: self::DEFAULT_DURATION);

        return Appointment::query()
            ->scheduled()
            ->forVeterinarian($appointment->veterinarian_id)
            ->onDate($date)
            ->whereKeyNot($appointment->getKey())
            ->whereNotNull('scheduled_time')
            ->with('animal')
            ->get()
            ->first(function (Appointment $other) use ($start, $end) {
                $otherStart = $this->minutes($other->scheduled_time);

                return $otherStart < $end
                    && $otherStart + ($other->duration ?: self::DEFAULT_DURATION) > $start;
            });
    }

    /** Nom du sac d'erreurs propre au formulaire de déplacement d'un rendez-vous. */
    public static function errorBag(Appointment $appointment): string
    {
        return 'reschedule_'.$appointment->getKey();
    }

    // --- Contrôles d'accès --------------------------------------------------

    /** Le planning est réservé au vétérinaire et à l'administrateur (US-20). */
    private function authorizeVeterinarian(Request $request): User
    {
        $user = $request->user();

        abort_unless($user !== null && ($user->isVeterinarian() || $user->isAdmin()), 403);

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

        return $filter > 0 ? $filter : null;
    }

    private function selectableVeterinarians(User $user): Collection
    {
        if (! $user->isAdmin()) {
            return collect();
        }

        return User::query()
            ->veterinarians()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    // --- Utilitaires --------------------------------------------------------

    private function resolveDate(mixed $value): Carbon
    {
        if (! is_string($value) || $value === '') {
            return Carbon::today();
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return Carbon::today();
        }
    }

    /** « Lundi 03/08/2026 », sans dépendre de la locale de Carbon. */
    private function dayLabel(CarbonInterface $date): string
    {
        return $this->dayOfWeek($date)->label().' '.$date->format('d/m/Y');
    }

    private function dayOfWeek(CarbonInterface $date): DayOfWeek
    {
        return DayOfWeek::from(strtolower($date->englishDayOfWeek));
    }

    /** Clé de tri « date + heure » tolérante aux rendez-vous sans créneau. */
    private function sortKey(Appointment $appointment): string
    {
        return ($appointment->scheduled_date?->toDateString() ?? '0000-00-00')
            .' '.$this->normalizeTime($appointment->scheduled_time ?? '00:00');
    }

    private function normalizeTime(mixed $time): mixed
    {
        if (! is_string($time) || ! preg_match('/^(\d{1,2}):(\d{2})/', $time, $matches)) {
            return $time;
        }

        return sprintf('%02d:%s', (int) $matches[1], $matches[2]);
    }

    private function minutes(?string $time): int
    {
        if ($time === null || ! preg_match('/^(\d{1,2}):(\d{2})/', $time, $matches)) {
            return 0;
        }

        return ((int) $matches[1] * 60) + (int) $matches[2];
    }
}
