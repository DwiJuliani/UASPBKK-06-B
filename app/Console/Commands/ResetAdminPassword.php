<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetAdminPassword extends Command
{
    protected $signature = 'admin:reset-password {email? : Email atau NIP admin (default: admin@konsulpa.test)}';

    protected $description = 'Reset password akun admin demo menjadi "password" (khusus lingkungan lokal)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Perintah ini hanya boleh dijalankan di lingkungan lokal/testing.');

            return self::FAILURE;
        }

        $identifier = trim((string) ($this->argument('email') ?: 'admin@konsulpa.test'));

        $admin = User::query()
            ->where(function ($query) use ($identifier) {
                $query->where('email', $identifier)
                    ->orWhere('nip', $identifier);
            })
            ->first();

        if (! $admin) {
            $this->error("Akun admin dengan email/NIP \"{$identifier}\" tidak ditemukan.");

            return self::FAILURE;
        }

        if (! $admin->isAdmin()) {
            $this->error("Akun \"{$identifier}\" bukan admin (role: {$admin->role}).");

            return self::FAILURE;
        }

        $admin->forceFill([
            'password' => 'password',
            'is_active' => true,
        ])->save();

        $this->info("Password admin {$admin->email} berhasil direset menjadi \"password\".");
        $this->line('Silakan login di /admin/login menggunakan email atau NIP tersebut.');

        return self::SUCCESS;
    }
}
