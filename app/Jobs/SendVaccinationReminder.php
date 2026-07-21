<?php

namespace App\Jobs;

use App\Models\Vaccination;
use App\Notifications\VaccinationReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendVaccinationReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Vaccination $vaccination
    ) {}

    public function handle(): void
    {
        $animal = $this->vaccination->animal;
        $owner = $animal->user;

        $owner->notify(new VaccinationReminderNotification($this->vaccination, $animal));
    }
}
