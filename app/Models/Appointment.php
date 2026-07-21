<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['id_animal', 'id_veterinarian', 'request_date', 'appointment_date', 'appointment_time', 'duration', 'reason', 'status'])]
class Appointment extends Model
{
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'id_animal');
    }

    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_veterinarian');
    }

    public function triageAssessment(): HasOne
    {
        return $this->hasOne(TriageAssessment::class, 'appointment_id');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class, 'id_appointment');
    }
}
