<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotImplemented;
use App\Models\Animal;
use Illuminate\View\View;

/**
 * Epic 2 — Gestion des animaux (US-05 → US-09).
 *
 * PÉRIMÈTRE AGENT A. Squelette posé en Phase 0 : remplacez chaque action.
 */
class AnimalController extends Controller
{
    use NotImplemented;

    /** US-06 : consulter mes animaux. */
    public function index(): View
    {
        return $this->todo('Mes animaux', 'US-06');
    }

    /** US-05 : formulaire d'ajout. */
    public function create(): View
    {
        return $this->todo('Ajouter un animal', 'US-05');
    }

    /** US-05 : enregistrer l'animal (rattaché à l'utilisateur authentifié). */
    public function store(): View
    {
        return $this->todo('Ajouter un animal', 'US-05');
    }

    public function show(Animal $animal): View
    {
        return $this->todo("Fiche de {$animal->name}", 'US-06');
    }

    /** US-07 : modifier un animal. */
    public function edit(Animal $animal): View
    {
        return $this->todo("Modifier {$animal->name}", 'US-07');
    }

    public function update(Animal $animal): View
    {
        return $this->todo("Modifier {$animal->name}", 'US-07');
    }

    /** US-08 : supprimer un animal. */
    public function destroy(Animal $animal): View
    {
        return $this->todo("Supprimer {$animal->name}", 'US-08');
    }

    /** US-09 : consulter le dossier médical. */
    public function medicalRecord(Animal $animal): View
    {
        return $this->todo("Dossier médical de {$animal->name}", 'US-09');
    }
}
