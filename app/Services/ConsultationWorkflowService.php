<?php

namespace App\Services;

use App\Models\Consultation;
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
        return User::query()
            ->where('role', User::ROLE_DOSEN)
            ->where('is_active', true)
            ->withCount([
                'consultationsAsDosen as open_consultations_count' => function ($query) use ($excludeConsultationId) {
                    $query->whereIn('status', [
                        Consultation::STATUS_PENDING,
                        Consultation::STATUS_APPROVED,
                    ]);
                    if ($excludeConsultationId) {
                        $query->where('id', '<>', $excludeConsultationId);
                    }
                },
            ])
            ->orderBy('open_consultations_count')
            ->orderBy('id')
            ->first();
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
            $previousDosenId = $locked->dosen_id;

            $locked->dosen_id = $lecturer->id;
            if ($wasPending) {
                $locked->status = Consultation::STATUS_APPROVED;
            }
            $locked->save();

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
                if (! $locked->dosen_id) {
                    throw new DomainException('Konsultasi belum memiliki dosen. Tugaskan dosen terlebih dahulu.');
                }

                $lecturer = User::query()->find($locked->dosen_id);
                if (! $lecturer || $lecturer->role !== User::ROLE_DOSEN || ! $lecturer->is_active) {
                    throw new DomainException('Dosen yang ditugaskan nonaktif. Pindahkan ke dosen aktif terlebih dahulu.');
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
