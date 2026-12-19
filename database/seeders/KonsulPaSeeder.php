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
 * Seeder data sintetis KonsulPA (modul Admin) dan akun dosen portal Academic Connect.
 * Tidak menggunakan data pribadi nyata.
 * Akun admin/mahasiswa memakai password: password
 * Akun dosen memakai password: dosen12345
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
            ['name' => 'Ahmad Fauzi', 'email' => 'ahmadfauzi@gmail.com', 'nip' => '198501012010011011'],
            ['name' => 'Rina Marlina', 'email' => 'rinamarlina@gmail.com', 'nip' => '198402022012012012'],
            ['name' => 'Budi Santoso', 'email' => 'budisantoso@gmail.com', 'nip' => '198001012005011031'],
            ['name' => 'Siti Rahmawati', 'email' => 'siti.rahmawati@gmail.com', 'nip' => '198203152008012023'],
            ['name' => 'Andi Pratama', 'email' => 'andipratama@gmail.com', 'nip' => '198705202012011043'],
        ];

        $lecturers = [];
        foreach ($lecturerData as $data) {
            $existing = User::query()->where('email', $data['email'])->first();

            // Nama, gelar, dan NIP yang sudah dimiliki web tim tidak ditimpa.
            $lecturers[$data['email']] = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => filled($existing?->name) ? $existing->name : $data['name'],
                    'password' => 'dosen12345',
                    'role' => User::ROLE_DOSEN,
                    'nip' => filled($existing?->nip) ? $existing->nip : $data['nip'],
                    'is_active' => true,
                ],
            );
        }

        // Bersihkan akun dosen demo lama modul admin (@konsulpa.test) dengan
        // memindahkan keterkaitan jadwal/konsultasi ke akun baru, lalu hapus.
        $legacyMap = [
            'budi@konsulpa.test' => 'budisantoso@gmail.com',
            'siti@konsulpa.test' => 'siti.rahmawati@gmail.com',
            'andi@konsulpa.test' => 'andipratama@gmail.com',
            'rina@konsulpa.test' => 'rinamarlina@gmail.com',
        ];

        foreach ($legacyMap as $legacyEmail => $replacementEmail) {
            $legacy = User::query()->where('email', $legacyEmail)->first();
            $replacement = $lecturers[$replacementEmail] ?? null;

            if (! $legacy || ! $replacement || $legacy->id === $replacement->id) {
                continue;
            }

            $slotIds = ConsultationSlot::query()->where('lecturer_id', $legacy->id)->pluck('id');

            if ($slotIds->isNotEmpty()) {
                ConsultationSlot::query()->whereIn('id', $slotIds)->update([
                    'lecturer_id' => $replacement->id,
                    'lecturer_name' => $replacement->name,
                ]);
                Consultation::query()
                    ->whereIn('consultation_slot_id', $slotIds)
                    ->whereNull('dosen_id')
                    ->update(['dosen_id' => $replacement->id]);
            }

            Consultation::query()->where('dosen_id', $legacy->id)->update(['dosen_id' => $replacement->id]);
            $legacy->delete();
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
            ['ahmadfauzi@gmail.com', '08:00:00', '09:00:00', 'Ruang Dosen 4'],
            ['rinamarlina@gmail.com', '11:00:00', '12:00:00', 'Ruang Dosen 3'],
            ['budisantoso@gmail.com', '09:00:00', '10:00:00', 'Ruang Dosen 1'],
            ['siti.rahmawati@gmail.com', '10:00:00', '11:00:00', 'Ruang Dosen 2'],
            ['andipratama@gmail.com', '13:00:00', '14:00:00', 'Lab Informatika'],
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
                ['A1D023003', 'budisantoso@gmail.com', 'Revisi proposal proyek akhir', Consultation::STATUS_APPROVED, null, 2],
                ['A1D023004', 'siti.rahmawati@gmail.com', 'Konsultasi magang industri', Consultation::STATUS_APPROVED, null, 4],
                ['A1D023005', 'andipratama@gmail.com', 'Diskusi topik skripsi', Consultation::STATUS_COMPLETED, 5, 6],
                ['A1D023001', 'ahmadfauzi@gmail.com', 'Konsultasi KRS semester depan', Consultation::STATUS_APPROVED, null, 9],
                ['A1D023002', 'rinamarlina@gmail.com', 'Bimbingan tugas besar basis data', Consultation::STATUS_COMPLETED, 4, 24],
                ['A1D023003', 'siti.rahmawati@gmail.com', 'Konsultasi judul skripsi', Consultation::STATUS_COMPLETED, 5, 48],
                ['A1D023004', 'andipratama@gmail.com', 'Konsultasi di luar jam bimbingan', Consultation::STATUS_REJECTED, null, 52],
                ['A1D023005', 'budisantoso@gmail.com', 'Konsultasi metodologi penelitian', Consultation::STATUS_COMPLETED, 5, 72],
                ['A1D023001', 'ahmadfauzi@gmail.com', 'Bimbingan bab 1', Consultation::STATUS_COMPLETED, 4, 96],
                ['A1D023002', 'andipratama@gmail.com', 'Konsultasi data mining', Consultation::STATUS_APPROVED, null, 120],
                ['A1D023003', 'budisantoso@gmail.com', 'Review jurnal', Consultation::STATUS_COMPLETED, 5, 144],
                ['A1D023004', 'rinamarlina@gmail.com', 'Bimbingan KKN', Consultation::STATUS_COMPLETED, 4, 192],
                ['A1D023005', null, 'Konsultasi di luar topik', Consultation::STATUS_REJECTED, null, 216],
                ['A1D023001', 'siti.rahmawati@gmail.com', 'Konsultasi struktur data', Consultation::STATUS_COMPLETED, 4, 288],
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
