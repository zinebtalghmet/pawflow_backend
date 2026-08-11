<?php

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Jobs\AnalyzeAppointmentJob;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\TriageAssessment;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| API REST (jetons Sanctum)
|--------------------------------------------------------------------------
| L'accent est mis sur le cloisonnement des données : une API qui laisse fuir
| les ressources d'autrui est plus dangereuse qu'une API absente.
*/

test('les endpoints exigent un jeton', function () {
    $this->getJson('/api/v1/animals')->assertUnauthorized();
    $this->getJson('/api/v1/appointments')->assertUnauthorized();
    $this->getJson('/api/v1/users')->assertUnauthorized();
});

// --- Animaux ---------------------------------------------------------------

test('un propriétaire ne liste que ses propres animaux', function () {
    $owner = User::factory()->owner()->create();
    Animal::factory()->create(['user_id' => $owner->id, 'name' => 'Rex']);
    Animal::factory()->create(['name' => 'AnimalDuVoisin']);

    Sanctum::actingAs($owner);

    $response = $this->getJson('/api/v1/animals')->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.name'))->toBe('Rex');
});

test('un vétérinaire voit les animaux du cabinet', function () {
    Animal::factory()->count(3)->create();

    Sanctum::actingAs(User::factory()->veterinarian()->create());

    expect($this->getJson('/api/v1/animals')->assertOk()->json('data'))->toHaveCount(3);
});

test("l'animal créé appartient au porteur du jeton, pas à l'identifiant envoyé", function () {
    $owner = User::factory()->owner()->create();
    $other = User::factory()->owner()->create();

    Sanctum::actingAs($owner);

    $this->postJson('/api/v1/animals', [
        'name' => 'Mia',
        'species' => 'chat',
        'user_id' => $other->id, // tentative d'attribution à un tiers
    ])->assertCreated();

    expect(Animal::where('name', 'Mia')->first()->user_id)->toBe($owner->id);
});

test("un propriétaire ne peut pas lire l'animal d'un autre", function () {
    $animal = Animal::factory()->create();

    Sanctum::actingAs(User::factory()->owner()->create());

    $this->getJson("/api/v1/animals/{$animal->id}")->assertForbidden();
});

test('un animal inexistant renvoie 404', function () {
    Sanctum::actingAs(User::factory()->owner()->create());

    $this->getJson('/api/v1/animals/9999')->assertNotFound();
});

// --- Rendez-vous -----------------------------------------------------------

test('la demande répond 202 et met l\'analyse en file d\'attente', function () {
    Queue::fake();

    $owner = User::factory()->owner()->create();
    $animal = Animal::factory()->create(['user_id' => $owner->id]);

    Sanctum::actingAs($owner);

    $this->postJson('/api/v1/appointments', [
        'animal_id' => $animal->id,
        'reason' => 'Mon chien boite de la patte arrière depuis deux jours.',
    ])
        ->assertStatus(202)
        ->assertJsonPath('data.status', AppointmentStatus::PendingAnalysis->value)
        ->assertJsonPath('data.veterinarian_id', null);

    Queue::assertPushed(AnalyzeAppointmentJob::class);

    expect(TriageAssessment::count())->toBe(1);
});

test("on ne demande pas de rendez-vous pour l'animal d'un autre", function () {
    Queue::fake();

    $animal = Animal::factory()->create();

    Sanctum::actingAs(User::factory()->owner()->create());

    $this->postJson('/api/v1/appointments', [
        'animal_id' => $animal->id,
        'reason' => 'Motif suffisamment long pour passer la validation.',
    ])->assertStatus(422)->assertJsonValidationErrors('animal_id');

    Queue::assertNothingPushed();
});

test('un propriétaire ne liste que les rendez-vous de ses animaux', function () {
    $owner = User::factory()->owner()->create();
    Appointment::factory()->create([
        'animal_id' => Animal::factory()->create(['user_id' => $owner->id])->id,
    ]);
    Appointment::factory()->count(2)->create();

    Sanctum::actingAs($owner);

    expect($this->getJson('/api/v1/appointments')->assertOk()->json('data'))->toHaveCount(1);
});

