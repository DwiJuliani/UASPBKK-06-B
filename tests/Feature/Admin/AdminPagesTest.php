<?php

namespace Tests\Feature\Admin;

use App\Models\Consultation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create([
            'name' => 'Admin Uji',
            'email' => 'admin@konsulpa.test',
        ]);
    }

    public function test_halaman_admin_dapat_dirender(): void
    {
        $admin = $this->makeAdmin();
        $student = User::factory()->mahasiswa()->create();
        $lecturer = User::factory()->dosen()->create();

        Consultation::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $lecturer->id,
            'student_name' => $student->name,
            'student_npm' => 'A1D023111',
            'topic' => 'Konsultasi tampilan',
            'description' => 'Pesan tampilan',
            'status' => Consultation::STATUS_APPROVED,
            'rating' => null,
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Dashboard Admin')->assertSee('Total Pengguna')->assertSee('Statistik Konsultasi');
        $this->actingAs($admin)->get(route('admin.dashboard', ['range' => 30]))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Kelola User');
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('Laporan Konsultasi');
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()->assertSee('Batas SLA');
        $this->actingAs($admin)->get(route('admin.activity.index'))->assertOk()->assertSee('Riwayat Aktivitas');
    }

    public function test_admin_dapat_mengekspor_laporan_csv(): void
    {
        $admin = $this->makeAdmin();
        $student = User::factory()->mahasiswa()->create();
        $this->makeConsultation($student);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', ['format' => 'csv']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'report.exported']);
    }

    public function test_admin_dapat_mengekspor_laporan_pdf(): void
    {
        $admin = $this->makeAdmin();
        $student = User::factory()->mahasiswa()->create();
        $this->makeConsultation($student);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', ['format' => 'pdf']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
    }

    public function test_admin_dapat_mengubah_sla_dan_password(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put(route('admin.settings.sla'), ['sla_hours' => 12])
            ->assertRedirect(route('admin.settings.index'));
        $this->assertSame(12, Setting::slaHours());

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.password'), [
                'current_password' => 'password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect(route('admin.settings.index'));
        $this->assertTrue(Hash::check('passwordbaru123', $admin->fresh()->password));

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.password'), [
                'current_password' => 'password-salah',
                'password' => 'passwordbaru456',
                'password_confirmation' => 'passwordbaru456',
            ])
            ->assertSessionHasErrors('current_password');
    }

    private function makeConsultation(User $student): Consultation
    {
        return Consultation::create([
            'mahasiswa_id' => $student->id,
            'student_name' => $student->name,
            'student_npm' => 'A1D023222',
            'topic' => 'Konsultasi laporan',
            'description' => 'Pesan laporan',
            'status' => Consultation::STATUS_COMPLETED,
            'rating' => 5,
        ]);
    }
}
