<?php

namespace App\Notifications;

use App\Models\Animal;
use App\Models\Vaccination;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * US-30 — Rappel de vaccination envoyé au propriétaire.
 *
 * Déclenchée par SendVaccinationReminder, lui-même dispatché par la commande
 * quotidienne vaccinations:send-reminders (US-27). Elle n'est jamais envoyée
 * depuis un contrôleur : c'est le job qui garantit qu'un rappel n'est notifié
 * qu'une seule fois (reminder_sent_at).
 *
 * Deux canaux : la base (centre de notifications, badge de navigation) et le
 * mail — le propriétaire n'est justement pas devant l'application le jour où
 * son rappel arrive à échéance.
 */
class VaccinationReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Vaccination $vaccination,
        public Animal $animal
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $dueDate = $this->vaccination->reminder_date;

        return [
            'category' => 'vaccination',
            'title' => 'Rappel de vaccination',
            'message' => "Le rappel du vaccin « {$this->vaccination->vaccine_name} » de {$this->animal->name} "
                .($dueDate?->isPast() ? 'était prévu le ' : 'est prévu le ')
                .($dueDate?->format('d/m/Y') ?? 'prochainement').'.',
            'vaccination_id' => $this->vaccination->getKey(),
            'animal_id' => $this->animal->getKey(),
            'animal_name' => $this->animal->name,
            'vaccine_name' => $this->vaccination->vaccine_name,
            'reminder_date' => $dueDate?->toDateString(),
            'badge_color' => 'orange',
            'url' => route('vaccinations.index', $this->animal),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $dueDate = $this->vaccination->reminder_date?->format('d/m/Y');

        return (new MailMessage)
            ->subject('Rappel de vaccination — '.$this->animal->name)
            ->greeting('Bonjour '.$notifiable->first_name.',')
            ->line("Le rappel de vaccination de {$this->animal->name} arrive à échéance.")
            ->line('Vaccin : '.$this->vaccination->vaccine_name)
            ->line('Date de rappel : '.($dueDate ?? 'à programmer'))
            ->action('Voir le carnet de vaccination', route('vaccinations.index', $this->animal))
            ->line('Pensez à prendre rendez-vous avec votre cabinet vétérinaire.');
    }
}
