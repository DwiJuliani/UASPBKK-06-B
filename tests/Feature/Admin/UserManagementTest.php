<?php

namespace Tests\Feature\Admin;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_menambah_user_baru(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Dr. Dosen Baru',
            'email' => 'dosenbaru@konsulpa.test',
            'role' => 'dosen',
            'nip' => '199901012024011001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'email' => 'dosenbaru@konsulpa.test',
            'role' => 'dosen',
            'nip' => '199901012024011001',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'user.created',
        ]);

        $created = User::query()->where('email', 'dosenbaru@konsulpa.test')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.users.edit', $created))->assertOk()->assertSee($created->name);
    }

    public function test_tambah_user_dengan_input_tidak_valid_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->mahasiswa()->create(['email' => 'duplikat@konsulpa.test']);

        $response = $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => '',
                'email' => 'duplikat@konsulpa.test',
                'role' => 'superadmin',
                'password' => '123',
                'password_confirmation' => '321',
            ]);

        $response->assertRedirect(route('admin.users.create'));
        $response->assertSessionHasErrors(['name', 'email', 'role', 'password']);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_menghapus_user_yang_punya_konsultasi_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();
        $dosen = User::factory()->dosen()->create();

        Consultation::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'student_name' => $mahasiswa->name,
            'student_npm' => 'A1D023999',
            'topic' => 'Konsultasi uji hapus',
            'description' => 'Pesan uji',
            'status' => Consultation::STATUS_APPROVED,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $mahasiswa))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $dosen))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $mahasiswa->id]);
        $this->assertDatabaseHas('users', ['id' => $dosen->id]);
    }

    public function test_admin_dapat_menghapus_user_tanpa_konsultasi(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $mahasiswa));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $mahasiswa->id]);
    }

    public function test_admin_tidak_dapat_menghapus_atau_menonaktifkan_dirinya_sendiri(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->from(route('admin.users.edit', $admin))
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'mahasiswa',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'is_active' => 1]);
    }
}
