<?php

namespace App\Notifications;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * US-28 — Le propriétaire est informé qu'un rendez-vous est confirmé, déplacé
 * ou annulé.
 *
 * Point de branchement pour le domaine « rendez-vous » : après avoir enregistré
 * le nouvel état, notifier le propriétaire de l'animal.
 *
 *     $appointment->owner()?->notify(new AppointmentStatusChanged($appointment));
 *
 * Pour un déplacement de créneau (le statut ne change pas, seule la date bouge),
 * utiliser le constructeur nommé :
 *
 *     $appointment->owner()?->notify(AppointmentStatusChanged::rescheduled($appointment));
 *
 * Le message est déduit de l'état courant du rendez-vous : rien d'autre à
 * fournir. La notification est écrite en base (Epic 9) et n'est pas mise en
 * file d'attente — l'insertion est immédiate, le badge de la navigation reflète
 * donc l'événement dès la redirection.
 */
class AppointmentStatusChanged extends Notification
{
    use Queueable;

    /** Le créneau a changé alors que le statut, lui, reste identique (US-22). */
    public const EVENT_RESCHEDULED = 'rescheduled';

    public function __construct(
        public Appointment $appointment,
        public ?string $event = null,
    ) {}

    /** Le vétérinaire a déplacé le rendez-vous (US-22). */
    public static function rescheduled(Appointment $appointment): self
    {
        return new self($appointment, self::EVENT_RESCHEDULED);
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $appointment = $this->appointment;
        $animalName = $appointment->animal?->name ?? 'votre animal';

        return [
            'category' => 'appointment',
            'title' => $this->title(),
            'message' => $this->message($animalName),
            'appointment_id' => $appointment->getKey(),
            'animal_id' => $appointment->animal_id,
            'animal_name' => $animalName,
            'status' => $appointment->status->value,
            'status_label' => $appointment->status->label(),
            'badge_color' => $appointment->status->badgeColor(),
            'scheduled_date' => $appointment->scheduled_date?->toDateString(),
            'scheduled_time' => $appointment->scheduled_time,
            'url' => route('appointments.show', $appointment),
        ];
    }

    private function title(): string
    {
        if ($this->event === self::EVENT_RESCHEDULED) {
            return 'Rendez-vous déplacé';
        }

        return match ($this->appointment->status) {
            AppointmentStatus::PendingAnalysis => 'Demande enregistrée',
            AppointmentStatus::SlotProposed => 'Créneau proposé',
            AppointmentStatus::Confirmed => 'Rendez-vous confirmé',
            AppointmentStatus::Cancelled => 'Rendez-vous annulé',
            AppointmentStatus::Completed => 'Consultation terminée',
        };
    }

    private function message(string $animalName): string
    {
        $slot = $this->slot();

        if ($this->event === self::EVENT_RESCHEDULED) {
            return "Le rendez-vous de {$animalName} a été déplacé{$slot}.";
        }

        return match ($this->appointment->status) {
            AppointmentStatus::PendingAnalysis => "La demande de rendez-vous pour {$animalName} est en cours d'analyse.",
            AppointmentStatus::SlotProposed => "Un créneau est proposé pour {$animalName}{$slot}. Merci de le confirmer.",
            AppointmentStatus::Confirmed => "Le rendez-vous de {$animalName} est confirmé{$slot}.",
            AppointmentStatus::Cancelled => "Le rendez-vous de {$animalName}{$slot} a été annulé.",
            AppointmentStatus::Completed => "La consultation de {$animalName} est terminée. Le compte rendu est disponible dans son dossier médical.",
        };
    }

    /** Fragment « le 12/03/2026 à 10:00 », vide tant qu'aucun créneau n'existe. */
    private function slot(): string
    {
        $date = $this->appointment->scheduled_date;

        if ($date === null) {
            return '';
        }

        $time = $this->appointment->scheduled_time;

        return ' le '.$date->format('d/m/Y').($time ? ' à '.substr((string) $time, 0, 5) : '');
    }
}
