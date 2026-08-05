<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'animal_id',
        'veterinarian_id',
        'reason',
        'preferred_date',
        'requested_at',
        'scheduled_date',
        'scheduled_time',
        'duration',
        'status',
        'priority',
        'priority_overridden_by',
        'priority_overridden_at',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'priority' => Priority::class,
            'preferred_date' => 'date',
            'scheduled_date' => 'date',
            'requested_at' => 'datetime',
            'priority_overridden_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    /** Le vétérinaire ayant modifié la priorité proposée par l'IA (US-17). */
    public function priorityOverriddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'priority_overridden_by');
    }

    /** Analyse IA de la demande (US-15, US-16). */
    public function triageAssessment(): HasOne
    {
        return $this->hasOne(TriageAssessment::class);
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    // --- Helpers -----------------------------------------------------------

    /** Le propriétaire de l'animal concerné. */
    public function owner(): ?User
    {
        return $this->animal?->user;
    }

    /** Règle métier §7 : un rendez-vous terminé est immuable. */
    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    /** La priorité a-t-elle été modifiée par un vétérinaire (US-17) ? */
    public function isPriorityOverridden(): bool
    {
        return $this->priority_overridden_at !== null;
    }

    // --- Scopes ------------------------------------------------------------

    public function scopeEmergencies(Builder $query): Builder
    {
        return $query->where('priority', Priority::Emergency);
    }

    public function scopeForVeterinarian(Builder $query, int $veterinarianId): Builder
    {
        return $query->where('veterinarian_id', $veterinarianId);
    }

    public function scopeOnDate(Builder $query, mixed $date): Builder
    {
        return $query->whereDate('scheduled_date', $date);
    }

    public function scopeAwaitingAnalysis(Builder $query): Builder
    {
        return $query->where('status', AppointmentStatus::PendingAnalysis);
    }

    /** Rendez-vous qui occupent réellement une place dans le planning. */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->whereIn('status', [
            AppointmentStatus::SlotProposed,
            AppointmentStatus::Confirmed,
            AppointmentStatus::Completed,
        ]);
    }
}
