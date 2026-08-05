<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotImplemented;
use App\Models\Availability;
use Illuminate\View\View;

/**
 * Epic 5 — Gestion des disponibilités (US-18, US-19).
 *
 * PÉRIMÈTRE AGENT C. Squelette posé en Phase 0 : remplacez chaque action.
 */
class AvailabilityController extends Controller
{
    use NotImplemented;

    public function index(): View
    {
        return $this->todo('Mes disponibilités', 'US-18');
    }

    /** US-18 : définir ses horaires de consultation. */
    public function create(): View
    {
        return $this->todo('Ajouter une disponibilité', 'US-18');
    }

    public function store(): View
    {
        return $this->todo('Ajouter une disponibilité', 'US-18');
    }

    /** US-19 : modifier ses créneaux. */
    public function edit(Availability $availability): View
    {
        return $this->todo('Modifier la disponibilité', 'US-19');
    }

    public function update(Availability $availability): View
    {
        return $this->todo('Modifier la disponibilité', 'US-19');
    }

    public function destroy(Availability $availability): View
    {
        return $this->todo('Supprimer la disponibilité', 'US-19');
    }
}
