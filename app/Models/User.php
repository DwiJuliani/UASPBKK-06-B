<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_DOSEN = 'dosen';
    public const ROLE_MAHASISWA = 'mahasiswa';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'npm',
        'nip',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relasi konsultasi ketika user berperan sebagai mahasiswa
    public function consultationsAsStudent(): HasMany
    {
        return $this->hasMany(Consultation::class, 'mahasiswa_id');
    }

    // Relasi konsultasi ketika user berperan sebagai dosen
    public function consultationsAsDosen(): HasMany
    {
        return $this->hasMany(Consultation::class, 'dosen_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDosen(): bool
    {
        return $this->role === self::ROLE_DOSEN;
    }

    public function isMahasiswa(): bool
    {
        return $this->role === self::ROLE_MAHASISWA;
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    // Inisial untuk avatar bulat di topbar dan daftar aktivitas
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name));
        $first = mb_substr($words[0] ?? 'U', 0, 1);
        $second = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

        return strtoupper($first.$second);
    }
}
