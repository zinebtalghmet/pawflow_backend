<?php

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Jobs\AnalyzeAppointmentJob;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\TriageAssessment;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

/*
|--------------------------------------------------------------------------
| Epic 3 — Demande de rendez-vous (US-10 → US-14)
|--------------------------------------------------------------------------
| Le parcours propriétaire : déposer une demande, suivre son analyse, recevoir
| un créneau, le confirmer ou l'annuler. Plus les garde-fous du §7.
*/

/** Crée un propriétaire et son animal. */
function appointmentOwnerWithAnimal(): array
{
    $owner = User::factory()->owner()->create();
    $animal = Animal::factory()->create(['user_id' => $owner->id]);

    return [$owner, $animal];
}

test('US-10 : la demande répond 202 Accepted et met l\'analyse en file d\'attente', function () {
    // §5 : le traitement n'est pas terminé quand la requête se termine.
    Queue::fake();

    [$owner, $animal] = appointmentOwnerWithAnimal();

    $response = $this->actingAs($owner)->postJson(route('appointments.store'), [
        'animal_id' => $animal->id,
        'reason' => 'Mon chien boite de la patte arrière depuis deux jours.',
    ]);

    $response->assertStatus(202);

    $appointment = Appointment::firstOrFail();

    expect($appointment->status)->toBe(AppointmentStatus::PendingAnalysis)
        ->and($appointment->veterinarian_id)->toBeNull()
        ->and($appointment->scheduled_date)->toBeNull()
        ->and($appointment->scheduled_time)->toBeNull()
        ->and($appointment->priority)->toBeNull()
        ->and($appointment->triageAssessment)->not->toBeNull()
        ->and($appointment->triageAssessment->status)->toBe(TriageAssessment::STATUS_PENDING);

    Queue::assertPushed(
        AnalyzeAppointmentJob::class,
        fn (AnalyzeAppointmentJob $job) => $job->appointment->is($appointment)
    );
});

test('US-10 : en navigation classique, la demande redirige vers le suivi de l\'analyse', function () {
    Queue::fake();

    [$owner, $animal] = appointmentOwnerWithAnimal();

    $response = $this->actingAs($owner)->post(route('appointments.store'), [
        'animal_id' => $animal->id,
        'reason' => 'Vaccination annuelle à renouveler.',
        'preferred_date' => now()->addWeek()->toDateString(),
    ]);

    $appointment = Appointment::firstOrFail();

    $response->assertRedirect(route('appointments.show', $appointment));

    expect($appointment->preferred_date->toDateString())->toBe(now()->addWeek()->toDateString());
});

test('US-10 : on ne demande pas un rendez-vous pour l\'animal de quelqu\'un d\'autre', function () {
    // §7 : le rendez-vous est lié à un animal du demandeur.
    Queue::fake();

    [$owner] = appointmentOwnerWithAnimal();
    $someoneElse = Animal::factory()->create();

    $this->actingAs($owner)
        ->post(route('appointments.store'), [
            'animal_id' => $someoneElse->id,
            'reason' => 'Ma chatte ne mange plus depuis hier et reste prostrée.',
        ])
        ->assertSessionHasErrors('animal_id');

    expect(Appointment::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('US-10 : un motif trop court est refusé, car il alimente l\'analyse IA', function () {
    Queue::fake();

    [$owner, $animal] = appointmentOwnerWithAnimal();

    $this->actingAs($owner)
        ->post(route('appointments.store'), [
            'animal_id' => $animal->id,
            'reason' => 'malade',
        ])
        ->assertSessionHasErrors('reason');

    expect(Appointment::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('US-11 : le suivi renvoie 202 tant que l\'analyse tourne, puis 200', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();

    $appointment = Appointment::factory()->create(['animal_id' => $animal->id]);
    $assessment = TriageAssessment::factory()->pending()->create(['appointment_id' => $appointment->id]);

    $this->actingAs($owner)
        ->getJson(route('appointments.analysis-status', $appointment))
        ->assertStatus(202)
        ->assertJson([
            'analysis_status' => TriageAssessment::STATUS_PENDING,
            'finished' => false,
            'status' => AppointmentStatus::PendingAnalysis->value,
        ]);

    $assessment->update([
        'status' => TriageAssessment::STATUS_COMPLETED,
        'suggested_priority' => Priority::Routine,
    ]);

    $this->actingAs($owner)
        ->getJson(route('appointments.analysis-status', $appointment))
        ->assertOk()
        ->assertJson(['finished' => true, 'completed' => true]);
});

test('US-11 : le suivi d\'une demande d\'autrui est refusé', function () {
    $intruder = User::factory()->owner()->create();
    $appointment = Appointment::factory()->create();

    $this->actingAs($intruder)
        ->getJson(route('appointments.analysis-status', $appointment))
        ->assertForbidden();
});

test('US-12 : la fiche affiche le créneau proposé', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();

    $appointment = Appointment::factory()->slotProposed(Priority::Priority)->create([
        'animal_id' => $animal->id,
    ]);

    $this->actingAs($owner)
        ->get(route('appointments.show', $appointment))
        ->assertOk()
        ->assertSee('Créneau proposé')
        ->assertSee('Prioritaire');
});

test('US-13 : le propriétaire confirme le créneau proposé', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();

    $appointment = Appointment::factory()->slotProposed()->create(['animal_id' => $animal->id]);

    $this->actingAs($owner)
        ->patch(route('appointments.confirm', $appointment))
        ->assertRedirect(route('appointments.show', $appointment));

    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::Confirmed)
        ->and($appointment->confirmed_at)->not->toBeNull();
});

test('US-13 : seul le propriétaire de l\'animal peut confirmer', function () {
    $intruder = User::factory()->owner()->create();
    $appointment = Appointment::factory()->slotProposed()->create();

    $this->actingAs($intruder)
        ->patch(route('appointments.confirm', $appointment))
        ->assertForbidden();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::SlotProposed);
});

test('US-14 : l\'annulation libère le créneau', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();

    $appointment = Appointment::factory()->confirmed()->create(['animal_id' => $animal->id]);

    expect(Appointment::scheduled()->count())->toBe(1);

    $this->actingAs($owner)
        ->patch(route('appointments.cancel', $appointment), [
            'cancellation_reason' => 'Mon chien va mieux.',
        ])
        ->assertRedirect(route('appointments.show', $appointment));

    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::Cancelled)
        ->and($appointment->cancelled_at)->not->toBeNull()
        ->and($appointment->cancellation_reason)->toBe('Mon chien va mieux.')
        // Le créneau n'est plus compté comme occupé : SlotAllocator peut le réattribuer.
        ->and(Appointment::scheduled()->count())->toBe(0);
});

