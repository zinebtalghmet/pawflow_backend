<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// US-31 / US-32 : tableau de bord adapté au rôle.
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Routes métier, découpées par domaine
|--------------------------------------------------------------------------
| Un fichier par périmètre d'agent : cela évite que plusieurs personnes
| modifient le même fichier de routes en parallèle.
*/
require __DIR__.'/web/animals.php';       // Agent A
require __DIR__.'/web/appointments.php';  // Agent B
require __DIR__.'/web/planning.php';      // Agent C
require __DIR__.'/web/medical.php';       // Agent D

require __DIR__.'/auth.php';
