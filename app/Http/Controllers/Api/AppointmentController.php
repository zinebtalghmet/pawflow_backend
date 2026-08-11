<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Jobs\AnalyzeAppointmentJob;
use App\Models\Appointment;
use App\Models\TriageAssessment;
use App\Notifications\AppointmentStatusChanged;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @group Rendez-vous
 *
 * Demandes de rendez-vous et analyse IA (Epics 3 et 4).
 *
 * Le propriétaire décrit le motif ; il ne choisit ni le vétérinaire ni le
 * créneau. L'analyse est asynchrone : la création répond 202 Accepted et le
 * triage est traité en file d'attente.
 */
class AppointmentController extends Controller
{
    /**
     * Lister les rendez-vous
     *
     * Un propriétaire ne voit que les rendez-vous de ses animaux, un
     * vétérinaire ceux qui lui sont assignés, un administrateur tous.
     *
     * @authenticated
     *
     * @queryParam status string Filtrer par statut. Example: confirmed
     * @queryParam priority string Filtrer par priorité. Example: emergency
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Appointment::query();

        // Sans ce filtre, un propriétaire verrait les rendez-vous de tout le
        // cabinet.
        if ($user->isOwner()) {
            $query->whereIn('animal_id', $user->animals()->pluck('id'));
        }

        if ($user->isVeterinarian()) {
            $query->where('veterinarian_id', $user->id);
        }

        // Filtres facultatifs passés dans l'URL.
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        $appointments = $query
            ->with(['animal', 'veterinarian', 'triageAssessment'])
            ->latest('id')
            ->get();

        return $this->success($appointments);
    }

    /**
     * Demander un rendez-vous
     *
     * Crée la demande et met l'analyse IA en file d'attente. La réponse est
     * **202 Accepted** : le triage et l'attribution du créneau ne sont pas
     * terminés quand la requête se termine. Interrogez ensuite
     * `GET /api/v1/appointments/{appointment}` pour suivre l'avancement.
     *
     * @authenticated
     *
     * @bodyParam animal_id integer required L'animal concerné, qui doit vous appartenir. Example: 1
     * @bodyParam reason string required Description du problème, 10 caractères minimum. C'est ce texte qui est analysé. Example: Mon chien boite de la patte arrière depuis deux jours.
     * @bodyParam preferred_date date Date souhaitée, honorée si la priorité le permet. Example: 2026-08-20
     *
     * @response 202 scenario="Demande acceptée" {"success":true,"message":"Demande reçue, analyse en cours","data":{"id":12,"status":"pending_analysis","priority":null,"veterinarian_id":null,"scheduled_date":null}}
     * @response 422 scenario="Animal d'un autre propriétaire" {"message":"Cet animal ne fait pas partie de vos animaux.","errors":{"animal_id":["Cet animal ne fait pas partie de vos animaux."]}}
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Appointment::class);

        $data = $request->validate([
            'animal_id' => [
                'required',
                // L'animal doit exister ET appartenir à l'utilisateur connecté.
                Rule::exists('animals', 'id')->where('user_id', $request->user()->id),
            ],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'animal_id.exists' => 'Cet animal ne fait pas partie de vos animaux.',
        ]);

        $appointment = Appointment::create([
            'animal_id' => $data['animal_id'],
            'reason' => $data['reason'],
            'preferred_date' => $data['preferred_date'] ?? null,
            'requested_at' => now(),
            'status' => AppointmentStatus::PendingAnalysis,
        ]);

        // L'analyse existe dès la création, à l'état « pending ».
        $appointment->triageAssessment()->create([
            'status' => TriageAssessment::STATUS_PENDING,
        ]);

        // L'analyse IA part en file d'attente : elle ne bloque pas la réponse.
        AnalyzeAppointmentJob::dispatch($appointment);

        return $this->success($appointment, 'Demande reçue, analyse en cours', 202);
    }

    /**
     * Afficher un rendez-vous
     *
     * Inclut l'analyse IA lorsqu'elle est terminée : symptômes extraits,
     * drapeaux rouges, gravité, priorité proposée et justification.
     *
     * @authenticated
     *
     * @urlParam appointment integer required L'identifiant du rendez-vous. Example: 1
     */
    public function show(Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);

        $appointment->load(['animal', 'veterinarian', 'triageAssessment', 'medicalRecord']);

        return $this->success($appointment);
    }

    /**
     * Modifier la priorité
     *
     * Réservé au vétérinaire (US-17). L'analyse produite par l'IA n'est jamais
     * réécrite : seule la priorité de travail du rendez-vous change, avec la
     * trace de qui l'a modifiée et quand.
     *
     * @authenticated
     *
     * @urlParam appointment integer required L'identifiant du rendez-vous. Example: 1
     *
     * @bodyParam priority string required Niveau retenu : routine, priority ou emergency. Example: emergency
     *
     * @response 403 scenario="Rendez-vous terminé" {"message":"This action is unauthorized."}
     */
    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('overridePriority', $appointment);

        $data = $request->validate([
            'priority' => ['required', Rule::enum(Priority::class)],
        ]);

        $appointment->update([
            'priority' => $data['priority'],
            'priority_overridden_by' => $request->user()->id,
            'priority_overridden_at' => now(),
        ]);

        $appointment->load(['animal', 'veterinarian', 'triageAssessment']);

        return $this->success($appointment, 'Priorité mise à jour');
    }

    /**
     * Annuler un rendez-vous
     *
     * Libère le créneau. Un rendez-vous terminé ne peut pas être annulé.
     *
     * @authenticated
     *
     * @urlParam appointment integer required L'identifiant du rendez-vous. Example: 1
     */
    public function destroy(Appointment $appointment): JsonResponse
    {
        $this->authorize('cancel', $appointment);

        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        // US-28 : prévenir le propriétaire de l'animal.
        $owner = $appointment->owner();

        if ($owner !== null) {
            $owner->notify(new AppointmentStatusChanged($appointment));
        }

        return $this->success(null, 'Rendez-vous annulé');
    }
}
