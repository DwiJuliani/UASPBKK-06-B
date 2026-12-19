<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Consultation;
use App\Models\ConsultationSlot;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Seeder data sintetis KonsulPA (modul Admin).
 * Tidak menggunakan data pribadi nyata. Semua akun demo memakai password: password
 */
class KonsulPaSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set('sla_hours', 24);

        $admin = User::updateOrCreate(
            ['email' => 'admin@konsulpa.test'],
            [
                'name' => 'Admin KonsulPA',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
                'nip' => '199001012015011001',
                'is_active' => true,
            ],
        );

        $lecturerData = [
            ['name' => 'Dr. Budi Santoso', 'email' => 'budi@konsulpa.test', 'nip' => '198001012005011001', 'is_active' => true],
            ['name' => 'Dr. Siti Aminah', 'email' => 'siti@konsulpa.test', 'nip' => '198203152008012002', 'is_active' => true],
            ['name' => 'Ir. Andi Pratama, M.Kom', 'email' => 'andi@konsulpa.test', 'nip' => '198705202012011003', 'is_active' => true],
            ['name' => 'Dr. Rina Wijaya', 'email' => 'rina@konsulpa.test', 'nip' => '198109102006042004', 'is_active' => false],
        ];

        $lecturers = [];
        foreach ($lecturerData as $data) {
            $lecturers[$data['email']] = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'role' => User::ROLE_DOSEN,
                    'nip' => $data['nip'],
                    'is_active' => $data['is_active'],
                ],
            );
        }

        $studentData = [
            ['name' => 'Ani Lestari', 'email' => 'ani@konsulpa.test', 'npm' => 'A1D023001'],
            ['name' => 'Bayu Saputra', 'email' => 'bayu@konsulpa.test', 'npm' => 'A1D023002'],
            ['name' => 'Citra Dewi', 'email' => 'citra@konsulpa.test', 'npm' => 'A1D023003'],
            ['name' => 'Dimas Anggara', 'email' => 'dimas@konsulpa.test', 'npm' => 'A1D023004'],
            ['name' => 'Eka Putri', 'email' => 'eka@konsulpa.test', 'npm' => 'A1D023005'],
        ];

        $students = [];
        foreach ($studentData as $data) {
            $students[$data['npm']] = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'role' => User::ROLE_MAHASISWA,
                    'npm' => $data['npm'],
                    'is_active' => true,
                ],
            );
        }

        // Jadwal konsultasi untuk dosen aktif (tetap kompatibel dengan modul dosen)
        $slots = [];
        $slotTimes = [
            ['budi@konsulpa.test', '09:00:00', '10:00:00', 'Ruang Dosen 1'],
            ['siti@konsulpa.test', '10:00:00', '11:00:00', 'Ruang Dosen 2'],
            ['andi@konsulpa.test', '13:00:00', '14:00:00', 'Lab Informatika'],
        ];
        foreach ($slotTimes as [$email, $start, $end, $location]) {
            $lecturer = $lecturers[$email];
            $slots[$email] = ConsultationSlot::firstOrCreate(
                [
                    'lecturer_id' => $lecturer->id,
                    'consultation_date' => now()->addDays(2)->toDateString(),
                    'start_time' => $start,
                ],
                [
                    'lecturer_name' => $lecturer->name,
                    'end_time' => $end,
                    'location' => $location,
                    'quota' => 5,
                    'remaining_quota' => 5,
                    'is_active' => true,
                ],
            );
        }

        if (Consultation::query()->count() === 0) {
            $seedConsultations = [
                // [npm, email dosen/null, topik, status, rating, jam yang lalu]
                ['A1D023001', null, 'Bimbingan skripsi bab 3', Consultation::STATUS_PENDING, null, 30],
                ['A1D023002', null, 'Konsultasi mata kuliah Pemrograman Berbasis Kerangka Kerja', Consultation::STATUS_PENDING, null, 0.33],
                ['A1D023003', 'budi@konsulpa.test', 'Revisi proposal proyek akhir', Consultation::STATUS_APPROVED, null, 2],
                ['A1D023004', 'siti@konsulpa.test', 'Konsultasi magang industri', Consultation::STATUS_APPROVED, null, 4],
                ['A1D023005', 'budi@konsulpa.test', 'Diskusi topik skripsi', Consultation::STATUS_COMPLETED, 5, 6],
                ['A1D023001', 'siti@konsulpa.test', 'Konsultasi KRS semester depan', Consultation::STATUS_APPROVED, null, 9],
                ['A1D023002', 'andi@konsulpa.test', 'Bimbingan tugas besar basis data', Consultation::STATUS_COMPLETED, 4, 24],
                ['A1D023003', 'siti@konsulpa.test', 'Konsultasi judul skripsi', Consultation::STATUS_COMPLETED, 5, 48],
                ['A1D023004', 'andi@konsulpa.test', 'Konsultasi di luar jam bimbingan', Consultation::STATUS_REJECTED, null, 52],
                ['A1D023005', 'budi@konsulpa.test', 'Konsultasi metodologi penelitian', Consultation::STATUS_COMPLETED, 5, 72],
                ['A1D023001', 'siti@konsulpa.test', 'Bimbingan bab 1', Consultation::STATUS_COMPLETED, 4, 96],
                ['A1D023002', 'andi@konsulpa.test', 'Konsultasi data mining', Consultation::STATUS_APPROVED, null, 120],
                ['A1D023003', 'budi@konsulpa.test', 'Review jurnal', Consultation::STATUS_COMPLETED, 5, 144],
                ['A1D023004', 'siti@konsulpa.test', 'Bimbingan KKN', Consultation::STATUS_COMPLETED, 4, 192],
                ['A1D023005', null, 'Konsultasi di luar topik', Consultation::STATUS_REJECTED, null, 216],
                ['A1D023001', 'andi@konsulpa.test', 'Konsultasi struktur data', Consultation::STATUS_COMPLETED, 4, 288],
            ];

            foreach ($seedConsultations as [$npm, $dosenEmail, $topic, $status, $rating, $hoursAgo]) {
                $at = Carbon::now()->subMinutes((int) round($hoursAgo * 60));
                $student = $students[$npm];
                $dosen = $dosenEmail ? $lecturers[$dosenEmail] : null;

                $consultation = new Consultation();
                $consultation->fill([
                    'consultation_slot_id' => $dosen && isset($slots[$dosenEmail]) ? $slots[$dosenEmail]->id : null,
                    'mahasiswa_id' => $student->id,
                    'dosen_id' => $dosen?->id,
                    'student_name' => $student->name,
                    'student_npm' => $student->npm,
                    'major' => 'Informatika',
                    'topic' => $topic,
                    'description' => 'Sintesis pesan konsultasi untuk topik: '.$topic.'. Mohon arahan dan jadwal tindak lanjut.',
                    'status' => $status,
                    'rating' => $rating,
                ]);
                $consultation->created_at = $at;
                $consultation->updated_at = $at;
                $consultation->save();
            }
        }

        // Log aktivitas awal (mengikuti contoh Aktivitas Terbaru di desain)
        if (ActivityLog::query()->count() === 0) {
            $logs = [
                [2, 'consultation.created', 'Mahasiswa mengajukan konsultasi baru', null],
                [5, 'consultation.responded', 'Dosen memberikan tanggapan', null],
                [10, 'user.created', 'Admin menambahkan data user', $admin->id],
                [25, 'consultation.assigned', 'Admin menugaskan dosen untuk konsultasi baru', $admin->id],
                [60, 'user.updated', 'Admin memperbarui data dosen', $admin->id],
                [180, 'settings.updated', 'Admin mengubah batas SLA menjadi 24 jam', $admin->id],
            ];

            foreach ($logs as [$minutesAgo, $action, $description, $userId]) {
                $log = new ActivityLog();
                $log->fill([
                    'user_id' => $userId,
                    'action' => $action,
                    'description' => $description,
                    'ip_address' => '127.0.0.1',
                ]);
                $log->created_at = Carbon::now()->subMinutes($minutesAgo);
                $log->updated_at = Carbon::now()->subMinutes($minutesAgo);
                $log->save();
            }
        }
    }
}
