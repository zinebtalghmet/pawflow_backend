<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Compte rendu de consultation (US-23 observations, US-24 diagnostic,
 * US-25 traitement). Constitue le dossier médical de l'animal (US-09).
 */
class MedicalRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'animal_id',
        'appointment_id',
        'veterinarian_id',
        'consultation_date',
        'observations',
        'diagnosis',
        'treatment',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'consultation_date' => 'date',
        ];
    }

    // --- Relations ---------------------------------------------------------

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinarian_id');
    }

    // --- Scopes ------------------------------------------------------------

    public function scopeForAnimal(Builder $query, int $animalId): Builder
    {
        return $query->where('animal_id', $animalId);
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('consultation_date');
    }
}
