<?php

namespace App\Jobs;

use App\Models\Vaccination;
use App\Notifications\VaccinationReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * US-27 / US-30 — Envoie le rappel d'un vaccin arrivé à échéance.
 *
 * Dispatché par la commande quotidienne vaccinations:send-reminders. C'est ici,
 * et nulle part ailleurs, que reminder_sent_at est renseigné : la date n'est
 * posée qu'une fois la notification réellement partie. Un rappel ne peut donc
 * ni se perdre en cas d'échec, ni repartir le lendemain.
 */
class SendVaccinationReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Un envoi peut échouer ponctuellement (SMTP indisponible) : on réessaie. */
    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(
        public Vaccination $vaccination
    ) {}

    public function handle(): void
    {
        $vaccination = Vaccination::with('animal.user')->find($this->vaccination->getKey());

        if ($vaccination === null) {
            return; // Vaccin supprimé entre la planification et l'exécution.
        }

        // Idempotence : deux passages de la commande avant que la file ne soit
        // dépilée ne doivent pas produire deux rappels.
        if ($vaccination->reminderAlreadySent()) {
            return;
        }

        $animal = $vaccination->animal;
        $owner = $animal?->user;

        if ($owner === null) {
            Log::warning('Rappel de vaccination sans propriétaire joignable.', [
                'vaccination_id' => $vaccination->getKey(),
                'animal_id' => $vaccination->animal_id,
            ]);

            return;
        }

        $owner->notify(new VaccinationReminderNotification($vaccination, $animal));

        $vaccination->forceFill(['reminder_sent_at' => now()])->save();
    }
}
