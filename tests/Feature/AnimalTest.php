<?php

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Models\Vaccination;

/*
|--------------------------------------------------------------------------
| Epic 2 — Gestion des animaux (US-05 → US-09)
|--------------------------------------------------------------------------
| Règle métier §7 : un propriétaire n'accède qu'à ses propres animaux. Le
| vétérinaire dispose d'un accès en lecture seule pour préparer ses
| consultations.
*/

beforeEach(function () {
    $this->owner = User::factory()->owner()->create([
        'first_name' => 'Camille',
        'last_name' => 'Durand',
    ]);

    $this->intruder = User::factory()->owner()->create([
        'first_name' => 'Paul',
        'last_name' => 'Martin',
    ]);

    $this->vet = User::factory()->veterinarian()->create([
        'first_name' => 'Sophie',
        'last_name' => 'Leroy',
    ]);

    $this->animal = Animal::factory()->create([
        'user_id' => $this->owner->id,
        'name' => 'Rex',
        'species' => 'chien',
    ]);
});

// --- Accès --------------------------------------------------------------

test('un visiteur non connecté est renvoyé vers la connexion', function () {
    $this->get(route('animals.index'))->assertRedirect(route('login'));
    $this->get(route('animals.create'))->assertRedirect(route('login'));
    $this->get(route('animals.show', $this->animal))->assertRedirect(route('login'));
    $this->get(route('animals.medical-record', $this->animal))->assertRedirect(route('login'));
    $this->post(route('animals.store'), [])->assertRedirect(route('login'));
    $this->delete(route('animals.destroy', $this->animal))->assertRedirect(route('login'));
});

// --- US-06 : consulter mes animaux --------------------------------------

test('US-06 : un propriétaire ne voit que ses propres animaux', function () {
    Animal::factory()->create([
        'user_id' => $this->intruder->id,
        'name' => 'Garfield',
    ]);

    $this->actingAs($this->owner)
        ->get(route('animals.index'))
        ->assertOk()
        ->assertSee('Rex')
        ->assertDontSee('Garfield');
});

test('US-06 : le vétérinaire consulte les animaux du cabinet', function () {
    Animal::factory()->create([
        'user_id' => $this->intruder->id,
        'name' => 'Garfield',
    ]);

    $this->actingAs($this->vet)
        ->get(route('animals.index'))
        ->assertOk()
        ->assertSee('Rex')
        ->assertSee('Garfield');
});

test('US-06 : la liste affiche un état vide quand le propriétaire n\'a aucun animal', function () {
    $this->actingAs($this->intruder)
        ->get(route('animals.index'))
        ->assertOk()
        ->assertSee("Vous n'avez pas encore d'animal");
});

// --- US-05 : ajouter un animal ------------------------------------------

test('US-05 : le propriétaire accède au formulaire d\'ajout', function () {
    $this->actingAs($this->owner)
        ->get(route('animals.create'))
        ->assertOk()
        ->assertSee('Ajouter un animal');
});

test('US-05 : le vétérinaire ne peut pas créer d\'animal', function () {
    $this->actingAs($this->vet)->get(route('animals.create'))->assertForbidden();

    $this->actingAs($this->vet)
        ->post(route('animals.store'), ['name' => 'Milou', 'species' => 'chien'])
        ->assertForbidden();

    $this->assertDatabaseMissing('animals', ['name' => 'Milou']);
});

test('US-05 : un propriétaire enregistre un animal', function () {
    $response = $this->actingAs($this->owner)->post(route('animals.store'), [
        'name' => 'Milou',
        'species' => 'chien',
        'breed' => 'Fox-terrier',
        'gender' => 'male',
        'birth_date' => '2022-04-01',
        'weight' => 8.5,
        'notes' => 'Très joueur',
    ]);

    $animal = Animal::firstWhere('name', 'Milou');

    $response->assertSessionHasNoErrors()->assertRedirect(route('animals.show', $animal));

    expect($animal)->not->toBeNull()
        ->and($animal->user_id)->toBe($this->owner->id)
        ->and($animal->species)->toBe('chien')
        ->and($animal->gender)->toBe('male')
        ->and((float) $animal->weight)->toBe(8.5)
        ->and($animal->birth_date->format('Y-m-d'))->toBe('2022-04-01');
});

