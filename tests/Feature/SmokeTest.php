<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use App\Models\Vehicle;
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

        foreach (['/', '/paket', '/open-trip', '/paket-travel', '/custom-travel', '/carter', '/login', '/register'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        // lupa-password NONAKTIF (audit keamanan Des 2026) — lihat routes/web.php
        $this->get('/forgot-password')->assertNotFound();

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

        // role hasil registrasi harus 'customer' (tidak bisa lewat input/role mass-assignment)
        $this->assertSame('customer', User::where('email', 'uji.register@example.com')->first()->role);

        // setelah isi kredensial di halaman login, customer langsung ke beranda
        $this->post('/login', [
            'login' => 'uji.register@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect('/');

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
            'status' => 'tersedia',
        ]);
        $vehicle = Vehicle::create([
            'nama' => 'Hiace Uji',
            'tipe' => 'Hiace',
            'kapasitas' => 14,
        ]);

        $pages = [
            '/admin',
            '/admin/profile',
            '/admin/packages',
            '/admin/packages/create',
            '/admin/packages/'.$package->id,
            '/admin/packages/'.$package->id.'/edit',
            '/admin/schedules',
            '/admin/schedules/create',
            '/admin/schedules/'.$schedule->id,
            '/admin/schedules/'.$schedule->id.'/edit',
            '/admin/vehicles',
            '/admin/vehicles/'.$vehicle->id,
        ];

        foreach ($pages as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }

        // tombol Lihat di tiap tabel harus membuka modal detail baris itu
        $this->actingAs($admin)->get('/admin/packages')->assertSee('package-detail-'.$package->id);
        $this->actingAs($admin)->get('/admin/schedules')->assertSee('schedule-detail-'.$schedule->id);
        $this->actingAs($admin)->get('/admin/vehicles')->assertSee('vehicle-detail-'.$vehicle->id);
    }

    public function test_superadmin_pages_render(): void
    {
        $sa = $this->makeUser('superadmin');

        foreach (['/superadmin', '/superadmin/users', '/superadmin/users/create', '/superadmin/profile'] as $uri) {
            $this->actingAs($sa)->get($uri)->assertStatus(200);
        }

        $admin = $this->makeUser('administrator');
        $this->actingAs($sa)->get('/superadmin/users/'.$admin->id.'/edit')->assertStatus(200);

        $target = $this->makeUser('customer');
        $this->actingAs($sa)->get('/superadmin/users/'.$target->id)->assertStatus(200);

        // tombol Lihat di tabel pengguna membuka modal detail baris itu
        $this->actingAs($sa)->get('/superadmin/users')->assertSee('user-detail-'.$target->id);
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
