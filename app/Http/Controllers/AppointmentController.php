<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Http\Requests\StoreAppointmentRequest;
use App\Jobs\AnalyzeAppointmentJob;
use App\Models\Appointment;
use App\Models\TriageAssessment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Epic 3 — Demande de rendez-vous (US-10 → US-14)
 * Epic 4 — Analyse IA (US-15 → US-17)
 *
 * Rappels du cahier des charges :
 *  - store() répond 202 Accepted et déclenche l'analyse en file d'attente : le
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
            $query->where(fn ($builder) => $builder
                ->where('veterinarian_id', $user->id)
                ->orWhereNull('veterinarian_id'));
        } elseif (! $user->isAdmin()) {
            $query->whereIn('animal_id', $user->animals()->select('id'));
        }

        $appointments = $query->get();

        if ($isVeterinarian) {
            // US-21 : les demandes à traiter puis les urgences remontent en tête.
            $appointments = $appointments
                ->sortBy(fn (Appointment $appointment) => [
                    $appointment->status === AppointmentStatus::PendingAnalysis ? 0 : 1,
                    -($appointment->priority?->weight() ?? 0),
                    $appointment->scheduled_date?->toDateString() ?? '9999-12-31',
                    (string) $appointment->scheduled_time,
                ])
                ->values();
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
     * US-10 : crée la demande puis dispatche l'analyse IA.
     *
     * §5 : la réponse est 202 Accepted — le traitement n'est pas terminé quand
     * la requête se termine. En navigation classique on redirige vers la fiche,
     * qui affiche l'écran « analyse en cours » (US-11).
     */
    public function store(StoreAppointmentRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        $appointment = DB::transaction(function () use ($data): Appointment {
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

            return $appointment;
        });

        AnalyzeAppointmentJob::dispatch($appointment);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Votre demande est enregistrée. L'analyse est en cours.",
                'appointment_id' => $appointment->id,
                'status' => $appointment->status->value,
                'status_url' => route('appointments.analysis-status', $appointment),
            ], Response::HTTP_ACCEPTED);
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
     * Point d'entrée du polling de la vue « analyse en cours ». Tant que
     * l'analyse tourne, la réponse reste 202 Accepted.
     */
    public function analysisStatus(Request $request, Appointment $appointment): JsonResponse|RedirectResponse
    {
        $this->authorize('view', $appointment);

        if (! $request->expectsJson()) {
            return redirect()->route('appointments.show', $appointment);
        }

        $assessment = $appointment->triageAssessment;
        $status = $assessment?->status ?? TriageAssessment::STATUS_PENDING;
        $finished = in_array($status, [TriageAssessment::STATUS_COMPLETED, TriageAssessment::STATUS_FAILED], true);

        return response()->json([
            'analysis_status' => $status,
            'finished' => $finished,
            'completed' => $status === TriageAssessment::STATUS_COMPLETED,
            'failed' => $status === TriageAssessment::STATUS_FAILED,
            'error_message' => $assessment?->error_message,
            'status' => $appointment->status->value,
            'status_label' => $appointment->status->label(),
            'priority' => $appointment->priority?->value,
            'priority_label' => $appointment->priority?->label(),
            'scheduled_date' => $appointment->scheduled_date?->toDateString(),
            'scheduled_time' => $appointment->scheduled_time,
            'redirect_url' => route('appointments.show', $appointment),
        ], $finished ? Response::HTTP_OK : Response::HTTP_ACCEPTED);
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

        // Le créneau est libéré mécaniquement : le scope scheduled() exclut les
        // rendez-vous annulés, donc SlotAllocator peut le réattribuer.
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
     * §7 : seul le rendez-vous est modifié. Le TriageAssessment n'est jamais
     * réécrit — la proposition de l'IA reste auditable telle qu'elle a été faite.
     */
    public function updatePriority(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('overridePriority', $appointment);

        $validated = $request->validate([
            'priority' => ['required', Rule::enum(Priority::class)],
        ], [], ['priority' => 'priorité']);

        $appointment->update([
            'priority' => Priority::from($validated['priority']),
            'priority_overridden_by' => $request->user()->id,
            'priority_overridden_at' => now(),
        ]);

        // Le créneau n'est volontairement pas recalculé : déplacer un rendez-vous
        // relève du planning du vétérinaire (US-22), pas de l'automatisme.
        return redirect()
            ->route('appointments.triage', $appointment)
            ->with('status', 'priority-updated');
    }
}