test('US-05 : le propriétaire est toujours l\'utilisateur connecté, jamais celui du formulaire', function () {
    // §7 : le user_id ne doit pas pouvoir être détourné depuis la requête.
    $this->actingAs($this->owner)->post(route('animals.store'), [
        'user_id' => $this->intruder->id,
        'name' => 'Milou',
        'species' => 'chien',
    ]);

    expect(Animal::firstWhere('name', 'Milou')->user_id)->toBe($this->owner->id);
});

test('US-05 : le nom et l\'espèce sont obligatoires', function () {
    $this->actingAs($this->owner)
        ->from(route('animals.create'))
        ->post(route('animals.store'), ['name' => '', 'species' => ''])
        ->assertSessionHasErrors(['name', 'species'])
        ->assertRedirect(route('animals.create'));

    expect(Animal::count())->toBe(1); // seul Rex existe toujours
});

test('US-05 : les données incohérentes sont refusées', function () {
    $this->actingAs($this->owner)
        ->from(route('animals.create'))
        ->post(route('animals.store'), [
            'name' => 'Milou',
            'species' => 'chien',
            'gender' => 'inconnu',
            'birth_date' => now()->addYear()->toDateString(),
            'weight' => -3,
        ])
        ->assertSessionHasErrors(['gender', 'birth_date', 'weight']);

    $this->assertDatabaseMissing('animals', ['name' => 'Milou']);
});

// --- Fiche animal --------------------------------------------------------

test('la fiche d\'un animal est visible par son propriétaire et par le vétérinaire', function () {
    $this->actingAs($this->owner)
        ->get(route('animals.show', $this->animal))
        ->assertOk()
        ->assertSee('Rex')
        ->assertSee('Camille Durand');

    $this->actingAs($this->vet)
        ->get(route('animals.show', $this->animal))
        ->assertOk()
        ->assertSee('Rex');
});

test('la fiche rappelle les derniers rendez-vous de l\'animal', function () {
    Appointment::factory()->confirmed()->create([
        'animal_id' => $this->animal->id,
        'reason' => 'Controle de routine apres operation',
    ]);

    $this->actingAs($this->owner)
        ->get(route('animals.show', $this->animal))
        ->assertOk()
        ->assertSee('Controle de routine apres operation')
        ->assertSee('Confirmé');
});

test('§7 : un propriétaire ne peut pas consulter l\'animal d\'un autre', function () {
    $this->actingAs($this->intruder)
        ->get(route('animals.show', $this->animal))
        ->assertForbidden();
});

test('un animal inexistant renvoie une 404', function () {
    $this->actingAs($this->owner)
        ->get(route('animals.show', 99999))
        ->assertNotFound();
});

// --- US-07 : modifier un animal -----------------------------------------

