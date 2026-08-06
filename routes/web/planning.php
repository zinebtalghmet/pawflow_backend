<?php

/*
|--------------------------------------------------------------------------
| Disponibilités & planning — Epic 5 (US-18, US-19) + Epic 6 (US-20 → US-22)
|--------------------------------------------------------------------------
| Périmètre : AGENT C. Ne modifiez pas les autres fichiers de routes/web/.
*/

use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\PlanningController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    // US-18 / US-19 : le vétérinaire définit et modifie ses horaires.
    Route::resource('availabilities', AvailabilityController::class)->except(['show']);

    // US-20 : planning du jour / de la semaine.
    Route::get('planning', [PlanningController::class, 'index'])->name('planning.index');

    // US-21 : vue dédiée aux urgences.
    Route::get('planning/emergencies', [PlanningController::class, 'emergencies'])
        ->name('planning.emergencies');

    // US-22 : déplacer un rendez-vous.
    Route::patch('planning/{appointment}/reschedule', [PlanningController::class, 'reschedule'])
        ->name('planning.reschedule');

    // US-22 : annuler un rendez-vous depuis le planning (« ou l'annuler »).
    // Route distincte de appointments.cancel, qui couvre l'annulation par le
    // propriétaire (US-14) et appartient au périmètre de l'Epic 3.
    Route::patch('planning/{appointment}/cancel', [PlanningController::class, 'cancel'])
        ->name('planning.cancel');
});
