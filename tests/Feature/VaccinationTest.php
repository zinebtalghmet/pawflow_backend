<?php

use App\Models\Animal;
use App\Models\User;
use App\Models\Vaccination;

/*
|--------------------------------------------------------------------------
| Epic 8 — Vaccination (US-26 ajouter un vaccin)
|--------------------------------------------------------------------------
| Le vétérinaire alimente le carnet, le propriétaire le consulte en lecture
| seule. La date de rappel saisie ici alimente le job quotidien (US-27).
*/

beforeEach(function () {
    $this->owner = User::factory()->owner()->create([
        'first_name' => 'Camille',
        'last_name' => 'Durand',
    ]);

    $this->intruder = User::factory()->owner()->create();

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

function vaccinationPayload(array $overrides = []): array
{
    return array_merge([
        'vaccine_name' => 'Leptospirose',
        'vaccination_date' => now()->toDateString(),
        'reminder_date' => now()->addYear()->toDateString(),
        'notes' => 'Aucune réaction observée',
    ], $overrides);
}

// --- Accès ---------------------------------------------------------------

test('un visiteur non connecté est renvoyé vers la connexion', function () {
    $this->get(route('vaccinations.index', $this->animal))->assertRedirect(route('login'));
    $this->post(route('vaccinations.store', $this->animal), [])->assertRedirect(route('login'));
});

test('un propriétaire n\'accède pas au carnet d\'un animal qui n\'est pas le sien', function () {
    // §7 : le propriétaire n'accède qu'à ses propres animaux.
    $this->actingAs($this->intruder)
        ->get(route('vaccinations.index', $this->animal))
        ->assertForbidden();
});

// --- US-26 : ajouter un vaccin -------------------------------------------

test('US-26 : le vétérinaire enregistre un vaccin', function () {
    $this->actingAs($this->vet)
        ->post(route('vaccinations.store', $this->animal), vaccinationPayload())
        ->assertRedirect(route('vaccinations.index', $this->animal));

    $vaccination = Vaccination::sole();

    expect($vaccination->animal_id)->toBe($this->animal->id)
        // Le vétérinaire vient de la session, jamais du formulaire.
        ->and($vaccination->veterinarian_id)->toBe($this->vet->id)
        ->and($vaccination->vaccine_name)->toBe('Leptospirose')
        ->and($vaccination->reminder_date->toDateString())->toBe(now()->addYear()->toDateString())
        // Le rappel n'a pas encore été notifié : le job s'en chargera (US-27).
        ->and($vaccination->reminder_sent_at)->toBeNull();
});

test('US-26 : le formulaire de saisie est réservé au vétérinaire', function () {
    $this->actingAs($this->vet)
        ->get(route('vaccinations.index', $this->animal))
        ->assertOk()
        ->assertSee('Ajouter un vaccin')
        ->assertSee('Enregistrer le vaccin');

    $this->actingAs($this->owner)
        ->get(route('vaccinations.index', $this->animal))
        ->assertOk()
        ->assertDontSee('Enregistrer le vaccin');
});

test('US-26 : le propriétaire consulte son carnet en lecture seule', function () {
    Vaccination::factory()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
        'vaccine_name' => 'Rage',
    ]);

    $this->actingAs($this->owner)
        ->get(route('vaccinations.index', $this->animal))
        ->assertOk()
        ->assertSee('Carnet de vaccination')
        ->assertSee('Rage');

    // Le propriétaire ne peut pas alimenter le carnet lui-même.
    $this->actingAs($this->owner)
        ->post(route('vaccinations.store', $this->animal), vaccinationPayload())
        ->assertForbidden();

    expect(Vaccination::count())->toBe(1);
});

// --- Validation ----------------------------------------------------------

test('le nom du vaccin et la date sont obligatoires', function () {
    $this->actingAs($this->vet)
        ->from(route('vaccinations.index', $this->animal))
        ->post(route('vaccinations.store', $this->animal), [
            'vaccine_name' => '',
            'vaccination_date' => '',
        ])
        ->assertSessionHasErrors(['vaccine_name', 'vaccination_date']);

    expect(Vaccination::count())->toBe(0);
});

test('une vaccination ne peut pas être enregistrée dans le futur', function () {
    $this->actingAs($this->vet)
        ->from(route('vaccinations.index', $this->animal))
        ->post(route('vaccinations.store', $this->animal), vaccinationPayload([
            'vaccination_date' => now()->addDay()->toDateString(),
        ]))
        ->assertSessionHasErrors('vaccination_date');
});

test('le rappel doit être postérieur à la vaccination', function () {
    // Sinon le rappel partirait immédiatement au prochain passage du job.
    $this->actingAs($this->vet)
        ->from(route('vaccinations.index', $this->animal))
        ->post(route('vaccinations.store', $this->animal), vaccinationPayload([
            'vaccination_date' => now()->subMonth()->toDateString(),
            'reminder_date' => now()->subYear()->toDateString(),
        ]))
        ->assertSessionHasErrors('reminder_date');

    expect(Vaccination::count())->toBe(0);
});

test('la date de rappel reste facultative', function () {
    $this->actingAs($this->vet)
        ->post(route('vaccinations.store', $this->animal), vaccinationPayload(['reminder_date' => null]))
        ->assertRedirect(route('vaccinations.index', $this->animal));

    expect(Vaccination::sole()->reminder_date)->toBeNull();
});

// --- Suppression ---------------------------------------------------------

test('le vétérinaire retire une ligne saisie par erreur', function () {
    $vaccination = Vaccination::factory()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->actingAs($this->vet)
        ->delete(route('vaccinations.destroy', $vaccination))
        ->assertRedirect(route('vaccinations.index', $this->animal));

    expect(Vaccination::count())->toBe(0);
});

test('le propriétaire ne peut pas supprimer une ligne du carnet', function () {
    $vaccination = Vaccination::factory()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->actingAs($this->owner)
        ->delete(route('vaccinations.destroy', $vaccination))
        ->assertForbidden();

    expect(Vaccination::count())->toBe(1);
});
