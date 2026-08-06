<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne du carnet de vaccination (US-26) et source des rappels (US-27, US-30).
 */
class Vaccination extends Model
{
    use HasFactory;

    protected $fillable = [
        'animal_id',
        'veterinarian_id',
        'vaccine_name',
        'vaccination_date',
        'reminder_date',
        'reminder_sent_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'vaccination_date' => 'date',
            'reminder_date' => 'date',
            'reminder_sent_at' => 'datetime',
        ];
    }

    // --- Relations ---------------------------------------------------------

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinarian_id');
    }

    // --- Helpers -----------------------------------------------------------

    public function reminderAlreadySent(): bool
    {
        return $this->reminder_sent_at !== null;
    }

    // --- Scopes ------------------------------------------------------------

    /**
     * Vaccins dont le rappel est échu et pas encore notifié (US-27).
     * Le filtre sur reminder_sent_at évite de renotifier à chaque exécution
     * quotidienne du job.
     */
    public function scopeDueForReminder(Builder $query, ?int $daysAhead = 0): Builder
    {
        return $query
            ->whereNotNull('reminder_date')
            ->whereNull('reminder_sent_at')
            ->whereDate('reminder_date', '<=', now()->addDays($daysAhead)->toDateString());
    }
}
