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
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Epic 7 — Consultation (US-23 observations, US-24 diagnostic, US-25 traitement).
 *
 * Le compte rendu se saisit depuis un rendez-vous : il en reprend l'animal, et
 * le vétérinaire vient de la session — jamais du formulaire.
 *
 * Règle métier §7 : enregistrer la consultation fait passer le rendez-vous à
 * « terminé », état après lequel il devient immuable. Un rendez-vous déjà
 * terminé ne peut donc plus recevoir de nouveau compte rendu.
 */
class MedicalRecordController extends Controller
{
    /** US-23 : formulaire de compte rendu, ouvert depuis le rendez-vous. */
    public function create(Request $request, Appointment $appointment): View|RedirectResponse
    {
        $this->ensureCanRecordConsultation($request->user(), $appointment);

        $appointment->load(['animal.user', 'veterinarian', 'triageAssessment']);

        // Un rendez-vous ne porte qu'un compte rendu : s'il en existe déjà un,
        // on bascule sur sa correction plutôt que d'en créer un second.
        if ($existing = $appointment->medicalRecord) {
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

        $record = DB::transaction(function () use ($request, $appointment): MedicalRecord {
            $record = MedicalRecord::create($request->validated() + [
                'animal_id' => $appointment->animal_id,
                'appointment_id' => $appointment->getKey(),
                'veterinarian_id' => $request->user()->id,
            ]);

            // §7 : la consultation effectuée clôt le rendez-vous, qui devient
            // immuable — ni déplacement, ni annulation, ni second compte rendu
            // ne sont possibles ensuite.
            $appointment->update(['status' => AppointmentStatus::Completed]);

            return $record;
        });

        // US-28 : le propriétaire suit l'état de son rendez-vous.
        $appointment->refresh()->loadMissing('animal.user');
        $appointment->owner()?->notify(new AppointmentStatusChanged($appointment));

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

        // Corriger le suivi médical ne rouvre pas le rendez-vous : celui-ci
        // reste terminé (§7).
        $medicalRecord->update($request->validated());

        return redirect()
            ->route('animals.medical-record', $medicalRecord->animal_id)
            ->with('status', 'Le compte rendu de consultation a été mis à jour.');
    }

    /**
     * Epic 7 : la rédaction du dossier médical est réservée au vétérinaire, et
     * un rendez-vous terminé ou annulé n'accepte plus de compte rendu.
     */
    private function ensureCanRecordConsultation(?User $user, Appointment $appointment): void
    {
        abort_unless(
            $user !== null && ($user->isVeterinarian() || $user->isAdmin()),
            403,
            'Seul un vétérinaire peut rédiger un compte rendu de consultation.'
        );

        abort_if(
            $appointment->status === AppointmentStatus::Completed,
            403,
            'Ce rendez-vous est déjà terminé : son compte rendu ne peut plus être ressaisi.'
        );

        abort_if(
            $appointment->status === AppointmentStatus::Cancelled,
            403,
            'Ce rendez-vous a été annulé : aucune consultation ne peut y être rattachée.'
        );
    }

    /** Un compte rendu n'est corrigeable que par le vétérinaire qui l'a rédigé. */
    private function ensureCanAmend(?User $user, MedicalRecord $record): void
    {
        abort_unless(
            $user !== null && ($user->isAdmin() || ($user->isVeterinarian() && $record->veterinarian_id === $user->id)),
            403,
            'Seul le vétérinaire auteur du compte rendu peut le modifier.'
        );
    }
}
