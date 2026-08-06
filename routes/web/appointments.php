<?php

/*
|--------------------------------------------------------------------------
| Rendez-vous & analyse IA — Epic 3 (US-10 → US-14) + Epic 4 (US-15 → US-17)
|--------------------------------------------------------------------------
| Périmètre : AGENT B. Ne modifiez pas les autres fichiers de routes/web/.
*/

use App\Http\Controllers\AppointmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    // Côté propriétaire.
    Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');

    // US-11 : suivi de l'analyse (polling depuis la vue « en cours d'analyse »).
    Route::get('appointments/{appointment}/analysis-status', [AppointmentController::class, 'analysisStatus'])
        ->name('appointments.analysis-status');

    // US-13 / US-14 : accepter le créneau proposé, ou annuler.
    Route::patch('appointments/{appointment}/confirm', [AppointmentController::class, 'confirm'])
        ->name('appointments.confirm');
    Route::patch('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->name('appointments.cancel');

    // US-16 / US-17 : consulter l'analyse IA et corriger la priorité proposée.
    Route::get('appointments/{appointment}/triage', [AppointmentController::class, 'triage'])
        ->name('appointments.triage');
    Route::patch('appointments/{appointment}/priority', [AppointmentController::class, 'updatePriority'])
        ->name('appointments.priority');
});
