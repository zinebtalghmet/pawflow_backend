<?php

use App\Ai\Agents\TriageAgent;
use App\Enums\AppointmentStatus;
use App\Enums\DayOfWeek;
use App\Enums\Priority;
use App\Jobs\AnalyzeAppointmentJob;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\TriageAssessment;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Epic 4 — Analyse IA (US-15 → US-17) et attribution de créneau (US-12)
|--------------------------------------------------------------------------
| Aucun appel réseau : l'agent est simulé via TriageAgent::fake().
| Le temps est gelé au lundi 7 septembre 2026 à 08:00 pour que les jours de la
| semaine des disponibilités soient déterministes.
*/

beforeEach(function () {
    $this->travelTo('2026-09-07 08:00:00'); // Un lundi.
});

/** Sortie structurée type de l'agent (§6). */
function triageResponse(array $overrides = []): array
{
    return array_merge([
        'symptoms' => ['boiterie'],
        'symptom_duration' => '2 jours',
        'general_condition' => 'stable, mange normalement',
        'severity_score' => 25,
        'suggested_priority' => Priority::Routine->value,
        'justification' => 'Boiterie modérée sans signe de gravité.',
        'red_flags' => [],
    ], $overrides);
}

/** Une demande fraîchement déposée, avec son analyse en attente. */
function triagePendingRequest(array $attributes = []): Appointment
{
    $appointment = Appointment::factory()->create($attributes);

    TriageAssessment::factory()->pending()->create(['appointment_id' => $appointment->id]);

    return $appointment;
}

/** Un vétérinaire consultant tous les jours de 09:00 à 17:00. */
function triageVeterinarianOpenEveryDay(int $duration = 30): User
{
    $vet = User::factory()->veterinarian()->create();

    foreach (DayOfWeek::cases() as $day) {
        Availability::factory()->on($day)->create([
            'veterinarian_id' => $vet->id,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'consultation_duration' => $duration,
        ]);
    }

    return $vet;
}

test('US-15 : le job envoie le motif à l\'IA et enregistre l\'analyse', function () {
    TriageAgent::fake([triageResponse()]);

    $vet = triageVeterinarianOpenEveryDay();
    $animal = Animal::factory()->dog()->create(['name' => 'Rex', 'breed' => 'berger']);
    $appointment = triagePendingRequest([
        'animal_id' => $animal->id,
        'reason' => 'Rex boite de la patte arrière depuis deux jours.',
    ]);

    AnalyzeAppointmentJob::dispatchSync($appointment);

    $assessment = $appointment->triageAssessment()->first();

    expect($assessment->status)->toBe(TriageAssessment::STATUS_COMPLETED)
        ->and($assessment->symptoms)->toBe(['boiterie'])
        ->and($assessment->red_flags)->toBe([])
        ->and($assessment->symptom_duration)->toBe('2 jours')
        ->and($assessment->severity_score)->toBe(25)
        ->and($assessment->suggested_priority)->toBe(Priority::Routine)
        ->and($assessment->justification)->toBe('Boiterie modérée sans signe de gravité.')
        ->and($assessment->ai_model)->not->toBeNull()
        ->and($assessment->analyzed_at)->not->toBeNull();

    // Le motif et l'espèce partent bien dans le prompt.
    TriageAgent::assertPrompted(fn ($prompt) => str_contains($prompt->prompt, 'Rex boite de la patte arrière')
        && str_contains($prompt->prompt, 'chien'));

    // La proposition devient la priorité de travail du rendez-vous (§7).
    expect($appointment->fresh()->priority)->toBe(Priority::Routine)
        ->and($appointment->fresh()->veterinarian_id)->toBe($vet->id);
});

test('US-12 : une routine reçoit le prochain créneau libre', function () {
    TriageAgent::fake([triageResponse()]);

    triageVeterinarianOpenEveryDay();
    $appointment = triagePendingRequest();

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::SlotProposed)
        ->and($appointment->scheduled_date->toDateString())->toBe('2026-09-07')
        ->and(substr($appointment->scheduled_time, 0, 5))->toBe('09:00')
        ->and($appointment->duration)->toBe(30);
});

