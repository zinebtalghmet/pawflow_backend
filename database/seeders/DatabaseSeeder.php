<?php

namespace Database\Seeders;

use App\Enums\DayOfWeek;
use App\Enums\Priority;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\MedicalRecord;
use App\Models\TriageAssessment;
use App\Models\User;
use App\Models\Vaccination;
use Illuminate\Database\Seeder;

/**
 * Jeu de démonstration couvrant tous les états du cycle de vie d'un
 * rendez-vous, pour que chaque écran ait des données à afficher.
 *
 * Comptes : mot de passe « password » pour tous.
 *   vet@pawflow.ai    — vétérinaire
 *   owner@pawflow.ai  — propriétaire
 *   admin@pawflow.ai  — administrateur
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $vet = User::factory()->veterinarian()->create([
            'first_name' => 'Sara',
            'last_name' => 'Benali',
            'email' => 'vet@pawflow.ai',
        ]);

        $owner = User::factory()->owner()->create([
            'first_name' => 'Youssef',
            'last_name' => 'Amrani',
            'email' => 'owner@pawflow.ai',
        ]);

        User::factory()->admin()->create([
            'first_name' => 'Admin',
            'last_name' => 'PawFlow',
            'email' => 'admin@pawflow.ai',
        ]);

        // --- Disponibilités du vétérinaire (US-18) ---
        foreach ([DayOfWeek::Monday, DayOfWeek::Tuesday, DayOfWeek::Wednesday, DayOfWeek::Thursday, DayOfWeek::Friday] as $day) {
            Availability::factory()->on($day)->create([
                'veterinarian_id' => $vet->id,
                'start_time' => '09:00',
                'end_time' => '17:00',
                'consultation_duration' => 30,
            ]);
        }

        // --- Animaux du propriétaire principal (US-05) ---
        $rex = Animal::factory()->dog()->create([
            'user_id' => $owner->id,
            'name' => 'Rex',
            'breed' => 'Berger allemand',
            'birth_date' => now()->subYears(4)->toDateString(),
            'weight' => 32.40,
        ]);

        $mia = Animal::factory()->cat()->create([
            'user_id' => $owner->id,
            'name' => 'Mia',
            'breed' => 'Européen',
            'birth_date' => now()->subYears(2)->toDateString(),
            'weight' => 4.10,
        ]);

        // --- Carnet de vaccination (US-26) + un rappel échu (US-27) ---
        Vaccination::factory()->create([
            'animal_id' => $rex->id,
            'veterinarian_id' => $vet->id,
            'vaccine_name' => 'Rage',
        ]);

        Vaccination::factory()->dueForReminder()->create([
            'animal_id' => $mia->id,
            'veterinarian_id' => $vet->id,
            'vaccine_name' => 'Typhus',
        ]);

        // --- Un rendez-vous par état du cycle de vie ---

        // 1. Demande en cours d'analyse (US-10, US-11).
        $pending = Appointment::factory()->create([
            'animal_id' => $rex->id,
            'reason' => 'Rex boite de la patte arrière droite depuis deux jours et gémit quand on le touche.',
        ]);
        TriageAssessment::factory()->pending()->create(['appointment_id' => $pending->id]);

        // 2. Créneau proposé, en attente de confirmation (US-12).
        $proposed = Appointment::factory()->slotProposed(Priority::Priority)->create([
            'animal_id' => $mia->id,
            'veterinarian_id' => $vet->id,
            'reason' => 'Mia ne mange plus depuis hier soir et reste cachée.',
        ]);
        TriageAssessment::factory()->priority()->create([
            'appointment_id' => $proposed->id,
            'symptoms' => ['anorexie', 'prostration'],
            'justification' => 'Anorexie de plus de 24h chez un chat : risque de lipidose hépatique.',
        ]);

        // 3. Urgence confirmée du jour (US-21, US-29).
        $emergency = Appointment::factory()->emergency()->create([
            'animal_id' => $rex->id,
            'veterinarian_id' => $vet->id,
            'reason' => 'Vomissements avec du sang depuis ce matin, Rex est très abattu.',
        ]);
        TriageAssessment::factory()->emergency()->create(['appointment_id' => $emergency->id]);

        // 4. Rendez-vous terminé, avec son compte rendu (US-23 → US-25, §7 immuable).
        $completed = Appointment::factory()->completed()->create([
            'animal_id' => $rex->id,
            'veterinarian_id' => $vet->id,
            'reason' => 'Contrôle annuel et vaccination.',
        ]);
        TriageAssessment::factory()->create([
            'appointment_id' => $completed->id,
            'symptoms' => ['aucun'],
            'severity_score' => 8,
            'justification' => 'Consultation de routine sans signe clinique inquiétant.',
        ]);
        MedicalRecord::factory()->create([
            'animal_id' => $rex->id,
            'appointment_id' => $completed->id,
            'veterinarian_id' => $vet->id,
            'consultation_date' => $completed->scheduled_date,
            'diagnosis' => 'Bon état général',
            'treatment' => 'Aucun traitement nécessaire',
        ]);

        // --- Quelques autres propriétaires pour peupler les listes ---
        User::factory()
            ->owner()
            ->count(3)
            ->has(Animal::factory()->count(2))
            ->create();
    }
}
