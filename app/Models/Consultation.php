<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consultation extends Model
{
    protected $table = 'consultations';

    protected $fillable = [
        'consultation_slot_id',
        'student_name',
        'student_npm',
        'major',
        'topic',
        'description',
        'status',
        'rejection_reason',
    ];

    public function consultationSlot(): BelongsTo
    {
        return $this->belongsTo(ConsultationSlot::class);
    }
}