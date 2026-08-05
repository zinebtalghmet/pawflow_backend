<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotImplemented;
use App\Models\Animal;
use App\Models\Vaccination;
use Illuminate\View\View;

/**
 * Epic 8 — Vaccination (US-26 ajouter un vaccin, US-27 générer un rappel).
 *
 * PÉRIMÈTRE AGENT D. Squelette posé en Phase 0 : remplacez chaque action.
 * Le rappel automatique est porté par un Scheduled Job, pas par ce contrôleur.
 */
class VaccinationController extends Controller
{
    use NotImplemented;

    public function index(Animal $animal): View
    {
        return $this->todo("Carnet de vaccination de {$animal->name}", 'US-26');
    }

    public function store(Animal $animal): View
    {
        return $this->todo("Ajouter un vaccin pour {$animal->name}", 'US-26');
    }

    public function destroy(Vaccination $vaccination): View
    {
        return $this->todo('Supprimer le vaccin', 'US-26');
    }
}
