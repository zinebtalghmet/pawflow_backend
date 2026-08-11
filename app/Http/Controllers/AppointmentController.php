<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Http\Requests\StoreAppointmentRequest;
use App\Jobs\AnalyzeAppointmentJob;
use App\Models\Appointment;
use App\Models\TriageAssessment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Epic 3 — Demande de rendez-vous (US-10 → US-14)
 * Epic 4 — Analyse IA (US-15 → US-17)
 *
 * Rappels du cahier des charges :
 *  - store() répond 202 Accepted et lance l'analyse en file d'attente : le
 *    propriétaire ne choisit ni vétérinaire ni créneau (§5).
 *  - La priorité proposée par l'IA est modifiable par le vétérinaire (US-17),
 *    mais l'analyse d'origine (TriageAssessment) n'est jamais réécrite (§7).
 */
class AppointmentController extends Controller
{
    use AuthorizesRequests;

    /** US-12 : mes rendez-vous côté propriétaire, file d'attente côté vétérinaire. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Appointment::class);

        $user = $request->user();
        $isVeterinarian = $user->isVeterinarian() || $user->isAdmin();

        $query = Appointment::query()
            ->with(['animal.user', 'veterinarian', 'triageAssessment'])
            ->latest('requested_at');

        if ($user->isVeterinarian()) {
            // Ses rendez-vous, plus les demandes pas encore attribuées.
            $query->where('veterinarian_id', $user->id);
            $query->orWhereNull('veterinarian_id');
        } elseif (! $user->isAdmin()) {
            // Un propriétaire ne voit que les rendez-vous de ses animaux.
            $query->whereIn('animal_id', $user->animals()->pluck('id'));
        }

        $appointments = $query->get();

        if ($isVeterinarian) {
            $appointments = $this->sortForVeterinarian($appointments);
        }

        return view('appointments.index', [
            'appointments' => $appointments,
            'isVeterinarian' => $isVeterinarian,
        ]);
    }

    /** US-10 : décrire le problème et demander un rendez-vous. */
    public function create(Request $request): View
    {
        $this->authorize('create', Appointment::class);

        return view('appointments.create', [
            'animals' => $request->user()->animals()->orderBy('name')->get(),
        ]);
    }

