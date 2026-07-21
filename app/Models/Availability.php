<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_user', 'day_of_week', 'start_time', 'end_time', 'consultation_duration'])]
class Availability extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
