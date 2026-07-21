<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_animal', 'vaccine_name', 'vaccination_date', 'reminder_date'])]
class Vaccination extends Model
{
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'id_animal');
    }
}