test('le vétérinaire modifie la priorité sans écraser l\'analyse IA', function () {
    $vet = User::factory()->veterinarian()->create();
    $appointment = Appointment::factory()->slotProposed(Priority::Routine)->create();
    $triage = TriageAssessment::factory()->create([
        'appointment_id' => $appointment->id,
        'suggested_priority' => Priority::Routine,
    ]);

    Sanctum::actingAs($vet);

    $this->putJson("/api/v1/appointments/{$appointment->id}", [
        'priority' => Priority::Emergency->value,
    ])->assertOk();

    expect($appointment->fresh()->priority)->toBe(Priority::Emergency)
        ->and($appointment->fresh()->priority_overridden_by)->toBe($vet->id)
        ->and($triage->fresh()->suggested_priority)->toBe(Priority::Routine);
});

test('un propriétaire ne peut pas modifier la priorité', function () {
    $owner = User::factory()->owner()->create();
    $appointment = Appointment::factory()->slotProposed()->create([
        'animal_id' => Animal::factory()->create(['user_id' => $owner->id])->id,
    ]);

    Sanctum::actingAs($owner);

    $this->putJson("/api/v1/appointments/{$appointment->id}", [
        'priority' => Priority::Emergency->value,
    ])->assertForbidden();
});

test('§7 : un rendez-vous terminé est immuable via l\'API', function () {
    $appointment = Appointment::factory()->completed()->create();

    Sanctum::actingAs(User::factory()->veterinarian()->create());

    $this->putJson("/api/v1/appointments/{$appointment->id}", [
        'priority' => Priority::Emergency->value,
    ])->assertForbidden();

    $this->deleteJson("/api/v1/appointments/{$appointment->id}")->assertForbidden();
});

// --- Utilisateurs : élévation de privilèges --------------------------------

test('un utilisateur ne peut pas se promouvoir administrateur', function () {
    $owner = User::factory()->owner()->create();

    Sanctum::actingAs($owner);

    $this->putJson("/api/v1/users/{$owner->id}", [
        'first_name' => 'Youssef',
        'role' => UserRole::Admin->value,
    ])->assertOk();

    expect($owner->fresh()->role)->toBe(UserRole::Owner)
        ->and($owner->fresh()->first_name)->toBe('Youssef');
});

test('un administrateur peut, lui, changer un rôle', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->owner()->create();

    Sanctum::actingAs($admin);

    $this->putJson("/api/v1/users/{$target->id}", [
        'role' => UserRole::Veterinarian->value,
    ])->assertOk();

    expect($target->fresh()->role)->toBe(UserRole::Veterinarian);
});

test('un utilisateur ne consulte ni ne modifie le compte d\'un tiers', function () {
    $other = User::factory()->owner()->create();

    Sanctum::actingAs(User::factory()->owner()->create());

    $this->getJson("/api/v1/users/{$other->id}")->assertForbidden();
    $this->putJson("/api/v1/users/{$other->id}", ['first_name' => 'Pirate'])->assertForbidden();
});

test('la liste des comptes ne révèle pas les propriétaires à un non-administrateur', function () {
    User::factory()->owner()->count(3)->create();
    User::factory()->veterinarian()->count(2)->create();

    Sanctum::actingAs(User::factory()->owner()->create());

    $data = $this->getJson('/api/v1/users')->assertOk()->json('data');

    expect($data)->toHaveCount(2)
        ->and(collect($data)->pluck('role')->unique()->all())->toBe(['veterinarian']);
});

test('seul un administrateur supprime un compte', function () {
    $target = User::factory()->owner()->create();

    Sanctum::actingAs(User::factory()->veterinarian()->create());
    $this->deleteJson("/api/v1/users/{$target->id}")->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->deleteJson("/api/v1/users/{$target->id}")->assertOk();

    expect(User::find($target->id))->toBeNull();
});
