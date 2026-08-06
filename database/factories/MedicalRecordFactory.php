<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalRecord>
 */
class MedicalRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'appointment_id' => null,
            'veterinarian_id' => User::factory()->veterinarian(),
            'consultation_date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'observations' => fake()->sentence(14),
            'diagnosis' => fake()->randomElement([
                'Entorse de la patte arrière',
                'Gastro-entérite légère',
                'Otite externe',
                'Dermatite allergique',
                'Bon état général',
            ]),
            'treatment' => fake()->randomElement([
                'Anti-inflammatoire 5 jours, repos strict',
                'Régime léger 48h, réhydratation',
                'Nettoyage auriculaire quotidien + antibiotique local',
                'Aucun traitement nécessaire',
            ]),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
