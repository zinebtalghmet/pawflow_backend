<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotImplemented;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use Illuminate\View\View;

/**
 * Epic 7 — Consultation (US-23 observations, US-24 diagnostic, US-25 traitement).
 *
 * PÉRIMÈTRE AGENT D. Squelette posé en Phase 0 : remplacez chaque action.
 * Enregistrer une consultation fait passer le rendez-vous à « terminé », état
 * après lequel il devient immuable (§7).
 */
class MedicalRecordController extends Controller
{
    use NotImplemented;

    public function create(Appointment $appointment): View
    {
        return $this->todo('Nouvelle consultation', 'US-23');
    }

    public function store(Appointment $appointment): View
    {
        return $this->todo('Nouvelle consultation', 'US-23');
    }

    public function edit(MedicalRecord $medicalRecord): View
    {
        return $this->todo('Modifier la consultation', 'US-24');
    }

    public function update(MedicalRecord $medicalRecord): View
    {
        return $this->todo('Modifier la consultation', 'US-24');
    }
}
