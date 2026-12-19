<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consultation extends Model
{
    protected $table = 'consultations';

    // Status internal dipertahankan agar kompatibel dengan modul dosen/mahasiswa.
    // Label yang ditampilkan ke admin menggunakan Bahasa Indonesia.
    public const STATUS_PENDING = 'pending';       // Menunggu
    public const STATUS_APPROVED = 'approved';     // Diproses
    public const STATUS_COMPLETED = 'completed';   // Selesai
    public const STATUS_REJECTED = 'rejected';     // Ditolak

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu',
        self::STATUS_APPROVED => 'Diproses',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    // Peta transisi status yang sah: hanya maju satu langkah.
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_APPROVED],
        self::STATUS_APPROVED => [self::STATUS_COMPLETED],
        self::STATUS_COMPLETED => [],
        self::STATUS_REJECTED => [],
    ];

    protected $fillable = [
        'consultation_slot_id',
        'mahasiswa_id',
        'dosen_id',
        'student_name',
        'student_npm',
        'major',
        'topic',
        'description',
        'status',
        'rating',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function consultationSlot(): BelongsTo
    {
        return $this->belongsTo(ConsultationSlot::class);
    }

    // Mahasiswa pengaju konsultasi (kolom baru untuk modul admin)
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    // Dosen yang ditugaskan admin
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    // Dosen efektif: utamakan dosen_id (admin), fallback ke pemilik jadwal
    // (consultation_slots.lecturer_id) yang dipakai modul Dosen/Mahasiswa.
    public function assignedLecturer(): ?User
    {
        return $this->lecturer ?? $this->consultationSlot?->lecturer;
    }

    public function assignedLecturerId(): ?int
    {
        if ($this->dosen_id !== null) {
            return (int) $this->dosen_id;
        }

        $slotLecturerId = $this->consultationSlot?->lecturer_id;

        return $slotLecturerId !== null ? (int) $slotLecturerId : null;
    }

    public function scopeAssignedToLecturer(Builder $query, int $lecturerId): Builder
    {
        return $query->where(function (Builder $sub) use ($lecturerId) {
            $sub->where('dosen_id', $lecturerId)
                ->orWhere(function (Builder $fallback) use ($lecturerId) {
                    $fallback->whereNull('dosen_id')
                        ->whereHas('consultationSlot', fn (Builder $slot) => $slot->where('lecturer_id', $lecturerId));
                });
        });
    }

    public function scopeUnassignedLecturer(Builder $query): Builder
    {
        return $query->whereNull('dosen_id')
            ->whereDoesntHave('consultationSlot', fn (Builder $slot) => $slot->whereNotNull('lecturer_id'));
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('created_at', '<', now()->subHours(Setting::slaHours()));
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED]);
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->created_at !== null
            && $this->created_at->lt(now()->subHours(Setting::slaHours()));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function allowedNextStatuses(): array
    {
        return self::ALLOWED_TRANSITIONS[$this->status] ?? [];
    }

    // Nama mahasiswa: utamakan relasi user, fallback ke kolom lama student_name.
    public function studentName(): string
    {
        return $this->student?->name ?? $this->student_name ?? '-';
    }

    public function studentIdentifier(): string
    {
        return $this->student?->npm ?? $this->student?->nip ?? $this->student_npm ?? '-';
    }
}
