<?php

use App\Enums\AppointmentStatus;
use App\Enums\DayOfWeek;
use App\Enums\Priority;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\User;
use Illuminate\Support\Carbon;

/*
|--------------------------------------------------------------------------
| Disponibilités (Epic 5) & planning vétérinaire (Epic 6)
|--------------------------------------------------------------------------
| US-18, US-19 : définir et modifier les horaires de consultation.
| US-20, US-21, US-22 : consulter le planning, repérer les urgences,
| déplacer ou annuler un rendez-vous — un rendez-vous terminé restant
| immuable (§7).
*/

beforeEach(function () {
    // Mardi de la semaine en cours : « hier », « demain » et « aujourd'hui »
    // tombent alors toujours dans la même semaine ISO, ce qui rend les
    // assertions sur la vue hebdomadaire déterministes.
    Carbon::setTestNow(Carbon::now()->startOfWeek()->addDay()->setTime(9, 0));

    $this->vet = User::factory()->veterinarian()->create();
    $this->otherVet = User::factory()->veterinarian()->create();
    $this->owner = User::factory()->owner()->create();
});

afterEach(function () {
    Carbon::setTestNow();
});

/** Crée un rendez-vous placé au planning du vétérinaire du test. */
function planningAppointment(array $attributes = [], string $animalName = 'Rex'): Appointment
{
    $animal = Animal::factory()->create([
        'user_id' => test()->owner->id,
        'name' => $animalName,
    ]);

    return Appointment::factory()->create([
        'animal_id' => $animal->id,
        'veterinarian_id' => test()->vet->id,
        'scheduled_date' => Carbon::today()->toDateString(),
        'scheduled_time' => '10:00',
        'duration' => 30,
        'status' => AppointmentStatus::Confirmed,
        'priority' => Priority::Routine,
        ...$attributes,
    ]);
}

// --- US-18 / US-19 : disponibilités ----------------------------------------

test('le vétérinaire consulte ses disponibilités', function () {
    Availability::factory()->for($this->vet, 'veterinarian')->on(DayOfWeek::Monday)->create([
        'start_time' => '09:00',
        'end_time' => '12:00',
    ]);
    // L'horaire d'un confrère ne doit pas apparaître.
    Availability::factory()->for($this->otherVet, 'veterinarian')->on(DayOfWeek::Monday)->create([
        'start_time' => '14:00',
        'end_time' => '18:30',
    ]);

    $this->actingAs($this->vet)
        ->get(route('availabilities.index'))
        ->assertOk()
        ->assertSee('Lundi')
        ->assertSee('09:00')
        ->assertDontSee('18:30');
});

test('un propriétaire ne peut pas gérer de disponibilités', function () {
    // Les horaires de consultation relèvent du vétérinaire (US-18).
    $availability = Availability::factory()->for($this->vet, 'veterinarian')->create();

    $this->actingAs($this->owner)->get(route('availabilities.index'))->assertForbidden();
    $this->actingAs($this->owner)->get(route('availabilities.create'))->assertForbidden();
    $this->actingAs($this->owner)->post(route('availabilities.store'), [
        'day_of_week' => DayOfWeek::Monday->value,
        'start_time' => '09:00',
        'end_time' => '12:00',
        'consultation_duration' => 30,
    ])->assertForbidden();
    $this->actingAs($this->owner)->get(route('availabilities.edit', $availability))->assertForbidden();
    $this->actingAs($this->owner)->delete(route('availabilities.destroy', $availability))->assertForbidden();

    expect(Availability::count())->toBe(1);
});

