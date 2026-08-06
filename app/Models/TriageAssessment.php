<?php

namespace App\Models;

use App\Enums\Priority;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Analyse IA d'une demande de rendez-vous (Epic 4).
 *
 * Journal d'audit : une fois complétée, cette ligne n'est plus modifiée. Le
 * vétérinaire qui change la priorité agit sur Appointment::priority — la
 * proposition de l'IA reste consultable telle quelle (§7, IA non décisionnaire).
 */
class TriageAssessment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'appointment_id',
        'status',
        'error_message',
        'symptoms',
        'red_flags',
        'symptom_duration',
        'general_condition',
        'severity_score',
        'suggested_priority',
        'justification',
        'ai_model',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'symptoms' => 'array',
            'red_flags' => 'array',
            'suggested_priority' => Priority::class,
            'severity_score' => 'integer',
            'analyzed_at' => 'datetime',
        ];
    }

    // --- Relations ---------------------------------------------------------

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    // --- Helpers -----------------------------------------------------------

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function hasFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /** L'IA a-t-elle relevé des drapeaux rouges (§5) ? */
    public function hasRedFlags(): bool
    {
        return ! empty($this->red_flags);
    }

    // --- Scopes ------------------------------------------------------------

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED);
    }
}
