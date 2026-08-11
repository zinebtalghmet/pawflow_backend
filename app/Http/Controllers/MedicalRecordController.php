<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Http\Requests\StoreMedicalRecordRequest;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Notifications\AppointmentStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Epic 7 — Consultation (US-23 observations, US-24 diagnostic, US-25 traitement).
 *
 * Le compte rendu se saisit depuis un rendez-vous : il en reprend l'animal, et
 * le vétérinaire vient de la session — jamais du formulaire.
 *
 * Règle métier §7 : enregistrer la consultation fait passer le rendez-vous à
 * « terminé ». Un rendez-vous terminé ne bouge plus : ni déplacement, ni
 * annulation, ni deuxième compte rendu.
 */
class MedicalRecordController extends Controller
{
    /** US-23 : formulaire de compte rendu, ouvert depuis le rendez-vous. */
    public function create(Request $request, Appointment $appointment): View|RedirectResponse
    {
        $this->ensureCanRecordConsultation($request->user(), $appointment);

        $appointment->load(['animal.user', 'veterinarian', 'triageAssessment']);

        // Un rendez-vous n'a qu'un seul compte rendu : s'il existe déjà, on
        // envoie vers sa correction au lieu d'en créer un deuxième.
        $existing = $appointment->medicalRecord;

        if ($existing !== null) {
            return redirect()->route('medical-records.edit', $existing);
        }

        return view('medical-records.create', [
            'appointment' => $appointment,
            'animal' => $appointment->animal,
        ]);
    }

    /** US-23 / US-24 / US-25 : enregistrer le compte rendu et clôturer le rendez-vous. */
    public function store(StoreMedicalRecordRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->ensureCanRecordConsultation($request->user(), $appointment);

        // Les champs du formulaire, plus les trois liens que le formulaire n'a
        // pas le droit de choisir lui-même.
        $data = $request->validated();
        $data['animal_id'] = $appointment->animal_id;
        $data['appointment_id'] = $appointment->id;
        $data['veterinarian_id'] = $request->user()->id;

        $record = MedicalRecord::create($data);

        // §7 : la consultation faite clôt le rendez-vous.
        $appointment->update(['status' => AppointmentStatus::Completed]);

        // US-28 : le propriétaire est prévenu du changement d'état.
        $owner = $appointment->owner();

        if ($owner !== null) {
            $owner->notify(new AppointmentStatusChanged($appointment));
        }

        return redirect()
            ->route('animals.medical-record', $record->animal_id)
            ->with('status', 'La consultation a été enregistrée et le rendez-vous est clôturé.');
    }

    /** Corriger un compte rendu (US-24, US-25) : réservé à son auteur. */
    public function edit(Request $request, MedicalRecord $medicalRecord): View
    {
        $this->ensureCanAmend($request->user(), $medicalRecord);

        $medicalRecord->load(['animal.user', 'appointment', 'veterinarian']);

        return view('medical-records.edit', [
            'record' => $medicalRecord,
            'animal' => $medicalRecord->animal,
        ]);
    }

    /** Enregistrer la correction du compte rendu. */
    public function update(StoreMedicalRecordRequest $request, MedicalRecord $medicalRecord): RedirectResponse
    {
        $this->ensureCanAmend($request->user(), $medicalRecord);

        // Corriger le compte rendu ne rouvre pas le rendez-vous : il reste
        // terminé (§7).
        $medicalRecord->update($request->validated());

        return redirect()
            ->route('animals.medical-record', $medicalRecord->animal_id)
            ->with('status', 'Le compte rendu de consultation a été mis à jour.');
    }

    /**
     * Epic 7 : seul un vétérinaire écrit dans le dossier médical, et un
     * rendez-vous terminé ou annulé n'accepte plus de compte rendu.
     */
    private function ensureCanRecordConsultation(?User $user, Appointment $appointment): void
    {
        if ($user === null || (! $user->isVeterinarian() && ! $user->isAdmin())) {
            abort(403, 'Seul un vétérinaire peut rédiger un compte rendu de consultation.');
        }

        if ($appointment->status === AppointmentStatus::Completed) {
            abort(403, 'Ce rendez-vous est déjà terminé : son compte rendu ne peut plus être ressaisi.');
        }

        if ($appointment->status === AppointmentStatus::Cancelled) {
            abort(403, 'Ce rendez-vous a été annulé : aucune consultation ne peut y être rattachée.');
        }
    }

    /** Un compte rendu n'est corrigeable que par le vétérinaire qui l'a écrit. */
    private function ensureCanAmend(?User $user, MedicalRecord $record): void
    {
        if ($user === null) {
            abort(403, 'Seul le vétérinaire auteur du compte rendu peut le modifier.');
        }

        if ($user->isAdmin()) {
            return;
        }

        if (! $user->isVeterinarian() || $record->veterinarian_id !== $user->id) {
            abort(403, 'Seul le vétérinaire auteur du compte rendu peut le modifier.');
        }
    }
}
