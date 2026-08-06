<?php

use App\Enums\AppointmentStatus;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Notifications\AppointmentStatusChanged;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| Epic 7 — Consultation (US-23 observations, US-24 diagnostic, US-25 traitement)
|--------------------------------------------------------------------------
| Le compte rendu se saisit depuis un rendez-vous et le clôture : règle §7, un
| rendez-vous terminé est immuable et n'accepte plus de nouvelle consultation.
*/

beforeEach(function () {
    $this->owner = User::factory()->owner()->create([
        'first_name' => 'Camille',
        'last_name' => 'Durand',
    ]);

    $this->vet = User::factory()->veterinarian()->create([
        'first_name' => 'Sophie',
        'last_name' => 'Leroy',
    ]);

    $this->otherVet = User::factory()->veterinarian()->create();

    $this->animal = Animal::factory()->create([
        'user_id' => $this->owner->id,
        'name' => 'Rex',
        'species' => 'chien',
    ]);

    $this->appointment = Appointment::factory()->confirmed()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
        'reason' => 'Boiterie de la patte arrière depuis deux jours.',
    ]);
});

function consultationPayload(array $overrides = []): array
{
    return array_merge([
        'consultation_date' => now()->toDateString(),
        'observations' => 'Boiterie franche à froid, aucune douleur à la palpation profonde.',
        'diagnosis' => 'Entorse du grasset droit',
        'treatment' => 'Anti-inflammatoire 5 jours, repos strict',
        'notes' => 'Contrôle dans deux semaines',
    ], $overrides);
}

// --- Accès ---------------------------------------------------------------

test('un visiteur non connecté est renvoyé vers la connexion', function () {
    $this->get(route('medical-records.create', $this->appointment))->assertRedirect(route('login'));
    $this->post(route('medical-records.store', $this->appointment), [])->assertRedirect(route('login'));
});

test('le propriétaire ne peut pas rédiger de compte rendu', function () {
    // Epic 7 : la consultation est réservée au vétérinaire.
    $this->actingAs($this->owner)
        ->get(route('medical-records.create', $this->appointment))
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->post(route('medical-records.store', $this->appointment), consultationPayload())
        ->assertForbidden();

    expect(MedicalRecord::count())->toBe(0);
});

// --- US-23 : ajouter une consultation ------------------------------------

test('US-23 : le vétérinaire ouvre le formulaire depuis le rendez-vous', function () {
    $this->actingAs($this->vet)
        ->get(route('medical-records.create', $this->appointment))
        ->assertOk()
        ->assertSee('Nouvelle consultation')
        ->assertSee('Rex')
        ->assertSee('Boiterie de la patte arrière depuis deux jours.')
        ->assertSee('Observations');
});

test('US-23 / US-24 / US-25 : la consultation enregistre observations, diagnostic et traitement', function () {
    $this->actingAs($this->vet)
        ->post(route('medical-records.store', $this->appointment), consultationPayload())
        ->assertRedirect(route('animals.medical-record', $this->animal));

    $record = MedicalRecord::sole();

    expect($record->animal_id)->toBe($this->animal->id)
        ->and($record->appointment_id)->toBe($this->appointment->id)
        // Le vétérinaire vient de la session, jamais du formulaire.
        ->and($record->veterinarian_id)->toBe($this->vet->id)
        ->and($record->observations)->toContain('Boiterie franche')
        ->and($record->diagnosis)->toBe('Entorse du grasset droit')
        ->and($record->treatment)->toBe('Anti-inflammatoire 5 jours, repos strict')
        ->and($record->consultation_date->toDateString())->toBe(now()->toDateString());
});

test('la consultation apparaît dans le dossier médical de l\'animal', function () {
    // US-09 : l'historique suit l'animal.
    $this->actingAs($this->vet)->post(route('medical-records.store', $this->appointment), consultationPayload());

    $this->actingAs($this->owner)
        ->get(route('animals.medical-record', $this->animal))
        ->assertOk()
        ->assertSee('Entorse du grasset droit');
});

// --- §7 : la consultation clôt le rendez-vous ----------------------------

test('enregistrer une consultation clôture le rendez-vous', function () {
    $this->actingAs($this->vet)
        ->post(route('medical-records.store', $this->appointment), consultationPayload());

    $appointment = $this->appointment->fresh();

    expect($appointment->status)->toBe(AppointmentStatus::Completed)
        // §7 : le rendez-vous terminé devient immuable.
        ->and($appointment->isEditable())->toBeFalse();
});

