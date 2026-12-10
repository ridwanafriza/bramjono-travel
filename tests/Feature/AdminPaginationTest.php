<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pagination daftar data panel admin/superadmin — maksimal 10 baris per
 * halaman (lihat Controller::PER_PAGE) dengan tombol sebelumnya/berikutnya
 * di bawah tabel, plus tombol halaman yang mempertahankan filter aktif.
 */
class AdminPaginationTest extends TestCase
{
    use RefreshDatabase;

    /** Buat $jumlah pemesanan berurutan (BRM-00001 ... BRM-000NN). */
    private function makeBookings(int $jumlah): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Pagination',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDays(3)->toDateString(),
            'kuota_kursi' => 100,
            'status' => 'tersedia',
        ]);

        for ($i = 1; $i <= $jumlah; $i++) {
            Booking::forceCreate([
                'user_id' => $customer->id,
                'schedule_id' => $schedule->id,
                'package_id' => $package->id,
                'nama_pemesan' => 'Peserta Pagination '.$i,
                'no_hp_pemesan' => '081234567890',
                'email_pemesan' => 'uji'.$i.'@example.com',
                'jumlah_peserta' => 1,
                'total_harga' => 500000,
                'status_pembayaran' => 'lunas',
                'nominal_bayar' => 500000,
                'status_booking' => 'disetujui',
            ]);
        }
    }

    public function test_booking_list_shows_max_ten_rows_with_navigation(): void
    {
        $this->makeBookings(11);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            // hanya 10 baris di halaman pertama dari 11 data
            ->assertSee('Menampilkan 1–10 dari 11 data')
            ->assertSee('page=2', false)
            ->assertSee('BRM-00011')
            ->assertDontSee('BRM-00001');
    }

    public function test_booking_list_second_page_shows_the_rest(): void
    {
        $this->makeBookings(11);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Menampilkan 11–11 dari 11 data')
            ->assertSee('BRM-00001')
            ->assertDontSee('BRM-00011');
    }

    // ===== 3 test laporan NONAKTIF (fitur laporan dimatikan sementara, Des 2026) =====
    // Jangan dihapus — aktifkan kembali bersama route admin.reports.* di routes/web.php.
    //
    // public function test_report_list_is_paginated_at_ten_rows(): void
    // {
    //     $this->makeBookings(11);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $this->actingAs($admin)
    //         ->get(route('admin.reports.index'))
    //         ->assertOk()
    //         ->assertSee('Menampilkan 1–10 dari 11 data')
    //         ->assertSee('page=2', false);
    // }
    //
    // public function test_report_summary_counts_all_rows_not_just_the_page(): void
    // {
    //     $this->makeBookings(11);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     // ringkasan tetap menghitung 11 data, walau tabel hanya menampilkan 10
    //     $this->actingAs($admin)
    //         ->get(route('admin.reports.index'))
    //         ->assertOk()
    //         ->assertSee('Jumlah Pesanan')
    //         ->assertSee('>11<', false);
    // }
    //
    // public function test_page_link_keeps_active_filter(): void
    // {
    //     $this->makeBookings(11);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $this->actingAs($admin)
    //         ->get(route('admin.reports.index', ['status' => 'disetujui']))
    //         ->assertOk()
    //         ->assertSee('status=disetujui&amp;page=2', false);
    // }

    public function test_package_list_shows_max_ten_rows(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            TravelPackage::create([
                'nama_paket' => 'Paket Nomor '.$i,
                'kategori' => 'open_trip',
                'harga_per_orang' => 100000,
                'is_active' => true,
            ]);
        }

        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Menampilkan 1–10 dari 11 data')
            ->assertSee('page=2', false);
    }

    public function test_list_without_enough_rows_hides_navigation(): void
    {
        $this->makeBookings(3);
        $admin = User::factory()->create(['role' => 'administrator']);

        // data belum lebih dari 10 -> tidak perlu tombol halaman
        $this->actingAs($admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertDontSee('page=2', false);
    }

    public function test_package_detail_shows_max_ten_schedules_with_navigation(): void
    {
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Detail Jadwal',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 11; $i++) {
            Schedule::create([
                'package_id' => $package->id,
                'tanggal_berangkat' => now()->addDays($i)->toDateString(),
                'tanggal_pulang' => now()->addDays($i + 3)->toDateString(),
                'kuota_kursi' => 10,
                'status' => 'tersedia',
            ]);
        }

        $admin = User::factory()->create(['role' => 'administrator']);

        // urut tanggal naik: halaman 1 memuat jadwal hari ke-1..10
        // (pakai tanggal PULANG jadwal ke-11 = +14 hari sebagai penanda
        // halaman 2, karena tanggal berangkatnya bisa bentrok dgn pulang
        // jadwal lain di halaman 1)
        $this->actingAs($admin)
            ->get(route('admin.packages.show', $package))
            ->assertOk()
            ->assertSee('Menampilkan 1–10 dari 11 data')
            ->assertSee('page=2', false)
            ->assertSee(now()->addDays(1)->format('d M Y'))
            ->assertDontSee(now()->addDays(14)->format('d M Y'));

        // halaman 2 menyisakan jadwal ke-11
        $this->actingAs($admin)
            ->get(route('admin.packages.show', $package).'?page=2')
            ->assertOk()
            ->assertSee('Menampilkan 11–11 dari 11 data')
            ->assertSee(now()->addDays(11)->format('d M Y'));
    }

    public function test_vehicle_detail_shows_total_packages_with_navigation(): void
    {
        $vehicle = Vehicle::create([
            'nama' => 'Armada Uji Pagination',
            'tipe' => 'Hiace',
            'kapasitas' => 15,
        ]);

        for ($i = 1; $i <= 11; $i++) {
            TravelPackage::create([
                'nama_paket' => 'Paket Armada '.$i,
                'kategori' => 'open_trip',
                'harga_per_orang' => 100000,
                'vehicle_id' => $vehicle->id,
                'is_active' => true,
            ]);
        }

        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->get(route('admin.vehicles.show', $vehicle))
            ->assertOk()
            // header memakai total SELURUH paket, bukan jumlah halaman aktif
            ->assertSee('11 paket')
            ->assertSee('Menampilkan 1–10 dari 11 data')
            ->assertSee('page=2', false);
    }

    public function test_notification_list_is_paginated_at_ten(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        for ($i = 1; $i <= 11; $i++) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\DpReminderNotification',
                'data' => [
                    'kind' => 'h3',
                    'title' => 'Notifikasi Uji '.$i,
                    'message' => 'Pesan notifikasi nomor '.$i,
                ],
            ]);
        }

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Menampilkan 1–10 dari 11 data')
            ->assertSee('page=2', false);

        $this->actingAs($user)
            ->get(route('notifications.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Menampilkan 11–11 dari 11 data');
    }
}
