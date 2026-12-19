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

    public function test_guest_membuka_admin_diarahkan_ke_login_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()
            ->assertSee('Selamat Datang!')
            ->assertSee('Admin');
    }

    public function test_admin_membuka_admin_diarahkan_ke_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_dapat_login_menggunakan_nip(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'nip' => '199001012015011001',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'identifier' => '199001012015011001',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_sesi_non_admin_diganti_saat_login_admin_berhasil(): void
    {
        $dosen = User::factory()->dosen()->create();
        $admin = User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->actingAs($dosen)->get('/login')->assertOk()
            ->assertSee('mengganti sesi ini');

        $this->post('/login', [
            'identifier' => 'admin@konsulpa.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_intended_url_admin_dipertahankan_setelah_login(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->get('/admin/consultations')->assertRedirect('/login');

        $this->post('/login', [
            'identifier' => 'admin@konsulpa.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/admin/consultations');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_halaman_403_menampilkan_identitas_dan_tombol_yang_jelas(): void
    {
        $dosen = User::factory()->dosen()->create(['name' => 'Budi Santoso']);
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Ani Lestari']);

        $this->actingAs($dosen)->get('/admin/dashboard')->assertForbidden()
            ->assertSee('Budi Santoso')
            ->assertSee('Dosen')
            ->assertSee('Logout &amp; Masuk sebagai Admin', false)
            ->assertSee('Kembali ke Beranda')
            ->assertSee(url('/dosen/dashboard'));

        $this->actingAs($mahasiswa)->get('/admin/dashboard')->assertForbidden()
            ->assertSee('Ani Lestari')
            ->assertSee('Mahasiswa')
            ->assertSee(url('/mahasiswa/dashboard'));
    }

    public function test_logout_dari_403_lalu_login_admin_menghasilkan_sesi_admin_valid(): void
    {
        $dosen = User::factory()->dosen()->create();
        $admin = User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->actingAs($dosen)->get('/admin/dashboard')->assertForbidden();

        $this->post('/admin/logout', ['redirect' => 'admin'])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->post('/login', [
            'identifier' => 'admin@konsulpa.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_perintah_reset_password_admin_mengembalikan_password_demo(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@konsulpa.test',
            'password' => Hash::make('password-lain'),
            'is_active' => false,
        ]);

        $this->artisan('admin:reset-password')->assertSuccessful();

        $admin->refresh();
        $this->assertTrue(Hash::check('password', $admin->password));
        $this->assertTrue($admin->is_active);
    }

    public function test_dosen_dan_mahasiswa_tidak_dapat_membuka_area_admin(): void
    {
        $dosen = User::factory()->dosen()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($dosen)->get('/admin')->assertForbidden();
        $this->actingAs($dosen)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin/dashboard')->assertForbidden();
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
            '/admin',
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
