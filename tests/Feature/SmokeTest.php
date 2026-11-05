<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function makePackage(array $attrs = []): TravelPackage
    {
        return TravelPackage::create(array_merge([
            'nama_paket' => 'Paket Uji',
            'kategori' => 'open_trip',
            'deskripsi' => 'Deskripsi uji',
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ], $attrs));
    }

    public function test_public_pages_render(): void
    {
        $package = $this->makePackage();

        foreach (['/', '/paket', '/open-trip', '/paket-travel', '/custom-travel', '/carter', '/login', '/register', '/forgot-password'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        // /custom-trip sengaja redirect 302 ke /custom-travel
        $this->get('/custom-trip')->assertRedirect('/custom-travel');

        $this->get('/paket/'.$package->id)->assertStatus(200);
    }

    public function test_customer_pages_render(): void
    {
        $user = $this->makeUser('customer');

        foreach (['/dashboard', '/profile'] as $uri) {
            $this->actingAs($user)->get($uri)->assertStatus(200);
        }
    }

    public function test_register_mengarahkan_ke_dashboard_tanpa_auto_login(): void
    {
        // dashboard bisa dibuka tanpa login (versi guest = tombol Masuk)
        $this->get('/dashboard')->assertStatus(200);

        $this->post('/register', [
            'name' => 'Uji Register',
            'email' => 'uji.register@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        // registrasi tidak boleh auto-login
        $this->assertGuest();

        // setelah isi kredensial di halaman login, tujuannya dashboard
        $this->post('/login', [
            'login' => 'uji.register@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->makeUser('administrator');
        $package = $this->makePackage();
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => '2026-11-01',
            'tanggal_pulang' => '2026-11-05',
            'kuota_kursi' => 10,
            'kursi_terisi' => 2,
            'status' => 'tersedia',
        ]);

        $pages = [
            '/admin/profile',
            '/admin/packages',
            '/admin/packages/create',
            '/admin/packages/'.$package->id,
            '/admin/packages/'.$package->id.'/edit',
            '/admin/schedules',
            '/admin/schedules/create',
            '/admin/schedules/'.$schedule->id,
            '/admin/schedules/'.$schedule->id.'/edit',
        ];

        foreach ($pages as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }
    }

    public function test_superadmin_pages_render(): void
    {
        $sa = $this->makeUser('superadmin');

        foreach (['/superadmin', '/superadmin/users', '/superadmin/users/create', '/superadmin/profile'] as $uri) {
            $this->actingAs($sa)->get($uri)->assertStatus(200);
        }

        $target = $this->makeUser('customer');
        $this->actingAs($sa)->get('/superadmin/users/'.$target->id.'/edit')->assertStatus(200);
    }

    public function test_api_endpoints(): void
    {
        $this->get('/api/csrf')->assertStatus(200)->assertJsonStructure(['token']);
        $this->get('/me')->assertStatus(200)->assertJsonStructure(['authenticated']);
        $this->get('/api/bookings')->assertStatus(200);
    }

    public function test_role_guard_blocks_wrong_role(): void
    {
        $customer = $this->makeUser('customer');
        $this->actingAs($customer)->get('/admin/packages')->assertStatus(403);
        $this->actingAs($customer)->get('/superadmin')->assertStatus(403);
    }
}
