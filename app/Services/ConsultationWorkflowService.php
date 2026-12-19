<?php

namespace App\Services;

use App\Models\Consultation;
use App\Models\ConsultationSlot;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Aturan bisnis alur konsultasi di sisi admin:
 * - Penugasan dosen manual/otomatis (hanya dosen aktif).
 * - Transisi status yang sah: Menunggu -> Diproses -> Selesai.
 */
class ConsultationWorkflowService
{
    /**
     * Memilih dosen aktif dengan jumlah konsultasi terbuka paling sedikit.
     * Bila jumlahnya sama, dipilih dosen dengan ID terkecil (deterministik).
     */
    public function leastLoadedLecturer(?int $excludeConsultationId = null): ?User
    {
        $lecturers = User::query()
            ->where('role', User::ROLE_DOSEN)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($lecturers->isEmpty()) {
            return null;
        }

        $counts = $this->workloadCounts($excludeConsultationId);

        return $lecturers
            ->sort(fn (User $a, User $b) => [$counts[$a->id] ?? 0, $a->id] <=> [$counts[$b->id] ?? 0, $b->id])
            ->first();
    }

    /**
     * Jumlah konsultasi terbuka (Menunggu + Diproses) per dosen.
     * Menghitung penugasan admin (dosen_id) maupun kepemilikan jadwal
     * (consultation_slots.lecturer_id) dari modul Dosen/Mahasiswa.
     *
     * @return array<int, int>
     */
    public function workloadCounts(?int $excludeConsultationId = null): array
    {
        $open = Consultation::query()
            ->open()
            ->when($excludeConsultationId, fn ($query) => $query->whereKeyNot($excludeConsultationId))
            ->with('consultationSlot')
            ->get(['id', 'dosen_id', 'consultation_slot_id', 'status']);

        $counts = [];
        foreach ($open as $consultation) {
            $lecturerId = $consultation->assignedLecturerId();
            if ($lecturerId) {
                $counts[$lecturerId] = ($counts[$lecturerId] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * Menyelaraskan tautan dosen dengan struktur web tim (Academic Connect):
     * jadwal pada consultation_slots.lecturer_id. Bila konsultasi belum punya
     * jadwal, dibuat jadwal tersembunyi agar tampil di dashboard dosen tanpa
     * mengganggu daftar jadwal aktif mahasiswa.
     */
    public function linkLecturerSlot(Consultation $consultation, User $lecturer): Consultation
    {
        $slot = $consultation->consultationSlot;

        if ($slot) {
            $previousLecturerId = $slot->lecturer_id;

            $slot->update([
                'lecturer_id' => $lecturer->id,
                'lecturer_name' => $lecturer->name,
            ]);

            if ((int) $previousLecturerId !== (int) $lecturer->id) {
                Consultation::query()
                    ->where('consultation_slot_id', $slot->id)
                    ->where(function ($query) use ($previousLecturerId) {
                        $query->whereNull('dosen_id');
                        if ($previousLecturerId) {
                            $query->orWhere('dosen_id', $previousLecturerId);
                        }
                    })
                    ->update(['dosen_id' => $lecturer->id]);
            }

            $consultation->setRelation('consultationSlot', $slot->load('lecturer'));

            return $consultation;
        }

        $slot = ConsultationSlot::create([
            'lecturer_id' => $lecturer->id,
            'lecturer_name' => $lecturer->name,
            'consultation_date' => ($consultation->created_at ?? now())->toDateString(),
            'start_time' => '00:00:00',
            'end_time' => '00:00:00',
            'location' => 'Konsultasi Akademik',
            'quota' => 1,
            'remaining_quota' => 0,
            'is_active' => false,
        ]);

        $consultation->consultation_slot_id = $slot->id;
        $consultation->save();
        $consultation->setRelation('consultationSlot', $slot->load('lecturer'));

        return $consultation;
    }

    /**
     * Menugaskan atau memindahkan dosen pada konsultasi.
     * Konsultasi berstatus Menunggu otomatis berubah menjadi Diproses.
     */
    public function assign(Consultation $consultation, User $lecturer, bool $auto = false): Consultation
    {
        return DB::transaction(function () use ($consultation, $lecturer, $auto) {
            $locked = Consultation::query()->lockForUpdate()->findOrFail($consultation->id);

            if (! in_array($locked->status, [Consultation::STATUS_PENDING, Consultation::STATUS_APPROVED], true)) {
                throw new DomainException('Konsultasi berstatus '.$locked->statusLabel().' tidak dapat ditugaskan.');
            }

            if ($lecturer->role !== User::ROLE_DOSEN) {
                throw new DomainException('User yang dipilih bukan dosen.');
            }

            if (! $lecturer->is_active) {
                throw new DomainException('Dosen tersebut nonaktif sehingga tidak dapat ditugaskan.');
            }

            $wasPending = $locked->status === Consultation::STATUS_PENDING;
            $previousDosenId = $locked->assignedLecturerId();

            $locked->dosen_id = $lecturer->id;
            if ($wasPending) {
                $locked->status = Consultation::STATUS_APPROVED;
            }
            $locked->save();

            $this->linkLecturerSlot($locked, $lecturer);

            if ($auto) {
                ActivityLogger::log(
                    'consultation.auto_assigned',
                    "Sistem menugaskan otomatis {$lecturer->name} untuk konsultasi #{$locked->id}",
                    $locked,
                );
            } elseif ($previousDosenId && $previousDosenId !== $lecturer->id) {
                ActivityLogger::log(
                    'consultation.reassigned',
                    "Admin memindahkan konsultasi #{$locked->id} ke {$lecturer->name}",
                    $locked,
                );
            } else {
                ActivityLogger::log(
                    'consultation.assigned',
                    "Admin menugaskan {$lecturer->name} untuk konsultasi #{$locked->id}",
                    $locked,
                );
            }

            return $locked;
        });
    }

    /**
     * Penugasan otomatis untuk konsultasi berstatus Menunggu.
     */
    public function autoAssign(Consultation $consultation): Consultation
    {
        $fresh = $consultation->fresh();

        if (! $fresh) {
            throw new DomainException('Konsultasi tidak ditemukan.');
        }

        if ($fresh->status !== Consultation::STATUS_PENDING) {
            throw new DomainException('Tugaskan otomatis hanya berlaku untuk konsultasi berstatus Menunggu.');
        }

        $lecturer = $this->leastLoadedLecturer($fresh->id);

        if (! $lecturer) {
            throw new DomainException('Tidak ada dosen aktif yang tersedia untuk penugasan otomatis.');
        }

        return $this->assign($fresh, $lecturer, true);
    }

    /**
     * Mengubah status konsultasi hanya bila transisinya sah.
     * Menunggu -> Diproses (wajib punya dosen aktif) -> Selesai.
     */
    public function transition(Consultation $consultation, string $targetStatus): Consultation
    {
        return DB::transaction(function () use ($consultation, $targetStatus) {
            $locked = Consultation::query()->lockForUpdate()->findOrFail($consultation->id);

            $fromStatus = $locked->status;
            $allowed = Consultation::ALLOWED_TRANSITIONS[$fromStatus] ?? [];

            if (! in_array($targetStatus, $allowed, true)) {
                $fromLabel = $locked->statusLabel();
                $targetLabel = Consultation::STATUS_LABELS[$targetStatus] ?? $targetStatus;

                throw new DomainException("Transisi status tidak valid: {$fromLabel} tidak dapat diubah langsung menjadi {$targetLabel}.");
            }

            if ($targetStatus === Consultation::STATUS_APPROVED) {
                $lecturerId = $locked->assignedLecturerId();

                if (! $lecturerId) {
                    throw new DomainException('Konsultasi belum memiliki dosen. Tugaskan dosen terlebih dahulu.');
                }

                $lecturer = User::query()->find($lecturerId);
                if (! $lecturer || $lecturer->role !== User::ROLE_DOSEN || ! $lecturer->is_active) {
                    throw new DomainException('Dosen yang ditugaskan nonaktif. Pindahkan ke dosen aktif terlebih dahulu.');
                }

                // Selaraskan kolom admin dengan pemilik jadwal dari web tim.
                if (! $locked->dosen_id) {
                    $locked->dosen_id = $lecturer->id;
                }
            }

            $locked->status = $targetStatus;
            $locked->save();

            ActivityLogger::log(
                'consultation.status_changed',
                "Admin mengubah status konsultasi #{$locked->id} menjadi {$locked->statusLabel()}",
                $locked,
            );

            return $locked;
        });
    }
}