test('§7 : un rendez-vous terminé est immuable', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();
    $vet = User::factory()->veterinarian()->create();

    $appointment = Appointment::factory()->completed()->create([
        'animal_id' => $animal->id,
        'veterinarian_id' => $vet->id,
    ]);

    $this->actingAs($owner)
        ->patch(route('appointments.confirm', $appointment))
        ->assertForbidden();

    $this->actingAs($owner)
        ->patch(route('appointments.cancel', $appointment))
        ->assertForbidden();

    $this->actingAs($vet)
        ->patch(route('appointments.priority', $appointment), ['priority' => Priority::Emergency->value])
        ->assertForbidden();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Completed);
});

test('US-17 : le vétérinaire modifie la priorité sans toucher à l\'analyse IA', function () {
    // §7 : l'IA n'est pas décisionnaire, mais sa proposition reste auditable.
    $vet = User::factory()->veterinarian()->create();

    $appointment = Appointment::factory()->slotProposed(Priority::Routine)->create([
        'veterinarian_id' => $vet->id,
    ]);

    $assessment = TriageAssessment::factory()->create([
        'appointment_id' => $appointment->id,
        'suggested_priority' => Priority::Routine,
        'justification' => 'Contrôle sans signe inquiétant.',
    ]);

    $this->actingAs($vet)
        ->patch(route('appointments.priority', $appointment), [
            'priority' => Priority::Emergency->value,
        ])
        ->assertRedirect(route('appointments.triage', $appointment));

    $appointment->refresh();
    $assessment->refresh();

    expect($appointment->priority)->toBe(Priority::Emergency)
        ->and($appointment->priority_overridden_by)->toBe($vet->id)
        ->and($appointment->priority_overridden_at)->not->toBeNull()
        ->and($appointment->isPriorityOverridden())->toBeTrue()
        // L'analyse d'origine n'a pas bougé d'un pouce.
        ->and($assessment->suggested_priority)->toBe(Priority::Routine)
        ->and($assessment->justification)->toBe('Contrôle sans signe inquiétant.');
});

test('US-17 : un propriétaire ne peut pas modifier la priorité', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();

    $appointment = Appointment::factory()->slotProposed(Priority::Routine)->create([
        'animal_id' => $animal->id,
    ]);

    $this->actingAs($owner)
        ->patch(route('appointments.priority', $appointment), [
            'priority' => Priority::Emergency->value,
        ])
        ->assertForbidden();

    expect($appointment->fresh()->priority)->toBe(Priority::Routine);
});

test('US-12 : le propriétaire ne voit que ses propres rendez-vous', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();

    Appointment::factory()->slotProposed()->create(['animal_id' => $animal->id]);
    $other = Appointment::factory()->slotProposed()->create();

    $this->actingAs($owner)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertSee($animal->name)
        ->assertDontSee($other->animal->name);

    $this->actingAs($owner)
        ->get(route('appointments.show', $other))
        ->assertForbidden();
});

test('US-10 : le formulaire de demande liste les animaux du propriétaire', function () {
    [$owner, $animal] = appointmentOwnerWithAnimal();

    $this->actingAs($owner)
        ->get(route('appointments.create'))
        ->assertOk()
        ->assertSee($animal->name);
});