test('US-12 : une urgence est programmée le jour même', function () {
    // §5 : urgence = créneau disponible le jour J.
    TriageAgent::fake([triageResponse([
        'suggested_priority' => Priority::Emergency->value,
        'severity_score' => 95,
        'red_flags' => ['vomissements de sang'],
    ])]);

    triageVeterinarianOpenEveryDay();

    // Même si le propriétaire souhaitait une date lointaine.
    $appointment = triagePendingRequest(['preferred_date' => '2026-09-20']);

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->priority)->toBe(Priority::Emergency)
        ->and($appointment->status)->toBe(AppointmentStatus::SlotProposed)
        ->and($appointment->scheduled_date->toDateString())->toBe(now()->toDateString());
});

test('US-12 : un cas prioritaire est programmé sous 48h', function () {
    TriageAgent::fake([triageResponse(['suggested_priority' => Priority::Priority->value])]);

    $vet = User::factory()->veterinarian()->create();

    // Le cabinet ne consulte que le mardi (dans 25h) et le samedi (dans 5 jours).
    Availability::factory()->on(DayOfWeek::Tuesday)->create(['veterinarian_id' => $vet->id]);
    Availability::factory()->on(DayOfWeek::Saturday)->create(['veterinarian_id' => $vet->id]);

    $appointment = triagePendingRequest();

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->priority)->toBe(Priority::Priority)
        ->and($appointment->scheduled_date->toDateString())->toBe('2026-09-08')
        ->and(now()->diffInHours($appointment->scheduled_date->setTimeFromTimeString($appointment->scheduled_time)))
        ->toBeLessThanOrEqual(48);
});

test('US-12 : un cas prioritaire hors délai n\'est jamais abandonné', function () {
    // Planning saturé ou cabinet fermé : on ne perd pas la demande, on prend le
    // premier créneau au-delà des 48h. Le vétérinaire pourra le déplacer (US-22).
    TriageAgent::fake([triageResponse(['suggested_priority' => Priority::Priority->value])]);

    $vet = User::factory()->veterinarian()->create();
    Availability::factory()->on(DayOfWeek::Saturday)->create(['veterinarian_id' => $vet->id]);

    $appointment = triagePendingRequest();

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::SlotProposed)
        ->and($appointment->scheduled_date->toDateString())->toBe('2026-09-12');
});

test('US-12 : la date souhaitée est honorée quand la priorité le permet', function () {
    TriageAgent::fake([triageResponse()]);

    triageVeterinarianOpenEveryDay();
    $appointment = triagePendingRequest(['preferred_date' => '2026-09-11']);

    AnalyzeAppointmentJob::dispatchSync($appointment);

    expect($appointment->fresh()->scheduled_date->toDateString())->toBe('2026-09-11');
});

test('US-12 : un créneau déjà pris n\'est pas attribué deux fois', function () {
    TriageAgent::fake([triageResponse()]);

    $vet = triageVeterinarianOpenEveryDay();

    // 09:00 et 09:30 sont déjà occupés ce lundi.
    foreach (['09:00', '09:30'] as $time) {
        Appointment::factory()->confirmed()->create([
            'veterinarian_id' => $vet->id,
            'scheduled_date' => '2026-09-07',
            'scheduled_time' => $time,
            'duration' => 30,
        ]);
    }

    $appointment = triagePendingRequest();

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->scheduled_date->toDateString())->toBe('2026-09-07')
        ->and(substr($appointment->scheduled_time, 0, 5))->toBe('10:00');
});

test('US-12 : une urgence passe en surbooking quand la journée est pleine', function () {
    // Choix assumé : mieux vaut un dépassement d'horaire que de repousser une
    // urgence au lendemain (§5).
    TriageAgent::fake([triageResponse(['suggested_priority' => Priority::Emergency->value])]);

    $vet = User::factory()->veterinarian()->create();

    Availability::factory()->on(DayOfWeek::Monday)->create([
        'veterinarian_id' => $vet->id,
        'start_time' => '09:00',
        'end_time' => '10:00',
        'consultation_duration' => 30,
    ]);

    foreach (['09:00', '09:30'] as $time) {
        Appointment::factory()->confirmed()->create([
            'veterinarian_id' => $vet->id,
            'scheduled_date' => '2026-09-07',
            'scheduled_time' => $time,
            'duration' => 30,
        ]);
    }

    $appointment = triagePendingRequest();

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::SlotProposed)
        ->and($appointment->scheduled_date->toDateString())->toBe('2026-09-07')
        ->and($appointment->veterinarian_id)->toBe($vet->id);
});

