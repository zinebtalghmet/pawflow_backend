<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Animal extends Model
{
    protected $fillable = [
        'id_user',
        'name',
        'gender',
        'birth_date',
        'weight',
        'notes',
        'species',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class, 'id_animal');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'id_animal');
    }
}