test('US-07 : le propriétaire modifie son animal', function () {
    $this->actingAs($this->owner)
        ->get(route('animals.edit', $this->animal))
        ->assertOk()
        ->assertSee('Rex');

    $this->actingAs($this->owner)
        ->patch(route('animals.update', $this->animal), [
            'name' => 'Rexy',
            'species' => 'chien',
            'breed' => 'Berger allemand',
            'gender' => 'female',
            'birth_date' => '2021-06-15',
            'weight' => 32.4,
            'notes' => 'Allergie au poulet',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('animals.show', $this->animal));

    $this->animal->refresh();

    expect($this->animal->name)->toBe('Rexy')
        ->and($this->animal->breed)->toBe('Berger allemand')
        ->and($this->animal->gender)->toBe('female')
        ->and((float) $this->animal->weight)->toBe(32.4)
        ->and($this->animal->notes)->toBe('Allergie au poulet')
        ->and($this->animal->user_id)->toBe($this->owner->id);
});

test('US-07 : le nom ne peut pas être vidé', function () {
    $this->actingAs($this->owner)
        ->from(route('animals.edit', $this->animal))
        ->patch(route('animals.update', $this->animal), ['name' => '', 'species' => 'chien'])
        ->assertSessionHasErrors('name');

    expect($this->animal->fresh()->name)->toBe('Rex');
});

test('§7 : un propriétaire ne peut ni ouvrir ni soumettre le formulaire d\'un autre animal', function () {
    $this->actingAs($this->intruder)
        ->get(route('animals.edit', $this->animal))
        ->assertForbidden();

    $this->actingAs($this->intruder)
        ->patch(route('animals.update', $this->animal), [
            'name' => 'Volé',
            'species' => 'chat',
        ])
        ->assertForbidden();

    expect($this->animal->fresh()->name)->toBe('Rex');
});

test('le vétérinaire ne modifie pas les animaux : son accès est en lecture seule', function () {
    $this->actingAs($this->vet)
        ->get(route('animals.edit', $this->animal))
        ->assertForbidden();

    $this->actingAs($this->vet)
        ->patch(route('animals.update', $this->animal), [
            'name' => 'Rexy',
            'species' => 'chien',
        ])
        ->assertForbidden();

    expect($this->animal->fresh()->name)->toBe('Rex');
});

// --- US-08 : supprimer un animal ----------------------------------------

test('US-08 : le propriétaire supprime son animal et son historique', function () {
    MedicalRecord::factory()->count(2)->create(['animal_id' => $this->animal->id]);
    Vaccination::factory()->create(['animal_id' => $this->animal->id]);

    $this->actingAs($this->owner)
        ->delete(route('animals.destroy', $this->animal))
        ->assertRedirect(route('animals.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('animals', ['id' => $this->animal->id]);
    $this->assertDatabaseMissing('medical_records', ['animal_id' => $this->animal->id]);
    $this->assertDatabaseMissing('vaccinations', ['animal_id' => $this->animal->id]);
});

test('§7 : un propriétaire ne peut pas supprimer l\'animal d\'un autre', function () {
    $this->actingAs($this->intruder)
        ->delete(route('animals.destroy', $this->animal))
        ->assertForbidden();

    $this->assertDatabaseHas('animals', ['id' => $this->animal->id, 'name' => 'Rex']);
});

test('le vétérinaire ne peut pas supprimer un animal', function () {
    $this->actingAs($this->vet)
        ->delete(route('animals.destroy', $this->animal))
        ->assertForbidden();

    $this->assertDatabaseHas('animals', ['id' => $this->animal->id]);
});

// --- US-09 : consulter le dossier médical --------------------------------

test('US-09 : le dossier médical liste les consultations du plus récent au plus ancien', function () {
    MedicalRecord::factory()->create([
        'animal_id' => $this->animal->id,
        'consultation_date' => '2025-01-10',
        'diagnosis' => 'Fracture ancienne',
    ]);

    MedicalRecord::factory()->create([
        'animal_id' => $this->animal->id,
        'consultation_date' => '2026-03-15',
        'diagnosis' => 'Otite recente',
    ]);

    $this->actingAs($this->owner)
        ->get(route('animals.medical-record', $this->animal))
        ->assertOk()
        ->assertSeeInOrder(['15/03/2026', 'Otite recente', '10/01/2025', 'Fracture ancienne']);
});

test('US-09 : le dossier médical affiche aussi les vaccinations', function () {
    Vaccination::factory()->create([
        'animal_id' => $this->animal->id,
        'vaccine_name' => 'Rage',
        'vaccination_date' => '2026-02-01',
        'reminder_date' => '2027-02-01',
    ]);

    $this->actingAs($this->owner)
        ->get(route('animals.medical-record', $this->animal))
        ->assertOk()
        ->assertSee('Rage')
        ->assertSee('01/02/2026')
        ->assertSee('01/02/2027');
});

test('US-09 : un dossier vide reste consultable', function () {
    $this->actingAs($this->owner)
        ->get(route('animals.medical-record', $this->animal))
        ->assertOk()
        ->assertSee('Aucune consultation enregistrée pour cet animal.')
        ->assertSee('Aucun vaccin enregistré pour cet animal.');
});

test('US-09 : le vétérinaire consulte le dossier, pas les autres propriétaires', function () {
    MedicalRecord::factory()->create([
        'animal_id' => $this->animal->id,
        'diagnosis' => 'Gastro-enterite',
    ]);

    $this->actingAs($this->vet)
        ->get(route('animals.medical-record', $this->animal))
        ->assertOk()
        ->assertSee('Gastro-enterite');

    $this->actingAs($this->intruder)
        ->get(route('animals.medical-record', $this->animal))
        ->assertForbidden();
});
