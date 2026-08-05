<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotImplemented;
use App\Models\Appointment;
use Illuminate\View\View;

/**
 * Epic 3 — Demande de rendez-vous (US-10 → US-14)
 * Epic 4 — Analyse IA (US-15 → US-17)
 *
 * PÉRIMÈTRE AGENT B. Squelette posé en Phase 0 : remplacez chaque action.
 *
 * Rappels du cahier des charges :
 *  - store() doit répondre 202 Accepted et déclencher l'analyse en file
 *    d'attente : le propriétaire ne choisit ni vétérinaire ni créneau (§5).
 *  - La priorité proposée par l'IA est modifiable par le vétérinaire (US-17),
 *    mais l'analyse d'origine (TriageAssessment) n'est jamais réécrite (§7).
 */
class AppointmentController extends Controller
{
    use NotImplemented;

    public function index(): View
    {
        return $this->todo('Mes rendez-vous', 'US-12');
    }

    /** US-10 : décrire le problème et demander un rendez-vous. */
    public function create(): View
    {
        return $this->todo('Demander un rendez-vous', 'US-10');
    }

    /** US-10 : crée la demande puis dispatche l'analyse IA (réponse 202). */
    public function store(): View
    {
        return $this->todo('Demander un rendez-vous', 'US-10');
    }

    public function show(Appointment $appointment): View
    {
        return $this->todo('Détail du rendez-vous', 'US-12');
    }

    /** US-11 : état d'avancement de l'analyse IA. */
    public function analysisStatus(Appointment $appointment): View
    {
        return $this->todo('Analyse en cours', 'US-11');
    }

    /** US-13 : accepter le créneau proposé. */
    public function confirm(Appointment $appointment): View
    {
        return $this->todo('Confirmer le rendez-vous', 'US-13');
    }

    /** US-14 : annuler et libérer le créneau. */
    public function cancel(Appointment $appointment): View
    {
        return $this->todo('Annuler le rendez-vous', 'US-14');
    }

    /** US-16 : consulter symptômes, justification et niveau proposé. */
    public function triage(Appointment $appointment): View
    {
        return $this->todo('Analyse IA', 'US-16');
    }

    /** US-17 : le vétérinaire garde la décision finale sur la priorité. */
    public function updatePriority(Appointment $appointment): View
    {
        return $this->todo('Modifier la priorité', 'US-17');
    }
}
