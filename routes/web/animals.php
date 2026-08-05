<?php

/*
|--------------------------------------------------------------------------
| Animaux & profil — Epic 2 (US-05 → US-09) + US-04
|--------------------------------------------------------------------------
| Périmètre : AGENT A. Ne modifiez pas les autres fichiers de routes/web/.
*/

use App\Http\Controllers\AnimalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('animals', AnimalController::class);

    // Dossier médical de l'animal (US-09).
    Route::get('animals/{animal}/medical-record', [AnimalController::class, 'medicalRecord'])
        ->name('animals.medical-record');
});
