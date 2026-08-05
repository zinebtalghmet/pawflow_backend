<?php

namespace App\Models;

use App\Enums\DayOfWeek;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Horaire de consultation récurrent d'un vétérinaire (US-18, US-19).
 */
class Availability extends Model
{
    use HasFactory;

    /** Le pluriel deviné par Eloquent serait « availabilitys ». */
    protected $table = 'availabilities';

    protected $fillable = [
        'veterinarian_id',
        'day_of_week',
        'start_time',
        'end_time',
        'consultation_duration',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => DayOfWeek::class,
            'consultation_duration' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // --- Relations ---------------------------------------------------------

    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinarian_id');
    }

    // --- Helpers -----------------------------------------------------------

    /** Nombre de créneaux théoriques sur la plage horaire. */
    public function slotCount(): int
    {
        $start = strtotime($this->start_time);
        $end = strtotime($this->end_time);

        if ($end <= $start || $this->consultation_duration < 1) {
            return 0;
        }

        return intdiv(($end - $start) / 60, $this->consultation_duration);
    }

    // --- Scopes ------------------------------------------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForVeterinarian(Builder $query, int $veterinarianId): Builder
    {
        return $query->where('veterinarian_id', $veterinarianId);
    }

    public function scopeOnDay(Builder $query, DayOfWeek|string $day): Builder
    {
        return $query->where('day_of_week', $day instanceof DayOfWeek ? $day->value : $day);
    }
}
