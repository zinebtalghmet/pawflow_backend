<?php

namespace App\Console\Commands;

use App\Jobs\SendVaccinationReminder;
use App\Models\Vaccination;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

/**
 * US-27 — Détecte les vaccins arrivant à échéance et prévient les propriétaires.
 *
 * Planifiée quotidiennement dans routes/console.php (§5 : rappels automatiques
 * via Scheduled Job). Elle ne notifie pas elle-même : chaque rappel part dans
 * SendVaccinationReminder, qui pose reminder_sent_at une fois la notification
 * envoyée. La commande est donc rejouable sans risque de doublon.
 */
class SendVaccinationReminders extends Command
{
    protected $signature = 'vaccinations:send-reminders
                            {--days=0 : Nombre de jours d\'avance sur la date de rappel}';

    protected $description = 'Notifie les propriétaires dont le rappel de vaccination arrive à échéance (US-27, US-30)';

    public function handle(): int
    {
        $daysAhead = max(0, (int) $this->option('days'));
        $dispatched = 0;

        Vaccination::query()
            ->dueForReminder($daysAhead)
            ->with('animal.user')
            ->chunkById(100, function (Collection $vaccinations) use (&$dispatched): void {
                foreach ($vaccinations as $vaccination) {
                    SendVaccinationReminder::dispatch($vaccination);
                    $dispatched++;
                }
            });

        $this->info($dispatched === 0
            ? 'Aucun rappel de vaccination à envoyer.'
            : "{$dispatched} rappel(s) de vaccination mis en file d'attente.");

        return self::SUCCESS;
    }
}