test('le vétérinaire définit un horaire de consultation', function () {
    // US-18.
    $response = $this->actingAs($this->vet)->post(route('availabilities.store'), [
        'day_of_week' => DayOfWeek::Tuesday->value,
        'start_time' => '09:00',
        'end_time' => '12:00',
        'consultation_duration' => 20,
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('availabilities.index'));

    $availability = Availability::sole();

    expect($availability->veterinarian_id)->toBe($this->vet->id)
        ->and($availability->day_of_week)->toBe(DayOfWeek::Tuesday)
        ->and(substr($availability->start_time, 0, 5))->toBe('09:00')
        ->and(substr($availability->end_time, 0, 5))->toBe('12:00')
        ->and($availability->consultation_duration)->toBe(20)
        ->and($availability->is_active)->toBeTrue()
        ->and($availability->slotCount())->toBe(9);
});

test('un horaire ne peut pas se terminer avant de commencer', function () {
    $this->actingAs($this->vet)
        ->post(route('availabilities.store'), [
            'day_of_week' => DayOfWeek::Tuesday->value,
            'start_time' => '17:00',
            'end_time' => '09:00',
            'consultation_duration' => 30,
        ])
        ->assertSessionHasErrors('end_time');

    expect(Availability::count())->toBe(0);
});

test('deux horaires du même jour ne peuvent pas se chevaucher', function () {
    Availability::factory()->for($this->vet, 'veterinarian')->on(DayOfWeek::Tuesday)->create([
        'start_time' => '09:00',
        'end_time' => '12:00',
    ]);

    // 11:00 → 14:00 mord sur la plage existante.
    $this->actingAs($this->vet)
        ->post(route('availabilities.store'), [
            'day_of_week' => DayOfWeek::Tuesday->value,
            'start_time' => '11:00',
            'end_time' => '14:00',
            'consultation_duration' => 30,
        ])
        ->assertSessionHasErrors('start_time');

    expect(Availability::count())->toBe(1);

    // En revanche, une plage strictement contiguë est acceptée…
    $this->actingAs($this->vet)
        ->post(route('availabilities.store'), [
            'day_of_week' => DayOfWeek::Tuesday->value,
            'start_time' => '12:00',
            'end_time' => '14:00',
            'consultation_duration' => 30,
        ])
        ->assertSessionHasNoErrors();

    // … et le même horaire un autre jour ne pose aucun problème.
    $this->actingAs($this->vet)
        ->post(route('availabilities.store'), [
            'day_of_week' => DayOfWeek::Wednesday->value,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'consultation_duration' => 30,
        ])
        ->assertSessionHasNoErrors();

    expect(Availability::count())->toBe(3);
});

test('le vétérinaire modifie un horaire existant', function () {
    // US-19.
    $availability = Availability::factory()->for($this->vet, 'veterinarian')->on(DayOfWeek::Thursday)->create([
        'start_time' => '09:00',
        'end_time' => '12:00',
        'consultation_duration' => 30,
    ]);

    $this->actingAs($this->vet)
        ->patch(route('availabilities.update', $availability), [
            'day_of_week' => DayOfWeek::Friday->value,
            'start_time' => '14:00',
            'end_time' => '18:00',
            'consultation_duration' => 45,
            'is_active' => '0',
        ])
        ->assertRedirect(route('availabilities.index'))
        ->assertSessionHasNoErrors();

    $availability->refresh();

    expect($availability->day_of_week)->toBe(DayOfWeek::Friday)
        ->and(substr($availability->start_time, 0, 5))->toBe('14:00')
        ->and($availability->consultation_duration)->toBe(45)
        ->and($availability->is_active)->toBeFalse();
});

test('la modification ignore le chevauchement avec elle-même', function () {
    // US-19 : sans exclusion, un horaire se déclarerait en conflit avec sa
    // propre ligne en base.
    $availability = Availability::factory()->for($this->vet, 'veterinarian')->on(DayOfWeek::Monday)->create([
        'start_time' => '09:00',
        'end_time' => '12:00',
    ]);

    $this->actingAs($this->vet)
        ->patch(route('availabilities.update', $availability), [
            'day_of_week' => DayOfWeek::Monday->value,
            'start_time' => '09:30',
            'end_time' => '12:30',
            'consultation_duration' => 30,
            'is_active' => '1',
        ])
        ->assertSessionHasNoErrors();

    expect(substr($availability->refresh()->start_time, 0, 5))->toBe('09:30');
});

test('un vétérinaire ne touche pas aux horaires d\'un confrère', function () {
    $availability = Availability::factory()->for($this->otherVet, 'veterinarian')->create([
        'start_time' => '09:00',
        'end_time' => '12:00',
    ]);

    $this->actingAs($this->vet)->get(route('availabilities.edit', $availability))->assertForbidden();
    $this->actingAs($this->vet)->patch(route('availabilities.update', $availability), [
        'day_of_week' => DayOfWeek::Monday->value,
        'start_time' => '08:00',
        'end_time' => '10:00',
        'consultation_duration' => 30,
    ])->assertForbidden();
    $this->actingAs($this->vet)->delete(route('availabilities.destroy', $availability))->assertForbidden();

    expect(substr($availability->refresh()->start_time, 0, 5))->toBe('09:00');
});

test('le vétérinaire supprime un horaire', function () {
    $availability = Availability::factory()->for($this->vet, 'veterinarian')->create();

    $this->actingAs($this->vet)
        ->delete(route('availabilities.destroy', $availability))
        ->assertRedirect(route('availabilities.index'));

    expect(Availability::count())->toBe(0);
});

test('l\'administrateur définit un horaire pour le compte d\'un vétérinaire', function () {
    $admin = User::factory()->admin()->create();

    // Sans vétérinaire désigné, l'administrateur ne sait pas pour qui il saisit.
    $this->actingAs($admin)
        ->post(route('availabilities.store'), [
            'day_of_week' => DayOfWeek::Monday->value,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'consultation_duration' => 30,
        ])
        ->assertSessionHasErrors('veterinarian_id');

    $this->actingAs($admin)
        ->post(route('availabilities.store'), [
            'veterinarian_id' => $this->vet->id,
            'day_of_week' => DayOfWeek::Monday->value,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'consultation_duration' => 30,
        ])
        ->assertRedirect(route('availabilities.index'))
        ->assertSessionHasNoErrors();

    expect(Availability::sole()->veterinarian_id)->toBe($this->vet->id);

    // L'administrateur supervise l'ensemble du cabinet.
    $this->actingAs($admin)->get(route('availabilities.index'))->assertOk()->assertSee('Lundi');
});

// --- US-20 : planning -------------------------------------------------------

test('le planning du jour ne montre que les rendez-vous placés ce jour-là', function () {
    planningAppointment([], 'Rex');                                                  // aujourd'hui
    planningAppointment(['scheduled_date' => Carbon::tomorrow()->toDateString()], 'Bella');
    planningAppointment([                                                            // autre vétérinaire
        'veterinarian_id' => $this->otherVet->id,
    ], 'Milou');
    planningAppointment([                                                            // pas encore de créneau
        'scheduled_date' => null,
        'scheduled_time' => null,
        'status' => AppointmentStatus::PendingAnalysis,
        'priority' => null,
    ], 'Titi');
    planningAppointment(['status' => AppointmentStatus::Cancelled], 'Filou');

    $this->actingAs($this->vet)
        ->get(route('planning.index'))
        ->assertOk()
        ->assertSee('Rex')
        ->assertSee('10:00')
        ->assertDontSee('Bella')
        ->assertDontSee('Milou')
        ->assertDontSee('Titi')
        ->assertDontSee('Filou');
});

test('le planning de la semaine couvre les sept jours', function () {
    planningAppointment([], 'Rex');
    planningAppointment(['scheduled_date' => Carbon::today()->addDays(2)->toDateString()], 'Bella');
    // La semaine suivante n'est pas concernée.
    planningAppointment(['scheduled_date' => Carbon::today()->addWeek()->toDateString()], 'Nala');

    $response = $this->actingAs($this->vet)
        ->get(route('planning.index', ['view' => 'week']))
        ->assertOk()
        ->assertSee('Rex')
        ->assertSee('Bella')
        ->assertDontSee('Nala');

    foreach (DayOfWeek::cases() as $day) {
        $response->assertSee($day->label());
    }
});

test('le planning affiche les horaires et les créneaux encore libres', function () {
    // US-18 → US-20 : la disponibilité du jour alimente la liste des créneaux.
    Availability::factory()
        ->for($this->vet, 'veterinarian')
        ->on(DayOfWeek::from(strtolower(Carbon::today()->englishDayOfWeek)))
        ->create([
            'start_time' => '09:00',
            'end_time' => '11:00',
            'consultation_duration' => 60,
        ]);

    planningAppointment(['scheduled_time' => '09:00', 'duration' => 60], 'Rex');

    $this->actingAs($this->vet)
        ->get(route('planning.index'))
        ->assertOk()
        ->assertSee('Créneaux libres')
        // 09:00 est pris par Rex, il ne reste que 10:00.
        ->assertSee('10:00');
});

test('l\'administrateur voit le planning de tout le cabinet et peut le filtrer', function () {
    $admin = User::factory()->admin()->create();
    planningAppointment([], 'Rex');
    planningAppointment(['veterinarian_id' => $this->otherVet->id, 'scheduled_time' => '11:00'], 'Nala');

    $this->actingAs($admin)
        ->get(route('planning.index'))
        ->assertOk()
        ->assertSee('Rex')
        ->assertSee('Nala');

    $this->actingAs($admin)
        ->get(route('planning.index', ['veterinarian_id' => $this->vet->id]))
        ->assertOk()
        ->assertSee('Rex')
        ->assertDontSee('Nala');
});

test('un propriétaire n\'accède ni au planning ni aux urgences', function () {
    $this->actingAs($this->owner)->get(route('planning.index'))->assertForbidden();
    $this->actingAs($this->owner)->get(route('planning.emergencies'))->assertForbidden();
});

// --- US-21 : urgences -------------------------------------------------------

test('la vue des urgences ne retient que les cas urgents', function () {
    planningAppointment(['priority' => Priority::Emergency], 'Rex');
    planningAppointment(['priority' => Priority::Routine], 'Bella');
    planningAppointment(['priority' => Priority::Priority], 'Milou');
    planningAppointment([
        'priority' => Priority::Emergency,
        'status' => AppointmentStatus::Cancelled,
    ], 'Filou');
    // Urgence confiée à un confrère.
    planningAppointment([
        'priority' => Priority::Emergency,
        'veterinarian_id' => $this->otherVet->id,
    ], 'Nala');

    $this->actingAs($this->vet)
        ->get(route('planning.emergencies'))
        ->assertOk()
        ->assertSee('Rex')
        ->assertSee('Urgence')
        ->assertDontSee('Bella')
        ->assertDontSee('Milou')
        ->assertDontSee('Filou')
        ->assertDontSee('Nala');
});

test('les urgences remontent en tête du planning', function () {
    planningAppointment(['priority' => Priority::Emergency], 'Rex');

    $this->actingAs($this->vet)
        ->get(route('planning.index'))
        ->assertOk()
        ->assertSee('urgence à traiter')
        ->assertSee(route('planning.emergencies'));
});

// --- US-22 : déplacer / annuler --------------------------------------------

test('le vétérinaire déplace un rendez-vous', function () {
    $appointment = planningAppointment();
    $newDate = Carbon::tomorrow()->toDateString();

    $this->actingAs($this->vet)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => $newDate,
            'scheduled_time' => '15:30',
        ])
        ->assertRedirect(route('planning.index', ['date' => $newDate]))
        ->assertSessionHasNoErrors();

    $appointment->refresh();

    expect($appointment->scheduled_date->toDateString())->toBe($newDate)
        ->and(substr($appointment->scheduled_time, 0, 5))->toBe('15:30')
        ->and($appointment->status)->toBe(AppointmentStatus::Confirmed);
});

