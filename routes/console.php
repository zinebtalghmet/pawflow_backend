<?php

use App\Console\Commands\SendVaccinationReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Tâches planifiées
|--------------------------------------------------------------------------
*/

// US-27 / US-30 : §5 « Vaccinations : rappels automatiques via Scheduled Job ».
// Une seule exécution par jour suffit : le rappel n'est envoyé qu'une fois
// (reminder_sent_at), le passage du lendemain ne le reprend donc pas.
Schedule::command(SendVaccinationReminders::class)
    ->daily()
    ->withoutOverlapping();
