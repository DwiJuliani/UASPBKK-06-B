<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value],
        );
    }

    // Batas waktu SLA (jam) untuk konsultasi berstatus Menunggu.
    // Nilai dibatasi 1-720 jam agar tidak disalahgunakan.
    public static function slaHours(): int
    {
        $value = (int) static::get('sla_hours', 24);

        if ($value < 1) {
            return 24;
        }

        return min($value, 720);
    }
}
