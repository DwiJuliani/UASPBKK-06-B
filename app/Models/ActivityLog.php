<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Waktu relatif berbahasa Indonesia, mis. "2 menit lalu"
    public function timeAgo(): string
    {
        if (! $this->created_at) {
            return '-';
        }

        return $this->created_at->locale('id')->diffForHumans(null, true).' lalu';
    }

    // Nama ikon untuk avatar aktivitas
    public function iconName(): string
    {
        return match (true) {
            str_starts_with($this->action, 'user') => 'user',
            str_starts_with($this->action, 'consultation') => 'chat',
            str_starts_with($this->action, 'settings') => 'cog',
            str_starts_with($this->action, 'report') => 'document-text',
            $this->action === 'login' => 'shield',
            $this->action === 'logout' => 'logout',
            default => 'info',
        };
    }
}
