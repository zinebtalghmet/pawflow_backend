<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\User;
use App\Models\Vaccination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vaccination>
 */
class VaccinationFactory extends Factory
{
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-2 years', '-1 month');

        return [
            'animal_id' => Animal::factory(),
            'veterinarian_id' => User::factory()->veterinarian(),
            'vaccine_name' => fake()->randomElement(['Rage', 'CHPPi', 'Leptospirose', 'Typhus', 'Leucose']),
            'vaccination_date' => $date->format('Y-m-d'),
            'reminder_date' => (clone $date)->modify('+1 year')->format('Y-m-d'),
            'reminder_sent_at' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /** Rappel échu et non encore notifié (US-27). */
    public function dueForReminder(): static
    {
        return $this->state(fn () => [
            'vaccination_date' => now()->subYear()->subDays(3)->toDateString(),
            'reminder_date' => now()->subDays(3)->toDateString(),
            'reminder_sent_at' => null,
        ]);
    }

    public function reminderSent(): static
    {
        return $this->state(fn () => [
            'reminder_sent_at' => now()->subDay(),
        ]);
    }
}
