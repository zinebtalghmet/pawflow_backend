<?php

/*
|--------------------------------------------------------------------------
| Consultations, vaccinations & notifications
| Epic 7 (US-23 → US-25) + Epic 8 (US-26, US-27) + Epic 9 (US-28 → US-30)
|--------------------------------------------------------------------------
| Périmètre : AGENT D. Ne modifiez pas les autres fichiers de routes/web/.
*/

use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\VaccinationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    // US-23 / US-24 / US-25 : compte rendu de consultation.
    Route::get('appointments/{appointment}/consultation', [MedicalRecordController::class, 'create'])
        ->name('medical-records.create');
    Route::post('appointments/{appointment}/consultation', [MedicalRecordController::class, 'store'])
        ->name('medical-records.store');
    Route::get('medical-records/{medicalRecord}/edit', [MedicalRecordController::class, 'edit'])
        ->name('medical-records.edit');
    Route::patch('medical-records/{medicalRecord}', [MedicalRecordController::class, 'update'])
        ->name('medical-records.update');

    // US-26 : carnet de vaccination.
    Route::get('animals/{animal}/vaccinations', [VaccinationController::class, 'index'])
        ->name('vaccinations.index');
    Route::post('animals/{animal}/vaccinations', [VaccinationController::class, 'store'])
        ->name('vaccinations.store');
    Route::delete('vaccinations/{vaccination}', [VaccinationController::class, 'destroy'])
        ->name('vaccinations.destroy');

    // Epic 9 : centre de notifications.
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
});
