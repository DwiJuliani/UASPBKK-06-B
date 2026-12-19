<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class ActivityLogger
{
    /**
     * Mencatat aksi penting ke tabel activity_logs.
     * Dibungkus try/catch agar kegagalan audit tidak menggagalkan aksi utama.
     */
    public static function log(string $action, string $description, ?Model $subject = null, ?User $user = null): void
    {
        try {
            $actor = $user;
            if (! $actor && auth()->check()) {
                $actor = auth()->user();
            }

            ActivityLog::create([
                'user_id' => $actor?->id,
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