test('US-12 : une urgence un jour de fermeture reste programmée le jour même', function () {
    TriageAgent::fake([triageResponse(['suggested_priority' => Priority::Emergency->value])]);

    $vet = User::factory()->veterinarian()->create();
    Availability::factory()->on(DayOfWeek::Friday)->create(['veterinarian_id' => $vet->id]);

    $appointment = triagePendingRequest();

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->scheduled_date->toDateString())->toBe('2026-09-07')
        ->and($appointment->veterinarian_id)->toBe($vet->id);
});

test('US-15 : sans disponibilité, l\'analyse est conservée et la demande reste à attribuer', function () {
    TriageAgent::fake([triageResponse()]);

    $appointment = triagePendingRequest();

    AnalyzeAppointmentJob::dispatchSync($appointment);
    $appointment->refresh();

    expect($appointment->triageAssessment->status)->toBe(TriageAssessment::STATUS_COMPLETED)
        ->and($appointment->priority)->toBe(Priority::Routine)
        ->and($appointment->status)->toBe(AppointmentStatus::PendingAnalysis)
        ->and($appointment->scheduled_date)->toBeNull();
});

test('US-15 : un échec de l\'IA ne perd jamais le rendez-vous', function () {
    TriageAgent::fake([fn () => throw new RuntimeException("Le service d'analyse est indisponible.")]);

    triageVeterinarianOpenEveryDay();
    $appointment = triagePendingRequest();

    expect(fn () => AnalyzeAppointmentJob::dispatchSync($appointment))->toThrow(RuntimeException::class);

    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::PendingAnalysis)
        ->and($appointment->priority)->toBeNull()
        ->and($appointment->scheduled_date)->toBeNull()
        ->and($appointment->triageAssessment->status)->toBe(TriageAssessment::STATUS_FAILED)
        ->and($appointment->triageAssessment->error_message)->toContain("service d'analyse est indisponible");
});

test('US-15 : le job prévoit des tentatives et un filet de sécurité', function () {
    $appointment = triagePendingRequest();

    $job = new AnalyzeAppointmentJob($appointment);

    expect($job->tries)->toBe(3);

    // failed() est appelé par la file quand toutes les tentatives sont épuisées
    // (ou en cas de timeout) : l'analyse ne doit pas rester bloquée.
    $job->failed(new RuntimeException('Délai dépassé.'));

    expect($appointment->triageAssessment()->first()->status)->toBe(TriageAssessment::STATUS_FAILED)
        ->and($appointment->fresh()->status)->toBe(AppointmentStatus::PendingAnalysis);
});

test('US-15 : le job ne rejoue pas une analyse déjà aboutie', function () {
    // Une reprise de file ne doit pas écraser un créneau déjà confirmé.
    TriageAgent::fake([triageResponse()]);

    $appointment = Appointment::factory()->confirmed(Priority::Routine)->create();
    $assessment = TriageAssessment::factory()->create(['appointment_id' => $appointment->id]);

    $before = $appointment->scheduled_date->toDateString();

    AnalyzeAppointmentJob::dispatchSync($appointment);

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Confirmed)
        ->and($appointment->fresh()->scheduled_date->toDateString())->toBe($before);

    TriageAgent::assertNeverPrompted();
});

test('US-16 : le vétérinaire consulte symptômes, justification et niveau proposé', function () {
    $vet = User::factory()->veterinarian()->create();

    $appointment = Appointment::factory()->slotProposed(Priority::Emergency)->create([
        'veterinarian_id' => $vet->id,
    ]);

    TriageAssessment::factory()->emergency()->create([
        'appointment_id' => $appointment->id,
        'symptom_duration' => 'depuis ce matin',
    ]);

    $this->actingAs($vet)
        ->get(route('appointments.triage', $appointment))
        ->assertOk()
        ->assertSee('vomissements sanglants')
        ->assertSee('présence de sang')
        ->assertSee('depuis ce matin')
        ->assertSee('Signes digestifs hémorragiques nécessitant une prise en charge immédiate.')
        ->assertSee('Urgence');
});
