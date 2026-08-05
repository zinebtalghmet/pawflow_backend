<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotImplemented;
use App\Models\Appointment;
use Illuminate\View\View;

/**
 * Epic 6 — Planning vétérinaire (US-20 → US-22).
 *
 * PÉRIMÈTRE AGENT C. Squelette posé en Phase 0 : remplacez chaque action.
 */
class PlanningController extends Controller
{
    use NotImplemented;

    /** US-20 : rendez-vous du jour et de la semaine. */
    public function index(): View
    {
        return $this->todo('Planning', 'US-20');
    }

    /** US-21 : identifier rapidement les urgences. */
    public function emergencies(): View
    {
        return $this->todo('Urgences', 'US-21');
    }

    /** US-22 : déplacer un rendez-vous (interdit si terminé, §7). */
    public function reschedule(Appointment $appointment): View
    {
        return $this->todo('Déplacer le rendez-vous', 'US-22');
    }
}
