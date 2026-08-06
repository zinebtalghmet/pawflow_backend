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
use App\Notifications\AppointmentStatusChanged;
use App\Notifications\EmergencyDetected;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| Intégration entre modules
|--------------------------------------------------------------------------
| Ces tests couvrent les points de jonction écrits après coup : le câblage des
| notifications (Epic 9) sur l'analyse IA (Epic 4) et sur le planning (Epic 6).
| Chaque module a ses propres tests ; ici on vérifie qu'ils se parlent.
*/

/** Prépare un cabinet ouvert toute la semaine avec un vétérinaire disponible. */
function cabinetOuvert(): User
{
    $vet = User::factory()->veterinarian()->create();

    foreach (DayOfWeek::cases() as $day) {
        Availability::factory()->on($day)->create([
            'veterinarian_id' => $vet->id,
            'start_time' => '08:00',
            'end_time' => '18:00',
            'consultation_duration' => 30,
        ]);
    }

    return $vet;
}

function demandeEnAttente(): Appointment
{
    $appointment = Appointment::factory()->create([
        'animal_id' => Animal::factory()->create()->id,
    ]);

    TriageAssessment::factory()->pending()->create(['appointment_id' => $appointment->id]);

    return $appointment;
}

test('une urgence détectée par l\'IA notifie les vétérinaires', function () {
    // US-29 : le cabinet doit être prévenu sans attendre.
    Notification::fake();
    cabinetOuvert();

    TriageAgent::fake([
        [
            'symptoms' => ['vomissements de sang'],
            'red_flags' => ['présence de sang'],
            'symptom_duration' => 'quelques heures',
            'general_condition' => 'abattu',
            'severity_score' => 92,
            'suggested_priority' => Priority::Emergency->value,
            'justification' => 'Signes hémorragiques.',
        ],
    ]);

    $appointment = demandeEnAttente();

    AnalyzeAppointmentJob::dispatchSync($appointment);

    Notification::assertSentTo(User::veterinarians()->get(), EmergencyDetected::class);
});

test('une demande de routine ne déclenche aucune alerte urgence', function () {
    Notification::fake();
    cabinetOuvert();

    TriageAgent::fake([
        [
            'symptoms' => [],
            'red_flags' => [],
            'symptom_duration' => 'non précisée',
            'general_condition' => 'très bien',
            'severity_score' => 5,
            'suggested_priority' => Priority::Routine->value,
            'justification' => 'Vaccination de routine.',
        ],
    ]);

    AnalyzeAppointmentJob::dispatchSync(demandeEnAttente());

    Notification::assertNothingSentTo(User::veterinarians()->get());
});

test('le propriétaire est prévenu quand un créneau lui est proposé', function () {
    // US-28 : jonction entre l'attribution de créneau et l'Epic 9.
    Notification::fake();
    cabinetOuvert();

    TriageAgent::fake([
        [
            'symptoms' => ['boiterie'],
            'red_flags' => [],
            'symptom_duration' => '2 jours',
            'general_condition' => 'stable',
            'severity_score' => 60,
            'suggested_priority' => Priority::Priority->value,
            'justification' => 'Douleur persistante.',
        ],
    ]);

    $appointment = demandeEnAttente();

    AnalyzeAppointmentJob::dispatchSync($appointment);

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::SlotProposed);

    Notification::assertSentTo(
        $appointment->fresh()->animal->user,
        AppointmentStatusChanged::class,
    );
});

test('déplacer un rendez-vous prévient le propriétaire', function () {
    // US-22 déclenche US-28 : le statut ne change pas, la notification si.
    Notification::fake();

    $vet = cabinetOuvert();
    $appointment = Appointment::factory()->confirmed()->create([
        'veterinarian_id' => $vet->id,
        'scheduled_date' => now()->addDay()->toDateString(),
        'scheduled_time' => '10:00',
    ]);

    $this->actingAs($vet)
        ->patch(route('planning.reschedule', $appointment), [
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'scheduled_time' => '11:00',
        ])
        ->assertRedirect();

    Notification::assertSentTo(
        $appointment->fresh()->animal->user,
        AppointmentStatusChanged::class,
    );
});

test('annuler un rendez-vous depuis le planning prévient le propriétaire', function () {
    Notification::fake();

    $vet = cabinetOuvert();
    $appointment = Appointment::factory()->confirmed()->create([
        'veterinarian_id' => $vet->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    $this->actingAs($vet)
        ->patch(route('planning.cancel', $appointment), [
            'cancellation_reason' => 'Cabinet fermé exceptionnellement.',
        ])
        ->assertRedirect();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);

    Notification::assertSentTo(
        $appointment->fresh()->animal->user,
        AppointmentStatusChanged::class,
    );
});

test('un échec de l\'IA ne perd pas la demande et ne notifie personne', function () {
    Notification::fake();
    cabinetOuvert();

    TriageAgent::fake([
        fn () => throw new RuntimeException('Fournisseur indisponible'),
    ]);

    $appointment = demandeEnAttente();

    try {
        AnalyzeAppointmentJob::dispatchSync($appointment);
    } catch (Throwable) {
        // Le job relance l'exception pour laisser la file rejouer.
    }

    $appointment->refresh();

    expect($appointment->status)->toBe(AppointmentStatus::PendingAnalysis)
        ->and($appointment->triageAssessment->status)->toBe(TriageAssessment::STATUS_FAILED);

    Notification::assertNothingSent();
});

test('la configuration IA est lue depuis config, pas depuis env', function () {
    // Une fois `config:cache` exécuté (ce que fait l'image Docker), env()
    // renvoie null hors des fichiers de configuration.
    expect(config('pawflow.ai.provider'))->not->toBeEmpty()
        ->and(config('pawflow.ai.model'))->not->toBeEmpty();
});
