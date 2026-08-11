<?php

use App\Http\Controllers\Api\AnimalController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST (documentée par Scribe)
|--------------------------------------------------------------------------
| L'interface principale de PawFlow est en Blade avec authentification par
| session. Cette API expose les mêmes ressources aux clients tiers, via des
| jetons Sanctum.
|
| Les paramètres d'URL sont nommés d'après le modèle ({animal}, {appointment})
| pour bénéficier de la liaison de modèle implicite : une ressource inexistante
| renvoie 404 sans code supplémentaire.
*/

Route::prefix('v1')->group(function () {

    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('animals')->group(function () {
            Route::get('/', [AnimalController::class, 'index']);
            Route::post('/', [AnimalController::class, 'store']);
            Route::get('/{animal}', [AnimalController::class, 'show']);
            Route::put('/{animal}', [AnimalController::class, 'update']);
            Route::delete('/{animal}', [AnimalController::class, 'destroy']);
        });

        Route::prefix('appointments')->group(function () {
            Route::get('/', [AppointmentController::class, 'index']);
            Route::post('/', [AppointmentController::class, 'store']);
            Route::get('/{appointment}', [AppointmentController::class, 'show']);
            Route::put('/{appointment}', [AppointmentController::class, 'update']);
            Route::delete('/{appointment}', [AppointmentController::class, 'destroy']);
        });

        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::get('/{user}', [UserController::class, 'show']);
            Route::put('/{user}', [UserController::class, 'update']);
            Route::delete('/{user}', [UserController::class, 'destroy']);
        });

    });

});
