<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_dibuka(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('KonsulPA')
            ->assertSee('Selamat Datang!')
            ->assertSee('Hubungi admin.');
    }

    public function test_admin_dapat_login_dengan_kredensial_benar(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'identifier' => 'admin@konsulpa.test',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'login',
        ]);
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'identifier' => 'admin@konsulpa.test',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_pengguna_non_admin_ditolak_di_halaman_login_admin(): void
    {
        $dosen = User::factory()->dosen()->create([
            'email' => 'dosen@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'identifier' => 'dosen@konsulpa.test',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
        $this->assertNull(auth()->user());
    }

    public function test_admin_nonaktif_tidak_dapat_login(): void
    {
        User::factory()->admin()->inactive()->create([
            'email' => 'nonaktif@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->from('/login')->post('/login', [
            'identifier' => 'nonaktif@konsulpa.test',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_guest_diarahkan_ke_halaman_login_saat_mengakses_dashboard_admin(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_password_salah_berulang_kena_throttle(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'identifier' => 'admin@konsulpa.test',
                'password' => 'salah',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'identifier' => 'admin@konsulpa.test',
            'password' => 'salah',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('identifier'));
        $this->assertGuest();
    }

    public function test_user_non_admin_tidak_dapat_mengakses_route_admin(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $dosen = User::factory()->dosen()->create();

        foreach ([
            '/admin/dashboard',
            '/admin/users',
            '/admin/consultations',
            '/admin/reports',
            '/admin/settings',
        ] as $url) {
            $this->actingAs($mahasiswa)->get($url)->assertForbidden();
            $this->actingAs($dosen)->get($url)->assertForbidden();
        }
    }

    public function test_admin_dapat_logout(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'logout',
        ]);
    }
}
