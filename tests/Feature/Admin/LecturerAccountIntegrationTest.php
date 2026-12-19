<?php

namespace Tests\Feature\Admin;

use App\Models\Consultation;
use App\Models\ConsultationSlot;
use App\Models\User;
use Database\Seeders\KonsulPaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LecturerAccountIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const LECTURER_EMAILS = [
        'ahmadfauzi@gmail.com',
        'rinamarlina@gmail.com',
        'budisantoso@gmail.com',
        'siti.rahmawati@gmail.com',
        'andipratama@gmail.com',
    ];

    public function test_seeder_membuat_lima_akun_dosen_sesuai_ketentuan(): void
    {
        $this->seed(KonsulPaSeeder::class);

        foreach (self::LECTURER_EMAILS as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->assertSame(User::ROLE_DOSEN, $user->role);
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check('dosen12345', $user->password));
            $this->assertNotSame('dosen12345', $user->password);
        }

        $this->assertSame(5, User::query()->whereIn('email', self::LECTURER_EMAILS)->count());
        $this->assertDatabaseMissing('users', ['email' => 'budi@konsulpa.test']);
        $this->assertDatabaseMissing('users', ['email' => 'siti@konsulpa.test']);
        $this->assertDatabaseMissing('users', ['email' => 'andi@konsulpa.test']);
        $this->assertDatabaseMissing('users', ['email' => 'rina@konsulpa.test']);
    }

    public function test_seeder_idempoten_dan_tidak_menimpa_nama_gelar_atau_nip_lama(): void
    {
        $existing = User::factory()->dosen()->create([
            'email' => 'ahmadfauzi@gmail.com',
            'name' => 'Prof. Dr. Ahmad Fauzi, M.Kom',
            'nip' => '123456789012345678',
            'password' => 'password-lama',
            'is_active' => false,
        ]);

        $this->seed(KonsulPaSeeder::class);
        $this->seed(KonsulPaSeeder::class);

        $refreshed = $existing->fresh();

        $this->assertSame('Prof. Dr. Ahmad Fauzi, M.Kom', $refreshed->name);
        $this->assertSame('123456789012345678', $refreshed->nip);
        $this->assertTrue($refreshed->is_active);
        $this->assertSame(User::ROLE_DOSEN, $refreshed->role);
        $this->assertTrue(Hash::check('dosen12345', $refreshed->password));
        $this->assertSame(1, User::query()->where('email', 'ahmadfauzi@gmail.com')->count());
        $this->assertSame(5, User::query()->whereIn('email', self::LECTURER_EMAILS)->count());
    }

    public function test_dosen_hasil_seeder_dapat_login_dan_melihat_konsultasi_dari_web_tim(): void
    {
        $this->seed(KonsulPaSeeder::class);

        $response = $this->post(route('login.proses'), [
            'email' => 'budisantoso@gmail.com',
            'password' => 'dosen12345',
            'role' => 'dosen',
        ]);

        $response->assertRedirect('/dosen/dashboard');
        $this->assertAuthenticated();

        $this->get('/dosen/dashboard')
            ->assertOk()
            ->assertSee('Revisi proposal proyek akhir');
    }

    public function test_admin_mengenali_dosen_dari_jadwal_web_tim(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(KonsulPaSeeder::class);
        $lecturer = User::query()->where('email', 'budisantoso@gmail.com')->firstOrFail();

        $slot = ConsultationSlot::query()->where('lecturer_id', $lecturer->id)->firstOrFail();
        $student = User::query()->where('role', User::ROLE_MAHASISWA)->firstOrFail();

        $consultation = Consultation::create([
            'consultation_slot_id' => $slot->id,
            'mahasiswa_id' => $student->id,
            'dosen_id' => null,
            'student_name' => $student->name,
            'student_npm' => $student->npm,
            'topic' => 'Konsultasi dari portal tim',
            'description' => 'Pesan konsultasi dari portal tim.',
            'status' => Consultation::STATUS_PENDING,
        ]);

        $this->assertSame($lecturer->id, $consultation->assignedLecturerId());

        $this->actingAs($admin)
            ->get(route('admin.consultations.index', ['dosen' => $lecturer->id]))
            ->assertOk()
            ->assertSee('Konsultasi dari portal tim');

        $this->actingAs($admin)
            ->get(route('admin.consultations.index', ['dosen' => 'unassigned']))
            ->assertOk()
            ->assertDontSee('Konsultasi dari portal tim');

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee($lecturer->name);
    }

    public function test_penugasan_admin_menyelaraskan_jadwal_agar_terlihat_di_portal_dosen(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(KonsulPaSeeder::class);
        $lecturer = User::query()->where('email', 'ahmadfauzi@gmail.com')->firstOrFail();
        $student = User::query()->where('role', User::ROLE_MAHASISWA)->firstOrFail();

        $consultation = Consultation::create([
            'consultation_slot_id' => null,
            'mahasiswa_id' => $student->id,
            'dosen_id' => null,
            'student_name' => $student->name,
            'student_npm' => $student->npm,
            'topic' => 'Konsultasi ditugaskan admin',
            'description' => 'Pesan konsultasi yang ditugaskan admin.',
            'status' => Consultation::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.consultations.assign', $consultation), ['dosen_id' => $lecturer->id])
            ->assertSessionHas('success');

        $consultation->refresh();
        $this->assertSame($lecturer->id, $consultation->dosen_id);
        $this->assertNotNull($consultation->consultation_slot_id);

        $slot = $consultation->consultationSlot;
        $this->assertSame($lecturer->id, $slot->lecturer_id);
        $this->assertSame($lecturer->name, $slot->lecturer_name);
        $this->assertFalse((bool) $slot->is_active);

        $this->actingAs($lecturer)
            ->get('/dosen/dashboard')
            ->assertOk()
            ->assertSee('Konsultasi ditugaskan admin');
    }
}
