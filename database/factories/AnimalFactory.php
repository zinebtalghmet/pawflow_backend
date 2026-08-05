<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Animal>
 */
class AnimalFactory extends Factory
{
    public function definition(): array
    {
        $species = fake()->randomElement(['chien', 'chat', 'lapin', 'oiseau', 'furet']);

        return [
            'user_id' => User::factory()->owner(),
            'name' => fake()->firstName(),
            'species' => $species,
            'breed' => fake()->optional()->word(),
            'gender' => fake()->randomElement(['male', 'female']),
            'birth_date' => fake()->dateTimeBetween('-14 years', '-3 months')->format('Y-m-d'),
            'weight' => fake()->randomFloat(2, 0.5, 60),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function dog(): static
    {
        return $this->state(fn () => ['species' => 'chien']);
    }

    public function cat(): static
    {
        return $this->state(fn () => ['species' => 'chat']);
    }
}
