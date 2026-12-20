<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // DATA DOSEN
        $dosens = [
            [
                'name' => 'Dr. Ir. Ahmad Fauzi, S.Kom., M.Kom.',
                'email' => 'ahmadfauzi@gmail.com',
            ],
            [
                'name' => 'Rina Marlina, S.Kom., M.Kom.',
                'email' => 'rinamarlina@gmail.com',
            ],
            [
                'name' => 'Dr. Budi Santoso, S.T., M.T.',
                'email' => 'budisantoso@gmail.com',
            ],
            [
                'name' => 'Siti Rahmawati, S.Kom., M.Cs.',
                'email' => 'siti.rahmawati@gmail.com',
            ],
            [
                'name' => 'Andi Pratama, S.T., M.Kom.',
                'email' => 'andipratama@gmail.com',
            ],
        ];

        foreach ($dosens as $dosen) {
            User::updateOrCreate(
                ['email' => $dosen['email']],
                [
                    'name' => $dosen['name'],
                    'password' => Hash::make('dosen12345'),
                    'role' => 'dosen',
                    'is_active' => true,
                ]
            );
        }

        // DATA ADMIN
        User::updateOrCreate(
            ['email' => 'admin@konsulpa.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('admin12345'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
