<?php

namespace App\Notifications;

use App\Models\Animal;
use App\Models\Vaccination;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VaccinationReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Vaccination $vaccination,
        public Animal $animal
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rappel de vaccination - ' . $this->animal->name)
            ->line('Rappel de vaccination pour ' . $this->animal->name)
            ->line('Vaccin: ' . $this->vaccination->vaccine_name)
            ->line('Date prévue: ' . $this->vaccination->reminder_date)
            ->action('Voir les détails', url('/animals/' . $this->animal->id))
            ->line('Merci d\'utiliser PawFlow AI!');
    }
}