test('un rendez-vous déjà terminé refuse une nouvelle consultation', function () {
    $completed = Appointment::factory()->completed()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->actingAs($this->vet)
        ->get(route('medical-records.create', $completed))
        ->assertForbidden();

    $this->actingAs($this->vet)
        ->post(route('medical-records.store', $completed), consultationPayload())
        ->assertForbidden();

    expect(MedicalRecord::count())->toBe(0);
});

test('un rendez-vous annulé refuse une consultation', function () {
    $cancelled = Appointment::factory()->cancelled()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->actingAs($this->vet)
        ->post(route('medical-records.store', $cancelled), consultationPayload())
        ->assertForbidden();

    expect(MedicalRecord::count())->toBe(0);
});

// --- US-28 : le propriétaire est informé ---------------------------------

test('US-28 : la clôture de la consultation notifie le propriétaire', function () {
    Notification::fake();

    $this->actingAs($this->vet)
        ->post(route('medical-records.store', $this->appointment), consultationPayload());

    Notification::assertSentTo(
        $this->owner,
        AppointmentStatusChanged::class,
        fn (AppointmentStatusChanged $notification) => $notification->appointment->is($this->appointment)
    );

    Notification::assertNotSentTo($this->vet, AppointmentStatusChanged::class);
});

// --- Validation ----------------------------------------------------------

test('les observations sont obligatoires', function () {
    $this->actingAs($this->vet)
        ->from(route('medical-records.create', $this->appointment))
        ->post(route('medical-records.store', $this->appointment), consultationPayload(['observations' => '']))
        ->assertSessionHasErrors('observations');

    expect(MedicalRecord::count())->toBe(0)
        ->and($this->appointment->fresh()->status)->toBe(AppointmentStatus::Confirmed);
});

test('une consultation ne peut pas être datée dans le futur', function () {
    $this->actingAs($this->vet)
        ->from(route('medical-records.create', $this->appointment))
        ->post(route('medical-records.store', $this->appointment), consultationPayload([
            'consultation_date' => now()->addWeek()->toDateString(),
        ]))
        ->assertSessionHasErrors('consultation_date');

    expect(MedicalRecord::count())->toBe(0);
});

// --- US-24 / US-25 : corriger le compte rendu ----------------------------

test('US-24 : le vétérinaire auteur corrige son compte rendu', function () {
    $this->actingAs($this->vet)->post(route('medical-records.store', $this->appointment), consultationPayload());

    $record = MedicalRecord::sole();

    $this->actingAs($this->vet)
        ->get(route('medical-records.edit', $record))
        ->assertOk()
        ->assertSee('Entorse du grasset droit');

    $this->actingAs($this->vet)
        ->patch(route('medical-records.update', $record), consultationPayload([
            'diagnosis' => 'Rupture partielle du ligament croisé',
            'treatment' => 'Repos strict 3 semaines, contrôle radiographique',
        ]))
        ->assertRedirect(route('animals.medical-record', $this->animal));

    expect($record->fresh()->diagnosis)->toBe('Rupture partielle du ligament croisé')
        // Corriger le compte rendu ne rouvre pas le rendez-vous (§7).
        ->and($this->appointment->fresh()->status)->toBe(AppointmentStatus::Completed);
});

test('un autre vétérinaire ne peut pas réécrire le compte rendu', function () {
    $record = MedicalRecord::factory()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->actingAs($this->otherVet)
        ->get(route('medical-records.edit', $record))
        ->assertForbidden();

    $this->actingAs($this->otherVet)
        ->patch(route('medical-records.update', $record), consultationPayload())
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->get(route('medical-records.edit', $record))
        ->assertForbidden();
});

test('un rendez-vous ne porte qu\'un seul compte rendu', function () {
    // Compte rendu déjà commencé sur ce rendez-vous : la saisie bascule sur sa
    // correction au lieu d'en créer un second.
    $record = MedicalRecord::factory()->create([
        'animal_id' => $this->animal->id,
        'appointment_id' => $this->appointment->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->actingAs($this->vet)
        ->get(route('medical-records.create', $this->appointment))
        ->assertRedirect(route('medical-records.edit', $record));

    expect(MedicalRecord::where('appointment_id', $this->appointment->id)->count())->toBe(1);
});
