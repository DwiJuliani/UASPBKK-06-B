<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ConsultationSlot;

class ConsultationSlotSeeder extends Seeder
{
    public function run(): void
    {
        ConsultationSlot::create([
            'lecturer_name' => 'Dr. Budi Santoso',
            'consultation_date' => '2026-12-21',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'location' => 'Ruang Dosen 1',
            'quota' => 5,
            'remaining_quota' => 5,
            'is_active' => true,
        ]);

        ConsultationSlot::create([
            'lecturer_name' => 'Dr. Budi Santoso',
            'consultation_date' => '2026-12-22',
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'location' => 'Ruang Dosen 1',
            'quota' => 3,
            'remaining_quota' => 3,
            'is_active' => true,
        ]);
    }
}
