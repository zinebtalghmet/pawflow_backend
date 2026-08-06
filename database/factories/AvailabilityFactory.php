<?php

namespace Database\Factories;

use App\Enums\DayOfWeek;
use App\Models\Availability;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Availability>
 */
class AvailabilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'veterinarian_id' => User::factory()->veterinarian(),
            'day_of_week' => fake()->randomElement(DayOfWeek::cases()),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'consultation_duration' => 30,
            'is_active' => true,
        ];
    }

    public function on(DayOfWeek $day): static
    {
        return $this->state(fn () => ['day_of_week' => $day]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
