<?php

use App\Enums\Priority;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\User;
use App\Models\Vaccination;

/*
|--------------------------------------------------------------------------
| Epic 10 — Tableaux de bord (US-31 vétérinaire, US-32 propriétaire)
|--------------------------------------------------------------------------
*/

test('le propriétaire voit ses prochains rendez-vous et ses animaux', function () {
    $owner = User::factory()->owner()->create();
    $animal = Animal::factory()->create(['user_id' => $owner->id, 'name' => 'Rex']);

    Appointment::factory()->confirmed()->create([
        'animal_id' => $animal->id,
        'scheduled_date' => now()->addDays(3)->toDateString(),
    ]);

    $this->actingAs($owner)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard.owner')
        ->assertSee('Rex')
        ->assertSee('Mes prochains rendez-vous');
});

test('le propriétaire ne voit pas les animaux ni les rendez-vous des autres', function () {
    $owner = User::factory()->owner()->create();
    $other = User::factory()->owner()->create();

    Animal::factory()->create(['user_id' => $other->id, 'name' => 'AnimalDuVoisin']);
    Appointment::factory()->confirmed()->create([
        'animal_id' => Animal::factory()->create(['user_id' => $other->id])->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    $this->actingAs($owner)
        ->get('/dashboard')
        ->assertOk()
        ->assertDontSee('AnimalDuVoisin');
});

test('le vétérinaire voit le planning du jour et les urgences', function () {
    $vet = User::factory()->veterinarian()->create();
    $animal = Animal::factory()->create(['name' => 'Mia']);

    Appointment::factory()->emergency()->create([
        'animal_id' => $animal->id,
        'veterinarian_id' => $vet->id,
        'scheduled_date' => now()->toDateString(),
    ]);

    $this->actingAs($vet)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard.veterinarian')
        ->assertSee('Mia')
        ->assertSee('Urgences')
        ->assertSee('Planning du jour');
});

test('un vétérinaire ne voit que ses propres rendez-vous du jour', function () {
    $vet = User::factory()->veterinarian()->create();
    $colleague = User::factory()->veterinarian()->create();

    Appointment::factory()->confirmed()->create([
        'animal_id' => Animal::factory()->create(['name' => 'PatientDuCollegue'])->id,
        'veterinarian_id' => $colleague->id,
        'scheduled_date' => now()->toDateString(),
    ]);

    $this->actingAs($vet)
        ->get('/dashboard')
        ->assertOk()
        ->assertDontSee('PatientDuCollegue');
});

test('le tableau de bord vétérinaire liste les rappels de vaccination échus', function () {
    $vet = User::factory()->veterinarian()->create();

    Vaccination::factory()->dueForReminder()->create(['vaccine_name' => 'Leptospirose']);
    Vaccination::factory()->dueForReminder()->reminderSent()->create(['vaccine_name' => 'DejaEnvoye']);

    $this->actingAs($vet)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Leptospirose')
        ->assertDontSee('DejaEnvoye');
});

test('une urgence en attente de créneau reste comptée dans les demandes à traiter', function () {
    $vet = User::factory()->veterinarian()->create();

    // Analyse faite, priorité posée, mais aucun créneau attribué.
    Appointment::factory()->create([
        'veterinarian_id' => $vet->id,
        'priority' => Priority::Emergency,
    ]);

    $this->actingAs($vet)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Demandes à traiter');
});

test('le tableau de bord exige une authentification', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});