test('un rendez-vous terminé ne peut pas être déplacé', function () {
    // Règle métier §7 : le rendez-vous terminé est immuable.
    $appointment = planningAppointment(['status' => AppointmentStatus::Completed]);

    $this->actingAs($this->vet)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => Carbon::tomorrow()->toDateString(),
            'scheduled_time' => '15:30',
        ])
        ->assertForbidden();

    expect(substr($appointment->refresh()->scheduled_time, 0, 5))->toBe('10:00');
});

test('un rendez-vous terminé ne peut pas être annulé', function () {
    $appointment = planningAppointment(['status' => AppointmentStatus::Completed]);

    $this->actingAs($this->vet)
        ->patch(route('planning.cancel', $appointment))
        ->assertForbidden();

    expect($appointment->refresh()->status)->toBe(AppointmentStatus::Completed);
});

test('un rendez-vous ne peut pas être déplacé sur un créneau déjà occupé', function () {
    $appointment = planningAppointment([], 'Rex');
    planningAppointment(['scheduled_time' => '14:00', 'duration' => 60], 'Bella');

    // 14:30 tombe au milieu du rendez-vous de Bella (14:00 → 15:00).
    $this->actingAs($this->vet)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => Carbon::today()->toDateString(),
            'scheduled_time' => '14:30',
        ])
        ->assertSessionHasErrors('scheduled_time', null, 'reschedule_'.$appointment->id);

    expect(substr($appointment->refresh()->scheduled_time, 0, 5))->toBe('10:00');

    // 15:00 démarre juste après : le déplacement passe.
    $this->actingAs($this->vet)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => Carbon::today()->toDateString(),
            'scheduled_time' => '15:00',
        ])
        ->assertSessionHasNoErrors();

    expect(substr($appointment->refresh()->scheduled_time, 0, 5))->toBe('15:00');
});

