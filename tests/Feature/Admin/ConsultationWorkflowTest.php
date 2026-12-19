<?php

namespace Tests\Feature\Admin;

use App\Models\Consultation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ConsultationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeConsultation(array $overrides = []): Consultation
    {
        $student = $overrides['student'] ?? User::factory()->mahasiswa()->create();

        return Consultation::create(array_merge([
            'mahasiswa_id' => $student->id,
            'dosen_id' => null,
            'student_name' => $student->name,
            'student_npm' => $student->npm ?? 'A1D023000',
            'topic' => 'Topik uji konsultasi',
            'description' => 'Pesan konsultasi untuk pengujian.',
            'status' => Consultation::STATUS_PENDING,
            'rating' => null,
        ], $overrides));
    }

    public function test_penugasan_otomatis_memilih_dosen_aktif_dengan_beban_paling_sedikit(): void
    {
        $admin = User::factory()->admin()->create();
        $bebanTinggi = User::factory()->dosen()->create(['name' => 'Dosen Beban Tinggi']);
        $bebanRendah = User::factory()->dosen()->create(['name' => 'Dosen Beban Rendah']);
        $nonaktif = User::factory()->dosen()->inactive()->create(['name' => 'Dosen Nonaktif']);

        // Dosen pertama memiliki 2 konsultasi terbuka, dosen kedua 0, dosen nonaktif 0.
        $this->makeConsultation(['dosen_id' => $bebanTinggi->id, 'status' => Consultation::STATUS_APPROVED]);
        $this->makeConsultation(['dosen_id' => $bebanTinggi->id, 'status' => Consultation::STATUS_APPROVED]);

        $target = $this->makeConsultation();

        $response = $this->actingAs($admin)->post(route('admin.consultations.auto-assign', $target));

        $response->assertSessionHas('success');
        $target->refresh();

        $this->assertSame($bebanRendah->id, $target->dosen_id);
        $this->assertSame(Consultation::STATUS_APPROVED, $target->status);
        $this->assertNotSame($nonaktif->id, $target->dosen_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'consultation.auto_assigned']);
    }

    public function test_penugasan_manual_menolak_dosen_nonaktif(): void
    {
        $admin = User::factory()->admin()->create();
        $nonaktif = User::factory()->dosen()->inactive()->create();
        $consultation = $this->makeConsultation();

        $response = $this->actingAs($admin)->post(route('admin.consultations.assign', $consultation), [
            'dosen_id' => $nonaktif->id,
        ]);

        $response->assertSessionHas('error');
        $consultation->refresh();
        $this->assertNull($consultation->dosen_id);
        $this->assertSame(Consultation::STATUS_PENDING, $consultation->status);
    }

    public function test_transisi_status_tidak_valid_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        $consultation = $this->makeConsultation();

        // Melompati tahap: Menunggu langsung Selesai.
        $this->actingAs($admin)
            ->post(route('admin.consultations.transition', $consultation), ['status' => Consultation::STATUS_COMPLETED])
            ->assertSessionHas('error');

        $consultation->refresh();
        $this->assertSame(Consultation::STATUS_PENDING, $consultation->status);

        // Menunggu -> Diproses tanpa dosen juga harus ditolak.
        $this->actingAs($admin)
            ->post(route('admin.consultations.transition', $consultation), ['status' => Consultation::STATUS_APPROVED])
            ->assertSessionHas('error');

        $this->assertSame(Consultation::STATUS_PENDING, $consultation->fresh()->status);
    }

    public function test_alur_status_valid_menunggu_diproses_selesai(): void
    {
        $admin = User::factory()->admin()->create();
        $dosen = User::factory()->dosen()->create();
        $consultation = $this->makeConsultation();

        $this->actingAs($admin)
            ->post(route('admin.consultations.assign', $consultation), ['dosen_id' => $dosen->id])
            ->assertSessionHas('success');

        $consultation->refresh();
        $this->assertSame(Consultation::STATUS_APPROVED, $consultation->status);

        $this->actingAs($admin)
            ->post(route('admin.consultations.transition', $consultation), ['status' => Consultation::STATUS_COMPLETED])
            ->assertSessionHas('success');

        $this->assertSame(Consultation::STATUS_COMPLETED, $consultation->fresh()->status);
    }

    public function test_konsultasi_terlambat_sla_mengikuti_pengaturan(): void
    {
        Setting::set('sla_hours', 24);

        $overdue = $this->makeConsultation(['topic' => 'Konsultasi terlambat']);
        $overdue->created_at = Carbon::now()->subHours(30);
        $overdue->save();

        $fresh = $this->makeConsultation(['topic' => 'Konsultasi baru']);
        $fresh->created_at = Carbon::now()->subHour();
        $fresh->save();

        $this->assertSame(1, Consultation::query()->overdue()->count());
        $this->assertTrue($overdue->fresh()->isOverdue());
        $this->assertFalse($fresh->fresh()->isOverdue());

        Setting::set('sla_hours', 48);
        $this->assertSame(0, Consultation::query()->overdue()->count());
    }

    public function test_admin_dapat_melihat_semua_halaman_konsultasi(): void
    {
        $admin = User::factory()->admin()->create();
        $consultation = $this->makeConsultation();

        $this->actingAs($admin)->get(route('admin.consultations.index'))->assertOk()->assertSee('Kelola Konsultasi');
        $this->actingAs($admin)->get(route('admin.consultations.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.consultations.show', $consultation))->assertOk()->assertSee($consultation->topic);
        $this->actingAs($admin)->get(route('admin.consultations.edit', $consultation))->assertOk();
    }
}