    /**
     * US-10 : crée la demande puis lance l'analyse IA.
     *
     * §5 : la réponse est 202 Accepted — le traitement n'est pas fini quand la
     * requête se termine. En navigation normale on redirige vers la fiche, qui
     * affiche l'écran « analyse en cours » (US-11).
     */
    public function store(StoreAppointmentRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        $appointment = Appointment::create([
            'animal_id' => $data['animal_id'],
            'reason' => $data['reason'],
            'preferred_date' => $data['preferred_date'] ?? null,
            'requested_at' => now(),
            'status' => AppointmentStatus::PendingAnalysis,
        ]);

        // US-11 : l'analyse existe dès la création, à l'état « pending », pour
        // que le suivi d'avancement ait toujours quelque chose à renvoyer.
        $appointment->triageAssessment()->create([
            'status' => TriageAssessment::STATUS_PENDING,
        ]);

        // L'analyse IA part en file d'attente : elle ne bloque pas la réponse.
        AnalyzeAppointmentJob::dispatch($appointment);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Votre demande est enregistrée. L'analyse est en cours.",
                'appointment_id' => $appointment->id,
                'status' => $appointment->status->value,
                'status_url' => route('appointments.analysis-status', $appointment),
            ], 202);
        }

        return redirect()
            ->route('appointments.show', $appointment)
            ->with('status', 'appointment-requested');
    }

    /** US-11 / US-12 : suivi de l'analyse puis créneau proposé. */
    public function show(Appointment $appointment): View
    {
        $this->authorize('view', $appointment);

        $appointment->load(['animal.user', 'veterinarian', 'triageAssessment', 'priorityOverriddenBy']);

        return view('appointments.show', [
            'appointment' => $appointment,
            'assessment' => $appointment->triageAssessment,
        ]);
    }

    /**
     * US-11 : état d'avancement de l'analyse IA.
     *
     * La page « analyse en cours » appelle cette adresse toutes les quelques
     * secondes. Tant que l'analyse tourne, la réponse reste 202 Accepted.
     */
    public function analysisStatus(Request $request, Appointment $appointment): JsonResponse|RedirectResponse
    {
        $this->authorize('view', $appointment);

        if (! $request->expectsJson()) {
            return redirect()->route('appointments.show', $appointment);
        }

        $assessment = $appointment->triageAssessment;

        $analysisStatus = TriageAssessment::STATUS_PENDING;
        $errorMessage = null;

        if ($assessment !== null) {
            $analysisStatus = $assessment->status;
            $errorMessage = $assessment->error_message;
        }

        $completed = $analysisStatus === TriageAssessment::STATUS_COMPLETED;
        $failed = $analysisStatus === TriageAssessment::STATUS_FAILED;
        $finished = $completed || $failed;

        // 200 quand c'est fini, 202 tant que l'analyse tourne encore.
        $httpCode = 202;
        if ($finished) {
            $httpCode = 200;
        }

        $priority = null;
        $priorityLabel = null;

        if ($appointment->priority !== null) {
            $priority = $appointment->priority->value;
            $priorityLabel = $appointment->priority->label();
        }

        $scheduledDate = null;

        if ($appointment->scheduled_date !== null) {
            $scheduledDate = $appointment->scheduled_date->toDateString();
        }

        return response()->json([
            'analysis_status' => $analysisStatus,
            'finished' => $finished,
            'completed' => $completed,
            'failed' => $failed,
            'error_message' => $errorMessage,
            'status' => $appointment->status->value,
            'status_label' => $appointment->status->label(),
            'priority' => $priority,
            'priority_label' => $priorityLabel,
            'scheduled_date' => $scheduledDate,
            'scheduled_time' => $appointment->scheduled_time,
            'redirect_url' => route('appointments.show', $appointment),
        ], $httpCode);
    }

    /** US-13 : accepter le créneau proposé. */
    public function confirm(Appointment $appointment): RedirectResponse
    {
        $this->authorize('confirm', $appointment);

        if ($appointment->status !== AppointmentStatus::SlotProposed) {
            return back()->with('error', "Ce rendez-vous n'a pas de créneau à confirmer.");
        }

        $appointment->update([
            'status' => AppointmentStatus::Confirmed,
            'confirmed_at' => now(),
        ]);

        return redirect()
            ->route('appointments.show', $appointment)
            ->with('status', 'appointment-confirmed');
    }

    /** US-14 : annuler et libérer le créneau. */
    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('cancel', $appointment);

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ], [], ['cancellation_reason' => "motif d'annulation"]);

        // Le créneau se libère tout seul : les rendez-vous annulés sont exclus
        // du planning, donc la place peut être réattribuée.
        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['cancellation_reason'] ?? null,
        ]);

        return redirect()
            ->route('appointments.show', $appointment)
            ->with('status', 'appointment-cancelled');
    }

    /** US-16 : consulter symptômes, justification et niveau proposé. */
    public function triage(Appointment $appointment): View
    {
        $this->authorize('view', $appointment);

        $appointment->load(['animal.user', 'veterinarian', 'triageAssessment', 'priorityOverriddenBy']);

        return view('appointments.triage', [
            'appointment' => $appointment,
            'assessment' => $appointment->triageAssessment,
        ]);
    }

    /**
     * US-17 : le vétérinaire garde la décision finale sur la priorité.
     *
     * §7 : seul le rendez-vous change. Le TriageAssessment n'est jamais
     * réécrit — la proposition de l'IA reste consultable telle quelle.
     */
    public function updatePriority(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('overridePriority', $appointment);

        $validated = $request->validate([
            'priority' => ['required', Rule::enum(Priority::class)],
        ], [], ['priority' => 'priorité']);

        $appointment->update([
            'priority' => $validated['priority'],
            'priority_overridden_by' => $request->user()->id,
            'priority_overridden_at' => now(),
        ]);

        // Le créneau n'est pas recalculé : déplacer un rendez-vous est une
        // décision du vétérinaire (US-22), pas un automatisme.
        return redirect()
            ->route('appointments.triage', $appointment)
            ->with('status', 'priority-updated');
    }

    /**
     * US-21 : l'ordre de la file d'attente du vétérinaire.
     *
     * D'abord les demandes encore à analyser, ensuite les urgences, enfin les
     * rendez-vous les plus proches dans le temps. Pour trier sur plusieurs
     * critères à la fois, on fabrique une clé de tri texte par rendez-vous
     * (exemple : « 0-0-2026-08-11-09:00-0003 ») et on trie sur cette clé.
     */
    private function sortForVeterinarian(Collection $appointments): Collection
    {
        $sorted = [];
        $position = 0;

        foreach ($appointments as $appointment) {
            // 0 = demande encore à analyser (elle passe devant), 1 = le reste.
            $toHandle = '1';

            if ($appointment->status === AppointmentStatus::PendingAnalysis) {
                $toHandle = '0';
            }

            // Urgence (poids 3) donne 0 : elle remonte en tête. Sans priorité
            // on obtient 3 : le rendez-vous part à la fin.
            $priorityOrder = 3;

            if ($appointment->priority !== null) {
                $priorityOrder = 3 - $appointment->priority->weight();
            }

            $date = '9999-12-31';

            if ($appointment->scheduled_date !== null) {
                $date = $appointment->scheduled_date->toDateString();
            }

            $time = (string) $appointment->scheduled_time;

            // La position en fin de clé conserve l'ordre de départ quand deux
            // rendez-vous ont exactement les mêmes critères.
            $key = $toHandle.'-'.$priorityOrder.'-'.$date.'-'.$time.'-'
                .str_pad((string) $position, 4, '0', STR_PAD_LEFT);

            $sorted[$key] = $appointment;
            $position = $position + 1;
        }

        ksort($sorted);

        return new Collection(array_values($sorted));
    }
}
