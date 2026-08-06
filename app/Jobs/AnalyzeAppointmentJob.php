<?php

namespace App\Jobs;

use App\Ai\Agents\TriageAgent;
use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Models\Appointment;
use App\Models\TriageAssessment;
use App\Models\User;
use App\Notifications\AppointmentStatusChanged;
use App\Notifications\EmergencyDetected;
use App\Services\SlotAllocator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * US-15 : analyse du motif par l'IA, puis attribution d'un créneau (US-12).
 *
 * L'appel au fournisseur prend 3 à 6,5 secondes : il ne peut pas tenir dans le
 * cycle requête/réponse. La demande répond donc 202 Accepted (§5) et ce job
 * termine le travail en file d'attente.
 *
 * Invariant : le rendez-vous n'est jamais perdu. Si l'IA échoue, l'analyse est
 * marquée « failed » avec son message d'erreur et la demande reste en
 * pending_analysis — le cabinet peut la traiter à la main.
 */
class AnalyzeAppointmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Un fournisseur d'IA peut être momentanément indisponible : on réessaie. */
    public int $tries = 3;

    /** Attente entre deux tentatives, en secondes. */
    public array $backoff = [10, 30];

    /** Large devant les 6,5 s mesurées, mais borné pour ne pas bloquer la file. */
    public int $timeout = 120;

    public function __construct(
        public Appointment $appointment,
    ) {}

    public function handle(SlotAllocator $allocator): void
    {
        $appointment = Appointment::with('animal')->find($this->appointment->getKey());

        if ($appointment === null) {
            return; // Demande supprimée entre-temps.
        }

        // Idempotence : une analyse déjà aboutie ne doit pas être rejouée, sans
        // quoi une reprise de file écraserait le créneau confirmé.
        if ($appointment->status !== AppointmentStatus::PendingAnalysis) {
            return;
        }

        $assessment = $this->assessmentFor($appointment);

        $assessment->forceFill([
            'status' => TriageAssessment::STATUS_PROCESSING,
            'error_message' => null,
        ])->save();

        try {
            $model = $this->model();

            $response = TriageAgent::make()->prompt(
                TriageAgent::promptFor($appointment),
                provider: $this->provider(),
                model: $model,
            );

            $data = $response->structured ?? [];

            $priority = Priority::tryFrom((string) ($data['suggested_priority'] ?? ''));

            if ($priority === null) {
                // Le schéma JSON contraint pourtant cette valeur : une réponse
                // sans priorité exploitable est traitée comme un échec.
                throw new RuntimeException("L'analyse IA n'a proposé aucun niveau de priorité exploitable.");
            }

            DB::transaction(function () use ($allocator, $appointment, $assessment, $data, $priority, $model): void {
                $assessment->forceFill([
                    'status' => TriageAssessment::STATUS_COMPLETED,
                    'error_message' => null,
                    'symptoms' => $this->strings($data['symptoms'] ?? []),
                    'red_flags' => $this->strings($data['red_flags'] ?? []),
                    'symptom_duration' => $this->text($data['symptom_duration'] ?? null),
                    'general_condition' => $this->text($data['general_condition'] ?? null),
                    'severity_score' => max(0, min(100, (int) ($data['severity_score'] ?? 0))),
                    'suggested_priority' => $priority,
                    'justification' => $this->text($data['justification'] ?? null),
                    'ai_model' => $model,
                    'analyzed_at' => now(),
                ])->save();

                // §7 : l'IA n'est pas décisionnaire. Sa proposition devient la
                // priorité de travail, mais le vétérinaire garde le dernier mot
                // (US-17) et l'analyse d'origine reste intacte ci-dessus.
                $appointment->priority = $priority;

                $slot = $allocator->allocate($appointment, $priority);

                if ($slot !== null) {
                    $appointment->fill($slot);
                    $appointment->status = AppointmentStatus::SlotProposed;
                }

                // Sans créneau (cabinet sans disponibilité, planning saturé), la
                // demande reste en pending_analysis : l'analyse est consultable
                // et le cabinet attribuera un horaire à la main (US-22).
                $appointment->save();
            });

            $this->notifyStakeholders($appointment, $priority);
        } catch (Throwable $exception) {
            $this->recordFailure($exception);

            throw $exception; // Laisse la file rejouer la tentative suivante.
        }
    }

    /**
     * Notifications déclenchées par le résultat de l'analyse (Epic 9).
     *
     * Volontairement hors de la transaction : un échec d'envoi ne doit pas
     * annuler une analyse valide.
     */
    private function notifyStakeholders(Appointment $appointment, Priority $priority): void
    {
        // US-29 : une urgence doit remonter immédiatement au cabinet.
        if ($priority->notifiesVeterinarian()) {
            $recipients = $appointment->veterinarian !== null
                ? collect([$appointment->veterinarian])
                : User::veterinarians()->get();

            Notification::send($recipients, new EmergencyDetected($appointment));
        }

        // US-28 : le propriétaire est prévenu dès qu'un créneau lui est proposé.
        if ($appointment->status === AppointmentStatus::SlotProposed) {
            $appointment->owner()?->notify(new AppointmentStatusChanged($appointment));
        }
    }

    /**
     * Dernier filet : appelé quand toutes les tentatives ont échoué (ou en cas
     * de timeout). L'analyse ne doit jamais rester bloquée en « processing ».
     */
    public function failed(?Throwable $exception): void
    {
        $this->recordFailure($exception);
    }

    /**
     * Marque l'analyse en échec sans toucher au rendez-vous, qui reste en
     * pending_analysis (§ : le rendez-vous n'est jamais perdu).
     */
    private function recordFailure(?Throwable $exception): void
    {
        $appointment = Appointment::find($this->appointment->getKey());

        if ($appointment === null || $appointment->status !== AppointmentStatus::PendingAnalysis) {
            return;
        }

        $message = $exception?->getMessage() ?: "Le service d'analyse est indisponible.";

        $this->assessmentFor($appointment)->forceFill([
            'status' => TriageAssessment::STATUS_FAILED,
            'error_message' => Str::limit($message, 500),
        ])->save();

        Log::warning('Analyse IA en échec pour le rendez-vous #'.$appointment->id, [
            'appointment_id' => $appointment->id,
            'exception' => $exception?->getMessage(),
        ]);
    }

    /** L'analyse est créée par le contrôleur (US-10) ; on la recrée par sécurité. */
    private function assessmentFor(Appointment $appointment): TriageAssessment
    {
        return $appointment->triageAssessment()->firstOrCreate(
            [],
            ['status' => TriageAssessment::STATUS_PENDING],
        );
    }

    /*
     * config() et non env() : l'image Docker exécute `config:cache` au
     * démarrage, après quoi Laravel ne lit plus le .env et env() renverrait
     * null hors des fichiers de configuration.
     */
    private function provider(): ?string
    {
        return config('pawflow.ai.provider') ?: null;
    }

    private function model(): ?string
    {
        return config('pawflow.ai.model') ?: null;
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', $values),
            fn (string $value) => $value !== '',
        ));
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }
}
