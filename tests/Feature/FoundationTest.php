<?php

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\MedicalRecord;
use App\Models\TriageAssessment;
use App\Models\User;
use App\Models\Vaccination;

/*
|--------------------------------------------------------------------------
| Socle commun (Phase 0)
|--------------------------------------------------------------------------
| Ces tests verrouillent les invariants sur lesquels s'appuient tous les
| domaines : forme du schéma, casts, règles §7. Ils doivent rester verts
| pendant le développement des fonctionnalités.
*/

test('une demande de rendez-vous naît sans vétérinaire ni créneau', function () {
    // US-10 : le propriétaire ne fournit que l'animal et le motif ; l'attribution
    // n'a lieu qu'après l'analyse IA (US-12).
    $appointment = Appointment::factory()->create();

    expect($appointment->veterinarian_id)->toBeNull()
        ->and($appointment->scheduled_date)->toBeNull()
        ->and($appointment->scheduled_time)->toBeNull()
        ->and($appointment->priority)->toBeNull()
        ->and($appointment->status)->toBe(AppointmentStatus::PendingAnalysis);
});

test('un rendez-vous terminé est immuable', function () {
    // Règle métier §7.
    $completed = Appointment::factory()->completed()->create();
    $confirmed = Appointment::factory()->confirmed()->create();

    expect($completed->isEditable())->toBeFalse()
        ->and($completed->status->isCancellable())->toBeFalse()
        ->and($confirmed->isEditable())->toBeTrue();
});

test('le vétérinaire peut modifier la priorité sans écraser l\'analyse IA', function () {
    // US-17 + §7 : l'IA n'est pas décisionnaire, mais sa proposition reste tracée.
    $vet = User::factory()->veterinarian()->create();
    $appointment = Appointment::factory()->slotProposed(Priority::Routine)->create();
    $triage = TriageAssessment::factory()->create([
        'appointment_id' => $appointment->id,
        'suggested_priority' => Priority::Routine,
    ]);

    $appointment->update([
        'priority' => Priority::Emergency,
        'priority_overridden_by' => $vet->id,
        'priority_overridden_at' => now(),
    ]);

    expect($appointment->fresh()->priority)->toBe(Priority::Emergency)
        ->and($appointment->fresh()->isPriorityOverridden())->toBeTrue()
        ->and($triage->fresh()->suggested_priority)->toBe(Priority::Routine);
});

test('les délais d\'attribution suivent le cahier des charges', function () {
    // §5 : routine = prochain libre, prioritaire = 48h, urgence = jour J.
    expect(Priority::Routine->maxDelayInHours())->toBeNull()
        ->and(Priority::Priority->maxDelayInHours())->toBe(48)
        ->and(Priority::Emergency->maxDelayInHours())->toBe(24)
        ->and(Priority::Emergency->notifiesVeterinarian())->toBeTrue()
        ->and(Priority::Routine->notifiesVeterinarian())->toBeFalse();
});

test('l\'analyse IA stocke symptômes et drapeaux rouges en tableaux', function () {
    // §6 : la sortie structurée renvoie des listes, pas du texte libre.
    $triage = TriageAssessment::factory()->emergency()->create();

    expect($triage->symptoms)->toBeArray()
        ->and($triage->red_flags)->toBeArray()
        ->and($triage->hasRedFlags())->toBeTrue()
        ->and($triage->suggested_priority)->toBe(Priority::Emergency);
});

test('un rappel de vaccin déjà notifié ne ressort pas', function () {
    // US-27 : sans reminder_sent_at, le job renotifierait chaque jour.
    Vaccination::factory()->dueForReminder()->create();
    Vaccination::factory()->dueForReminder()->reminderSent()->create();

    expect(Vaccination::dueForReminder()->count())->toBe(1);
});

test('un propriétaire n\'accède qu\'à ses propres animaux', function () {
    // §7.
    $owner = User::factory()->owner()->create();
    $intruder = User::factory()->owner()->create();
    $animal = Animal::factory()->create(['user_id' => $owner->id]);

    expect($owner->can('view', $animal))->toBeTrue()
        ->and($owner->can('update', $animal))->toBeTrue()
        ->and($intruder->can('view', $animal))->toBeFalse()
        ->and($intruder->can('update', $animal))->toBeFalse();
});

test('les rôles sont castés en enum', function () {
    $vet = User::factory()->veterinarian()->create();
    $owner = User::factory()->owner()->create();

    expect($vet->role)->toBe(UserRole::Veterinarian)
        ->and($vet->isVeterinarian())->toBeTrue()
        ->and($owner->isVeterinarian())->toBeFalse()
        ->and($owner->isOwner())->toBeTrue();
});

test('le dossier médical se lit par animal', function () {
    // US-09 : l'historique suit l'animal, pas le rendez-vous.
    $animal = Animal::factory()->create();
    MedicalRecord::factory()->count(3)->create(['animal_id' => $animal->id]);

    expect($animal->medicalRecords()->count())->toBe(3);
});

test('une disponibilité calcule ses créneaux', function () {
    $availability = Availability::factory()->create([
        'start_time' => '09:00',
        'end_time' => '12:00',
        'consultation_duration' => 30,
    ]);

    expect($availability->slotCount())->toBe(6);
});

test('les scopes de planning filtrent correctement', function () {
    Appointment::factory()->create();                 // pending_analysis
    Appointment::factory()->emergency()->create();    // urgence confirmée
    Appointment::factory()->completed()->create();

    expect(Appointment::awaitingAnalysis()->count())->toBe(1)
        ->and(Appointment::emergencies()->count())->toBe(1)
        ->and(Appointment::scheduled()->count())->toBe(2);
});
