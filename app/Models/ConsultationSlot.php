<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultationSlot extends Model
{
    protected $fillable = [
        'lecturer_id',
        'lecturer_name',
        'consultation_date',
        'start_time',
        'end_time',
        'location',
        'quota',
        'remaining_quota',
        'is_active',
    ];

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }
}