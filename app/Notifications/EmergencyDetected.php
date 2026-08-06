<?php

namespace App\Notifications;

use App\Enums\Priority;
use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * US-29 — Le vétérinaire est prévenu dès qu'une demande urgente est détectée.
 *
 * Point de branchement pour le domaine « analyse IA » : une fois la priorité
 * retenue, si elle déclenche une alerte, notifier le ou les vétérinaires.
 *
 *     if ($priority->notifiesVeterinarian()) {
 *         Notification::send(User::veterinarians()->get(), new EmergencyDetected($appointment));
 *     }
 *
 * Le vétérinaire assigné seul convient aussi :
 *
 *     $appointment->veterinarian?->notify(new EmergencyDetected($appointment));
 *
 * §5 : l'urgence est placée le jour même et signalée immédiatement. La
 * notification est écrite en base (Epic 9) et lue depuis le centre de
 * notifications ou le badge de la navigation.
 */
class EmergencyDetected extends Notification
{
    use Queueable;

    public function __construct(
        public Appointment $appointment,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $appointment = $this->appointment;
        $animal = $appointment->animal;
        $assessment = $appointment->triageAssessment;
        $priority = $appointment->priority ?? Priority::Emergency;

        $animalName = $animal?->name ?? 'Animal';
        $species = $animal?->species ? ' ('.$animal->species.')' : '';

        return [
            'category' => 'emergency',
            'title' => 'Urgence détectée',
            'message' => "{$animalName}{$species} : ".Str::limit((string) $appointment->reason, 120),
            'appointment_id' => $appointment->getKey(),
            'animal_id' => $appointment->animal_id,
            'animal_name' => $animalName,
            'owner_name' => $animal?->user?->full_name,
            'reason' => $appointment->reason,
            'priority' => $priority->value,
            'priority_label' => $priority->label(),
            'badge_color' => $priority->badgeColor(),
            // §6 : les drapeaux rouges relevés par l'IA aident au tri visuel.
            'red_flags' => $assessment?->red_flags ?? [],
            'severity_score' => $assessment?->severity_score,
            'scheduled_date' => $appointment->scheduled_date?->toDateString(),
            'scheduled_time' => $appointment->scheduled_time,
            'url' => route('appointments.show', $appointment),
        ];
    }
}