test('un rendez-vous ne peut pas être déplacé dans le passé', function () {
    $appointment = planningAppointment();

    $this->actingAs($this->vet)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => Carbon::yesterday()->toDateString(),
            'scheduled_time' => '11:00',
        ])
        ->assertSessionHasErrors('scheduled_date', null, 'reschedule_'.$appointment->id);

    expect($appointment->refresh()->scheduled_date->toDateString())
        ->toBe(Carbon::today()->toDateString());
});

test('un vétérinaire ne déplace pas le rendez-vous d\'un confrère', function () {
    $appointment = planningAppointment(['veterinarian_id' => $this->otherVet->id]);

    $this->actingAs($this->vet)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => Carbon::tomorrow()->toDateString(),
            'scheduled_time' => '15:30',
        ])
        ->assertForbidden();
});

test('un propriétaire ne déplace pas un rendez-vous depuis le planning', function () {
    $appointment = planningAppointment();

    $this->actingAs($this->owner)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => Carbon::tomorrow()->toDateString(),
            'scheduled_time' => '15:30',
        ])
        ->assertForbidden();
});

test('le vétérinaire annule un rendez-vous et libère le créneau', function () {
    $appointment = planningAppointment();

    $this->actingAs($this->vet)
        ->patch(route('planning.cancel', $appointment), [
            'cancellation_reason' => 'Urgence chirurgicale sur un autre patient.',
        ])
        ->assertSessionHasNoErrors();

    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::Cancelled)
        ->and($appointment->cancelled_at)->not->toBeNull()
        ->and($appointment->cancellation_reason)->toBe('Urgence chirurgicale sur un autre patient.');

    // Le rendez-vous annulé disparaît du planning : il n'occupe plus de créneau.
    $this->actingAs($this->vet)
        ->get(route('planning.index'))
        ->assertOk()
        ->assertSee('Aucun rendez-vous ce jour-là')
        ->assertSee('0 rendez-vous');
});
