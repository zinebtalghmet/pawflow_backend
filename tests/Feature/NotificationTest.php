<?php

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\User;
use App\Models\Vaccination;
use App\Notifications\AppointmentStatusChanged;
use App\Notifications\EmergencyDetected;
use App\Notifications\VaccinationReminderNotification;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| Epic 9 — Notifications (US-28 rendez-vous, US-29 urgence, US-30 rappel)
| + US-27 — détection des rappels de vaccination arrivés à échéance
|--------------------------------------------------------------------------
| Les notifications sont écrites en base (canal database) : le centre de
| notifications et le badge de la navigation lisent la même source.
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

    $this->animal = Animal::factory()->create([
        'user_id' => $this->owner->id,
        'name' => 'Rex',
        'species' => 'chien',
    ]);
});

// --- Centre de notifications ---------------------------------------------

test('un visiteur non connecté est renvoyé vers la connexion', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});

test('la liste affiche un état vide quand rien n\'est arrivé', function () {
    $this->actingAs($this->owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Aucune notification pour le moment');
});

test('chacun ne voit que ses propres notifications', function () {
    $appointment = Appointment::factory()->confirmed()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $intruder = User::factory()->owner()->create();
    $otherAnimal = Animal::factory()->create(['user_id' => $intruder->id, 'name' => 'Garfield']);
    $otherAppointment = Appointment::factory()->confirmed()->create(['animal_id' => $otherAnimal->id]);

    $this->owner->notify(new AppointmentStatusChanged($appointment));
    $intruder->notify(new AppointmentStatusChanged($otherAppointment));

    $this->actingAs($this->owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Rendez-vous confirmé')
        ->assertSee('Rex')
        ->assertDontSee('Garfield');
});

test('la liste se pagine au-delà de quinze notifications', function () {
    $appointment = Appointment::factory()->confirmed()->create(['animal_id' => $this->animal->id]);

    foreach (range(1, 18) as $ignored) {
        $this->owner->notify(new AppointmentStatusChanged($appointment));
    }

    $this->actingAs($this->owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('18 non lues')
        ->assertSee(route('notifications.index').'?page=2');
});

test('une notification se marque comme lue', function () {
    $appointment = Appointment::factory()->confirmed()->create(['animal_id' => $this->animal->id]);
    $this->owner->notify(new AppointmentStatusChanged($appointment));

    $notification = $this->owner->notifications()->sole();

    expect($notification->read_at)->toBeNull();

    $this->actingAs($this->owner)
        ->from(route('notifications.index'))
        ->patch(route('notifications.read', $notification->id))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull()
        ->and($this->owner->fresh()->unreadNotifications()->count())->toBe(0);
});

test('on ne peut pas marquer comme lue la notification d\'un autre utilisateur', function () {
    $appointment = Appointment::factory()->confirmed()->create(['animal_id' => $this->animal->id]);
    $this->owner->notify(new AppointmentStatusChanged($appointment));

    $notification = $this->owner->notifications()->sole();
    $intruder = User::factory()->owner()->create();

    $this->actingAs($intruder)
        ->patch(route('notifications.read', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

// --- US-28 : notification de rendez-vous ---------------------------------

test('US-28 : le changement d\'état du rendez-vous est notifié au propriétaire', function () {
    $appointment = Appointment::factory()->confirmed()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->owner->notify(new AppointmentStatusChanged($appointment));

    $data = $this->owner->notifications()->sole()->data;

    expect($this->owner->notifications()->sole()->type)->toBe(AppointmentStatusChanged::class)
        ->and($data['category'])->toBe('appointment')
        ->and($data['title'])->toBe('Rendez-vous confirmé')
        ->and($data['message'])->toContain('Rex')
        ->and($data['status'])->toBe('confirmed')
        ->and($data['appointment_id'])->toBe($appointment->id)
        ->and($data['url'])->toBe(route('appointments.show', $appointment));
});

test('US-28 : un rendez-vous déplacé et un rendez-vous annulé portent des messages distincts', function () {
    $appointment = Appointment::factory()->confirmed()->create(['animal_id' => $this->animal->id]);

    $this->owner->notify(AppointmentStatusChanged::rescheduled($appointment));

    $appointment->update(['status' => AppointmentStatus::Cancelled]);
    $this->owner->notify(new AppointmentStatusChanged($appointment->fresh()));

    $titles = $this->owner->notifications()->get()->pluck('data.title');

    expect($titles)->toContain('Rendez-vous déplacé')
        ->and($titles)->toContain('Rendez-vous annulé');
});

// --- US-29 : notification d'urgence --------------------------------------

test('US-29 : le vétérinaire est notifié d\'une urgence', function () {
    $appointment = Appointment::factory()->emergency()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
        'reason' => 'Vomissements répétés avec du sang depuis ce matin.',
    ]);

    $this->vet->notify(new EmergencyDetected($appointment));

    $notification = $this->vet->notifications()->sole();

    expect($notification->type)->toBe(EmergencyDetected::class)
        ->and($notification->data['category'])->toBe('emergency')
        ->and($notification->data['title'])->toBe('Urgence détectée')
        ->and($notification->data['priority'])->toBe(Priority::Emergency->value)
        ->and($notification->data['message'])->toContain('Rex')
        ->and($notification->data['appointment_id'])->toBe($appointment->id);

    // L'urgence remonte aussi dans le centre de notifications du vétérinaire.
    $this->actingAs($this->vet)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Urgence détectée')
        ->assertSee('Urgence');
});

// --- US-27 / US-30 : rappels de vaccination ------------------------------

test('US-27 : la commande quotidienne notifie les rappels échus', function () {
    Notification::fake();

    $vaccination = Vaccination::factory()->dueForReminder()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
        'vaccine_name' => 'Rage',
    ]);

    $this->artisan('vaccinations:send-reminders')->assertSuccessful();

    Notification::assertSentTo(
        $this->owner,
        VaccinationReminderNotification::class,
        fn (VaccinationReminderNotification $notification) => $notification->vaccination->is($vaccination)
    );

    // Sans cette date, le rappel repartirait à chaque exécution.
    expect($vaccination->fresh()->reminder_sent_at)->not->toBeNull();
});

test('US-27 : un rappel déjà envoyé n\'est jamais renvoyé', function () {
    Notification::fake();

    Vaccination::factory()->dueForReminder()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->artisan('vaccinations:send-reminders')->assertSuccessful();

    // Passage du lendemain : le vaccin est toujours échu, mais déjà notifié.
    $this->travel(1)->days();
    $this->artisan('vaccinations:send-reminders')->assertSuccessful();

    Notification::assertSentToTimes($this->owner, VaccinationReminderNotification::class, 1);
});

test('US-27 : un rappel marqué comme envoyé est ignoré par la commande', function () {
    Notification::fake();

    Vaccination::factory()->dueForReminder()->reminderSent()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
    ]);

    $this->artisan('vaccinations:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});

test('US-27 : un rappel encore lointain n\'est notifié qu\'avec l\'option --days', function () {
    Notification::fake();

    Vaccination::factory()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
        'vaccination_date' => now()->subMonths(11)->toDateString(),
        'reminder_date' => now()->addDays(10)->toDateString(),
        'reminder_sent_at' => null,
    ]);

    $this->artisan('vaccinations:send-reminders')->assertSuccessful();
    Notification::assertNothingSent();

    $this->artisan('vaccinations:send-reminders', ['--days' => 30])->assertSuccessful();
    Notification::assertSentTo($this->owner, VaccinationReminderNotification::class);
});

test('US-30 : le rappel de vaccin arrive dans le centre de notifications du propriétaire', function () {
    Vaccination::factory()->dueForReminder()->create([
        'animal_id' => $this->animal->id,
        'veterinarian_id' => $this->vet->id,
        'vaccine_name' => 'Leptospirose',
    ]);

    $this->artisan('vaccinations:send-reminders')->assertSuccessful();

    $notification = $this->owner->notifications()->sole();

    expect($notification->type)->toBe(VaccinationReminderNotification::class)
        ->and($notification->data['category'])->toBe('vaccination')
        ->and($notification->data['vaccine_name'])->toBe('Leptospirose')
        ->and($notification->data['url'])->toBe(route('vaccinations.index', $this->animal));

    $this->actingAs($this->owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Rappel de vaccination')
        ->assertSee('Leptospirose');
});

test('US-27 : le rappel de vaccination est planifié quotidiennement', function () {
    // §5 : « Vaccinations : rappels automatiques via Scheduled Job ».
    $this->artisan('schedule:list')
        ->expectsOutputToContain('vaccinations:send-reminders')
        ->assertSuccessful();
});
