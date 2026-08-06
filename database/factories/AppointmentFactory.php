<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 *
 * L'état par défaut correspond à une demande fraîchement déposée (US-10) :
 * ni vétérinaire, ni créneau, ni priorité tant que l'IA n'a pas répondu.
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'veterinarian_id' => null,
            'reason' => fake()->randomElement([
                'Mon chien boite de la patte arrière depuis deux jours.',
                'Ma chatte ne mange plus depuis hier et reste prostrée.',
                'Vaccination annuelle à renouveler.',
                'Vomissements répétés depuis ce matin, avec du sang.',
                'Contrôle de routine après une opération.',
            ]),
            'preferred_date' => fake()->optional()->dateTimeBetween('now', '+2 weeks')?->format('Y-m-d'),
            'requested_at' => now(),
            'scheduled_date' => null,
            'scheduled_time' => null,
            'duration' => 30,
            'status' => AppointmentStatus::PendingAnalysis,
            'priority' => null,
        ];
    }

    /** Créneau proposé après analyse (US-12). */
    public function slotProposed(?Priority $priority = null): static
    {
        return $this->state(fn () => [
            'veterinarian_id' => User::factory()->veterinarian(),
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'scheduled_time' => '10:00',
            'status' => AppointmentStatus::SlotProposed,
            'priority' => $priority ?? Priority::Routine,
        ]);
    }

    /** Rendez-vous confirmé par le propriétaire (US-13). */
    public function confirmed(?Priority $priority = null): static
    {
        return $this->slotProposed($priority)->state(fn () => [
            'status' => AppointmentStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }

    /** Rendez-vous terminé : devient immuable (§7). */
    public function completed(): static
    {
        return $this->confirmed()->state(fn () => [
            'status' => AppointmentStatus::Completed,
            'scheduled_date' => now()->subDay()->toDateString(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => fake()->sentence(),
        ]);
    }

    /** Urgence du jour (US-21, US-29). */
    public function emergency(): static
    {
        return $this->state(fn () => [
            'veterinarian_id' => User::factory()->veterinarian(),
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '14:00',
            'status' => AppointmentStatus::Confirmed,
            'priority' => Priority::Emergency,
        ]);
    }
}
