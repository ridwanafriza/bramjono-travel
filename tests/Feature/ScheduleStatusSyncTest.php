<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Poin #3 — status jadwal ikut kenyataan (tersedia / hampir_penuh / penuh).
 *
 * Yang diuji:
 * - Schedule::syncStatus() sendiri (termasuk ambang 20% & status manual admin)
 * - pemanggilan otomatis: booking masuk, admin batalkan, admin tolak
 * - command harian schedule:sync-status sebagai jaring pengaman
 */
class ScheduleStatusSyncTest extends TestCase
{
    use RefreshDatabase;

    private function makePackage(): TravelPackage
    {
        return TravelPackage::create([
            'nama_paket' => 'Paket Uji Status Jadwal',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);
    }

    private function makeSchedule(TravelPackage $package, int $kuota = 10): Schedule
    {
        return Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDays(3)->toDateString(),
            'kuota_kursi' => $kuota,
            'status' => 'tersedia',
        ]);
    }

    private function makeBooking(Schedule $schedule, int $jumlah, array $overrides = []): Booking
    {
        $customer = User::factory()->create(['role' => 'customer']);

        return Booking::forceCreate(array_merge([
            'user_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'package_id' => $schedule->package_id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => $jumlah,
            'total_harga' => 500000 * $jumlah,
            'status_pembayaran' => 'lunas',
            'bukti_transfer' => 'bookings/bukti.jpg',
            'nominal_bayar' => 500000 * $jumlah,
            'status_booking' => 'disetujui',
        ], $overrides));
    }

    // ------------------------------------------------------------- unit model

    public function test_sync_status_marks_schedule_penuh_when_no_seats_left(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);
        $this->makeBooking($schedule, 10);

        $this->assertTrue($schedule->syncStatus());
        $this->assertSame('penuh', $schedule->fresh()->status);
    }

    public function test_sync_status_marks_hampir_penuh_at_twenty_percent_left(): void
    {
        // kuota 10 -> ambang hampir penuh = ceil(10 * 0.2) = 2 kursi
        $hampir = $this->makeSchedule($this->makePackage(), 10);
        $this->makeBooking($hampir, 8); // sisa 2 -> hampir_penuh

        $this->assertTrue($hampir->syncStatus());
        $this->assertSame('hampir_penuh', $hampir->fresh()->status);

        // sisa 3 kursi (lebih dari 20%) -> masih tersedia
        $aman = $this->makeSchedule($this->makePackage(), 10);
        $this->makeBooking($aman, 7);

        $this->assertFalse($aman->syncStatus());
        $this->assertSame('tersedia', $aman->fresh()->status);
    }

    public function test_sync_status_returns_false_when_nothing_changes(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);

        $this->assertFalse($schedule->syncStatus());
        $this->assertSame('tersedia', $schedule->fresh()->status);
    }

    public function test_sync_status_never_touches_manually_cancelled_schedule(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);
        $schedule->update(['status' => 'dibatalkan']);
        $this->makeBooking($schedule, 10); // penuh, tapi admin sudah membatalkan

        $this->assertFalse($schedule->syncStatus());
        $this->assertSame('dibatalkan', $schedule->fresh()->status);
    }

    // ------------------------------------------------- pemanggilan otomatis

    public function test_booking_store_updates_schedule_status(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package, 10);

        $this->actingAs($customer)->post(route('booking.store'), [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => 'Penulis Uji',
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => 'uji@example.com',
            'jumlah_peserta' => 8, // sisa 2 = 20% kuota
            'payment_method' => 'full',
            'nominal_bayar' => 4000000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
        ])->assertRedirect(route('booking.history'))->assertSessionHasNoErrors();

        $this->assertSame('hampir_penuh', $schedule->fresh()->status);
    }

    public function test_admin_cancellation_frees_seat_and_reopens_schedule(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);
        $booking = $this->makeBooking($schedule, 10); // 10/10 -> penuh
        $schedule->syncStatus();
        $this->assertSame('penuh', $schedule->fresh()->status);

        // revisi: pembatalan hanya oleh admin (route customer dihapus)
        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)
            ->put(route('admin.bookings.batal', $booking), ['alasan' => 'Customer minta batal.'])
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $booking->fresh()->status_booking);
        $this->assertSame('tersedia', $schedule->fresh()->status);
    }

    public function test_admin_rejection_frees_seat_and_reopens_schedule(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);
        $booking = $this->makeBooking($schedule, 10, ['status_booking' => 'menunggu_verifikasi']);
        $schedule->syncStatus();
        $this->assertSame('penuh', $schedule->fresh()->status);

        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)->put(route('admin.bookings.reject', $booking), [
            'alasan' => 'Bukti transfer tidak jelas.',
        ])->assertRedirect(route('admin.bookings.index'));

        $this->assertSame('ditolak', $booking->fresh()->status_booking);
        $this->assertSame('tersedia', $schedule->fresh()->status);
    }

    // ------------------------------------------------------------ jaring pengaman

    public function test_sync_status_command_fixes_drifted_status(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);
        $this->makeBooking($schedule, 10); // seharusnya penuh

        // status "disalahkan" langsung di DB (mis. lewat phpMyAdmin)
        Schedule::whereKey($schedule->id)->update(['status' => 'tersedia']);

        $this->artisan('schedule:sync-status')->assertSuccessful();

        $this->assertSame('penuh', $schedule->fresh()->status);
    }

    public function test_sync_status_command_leaves_cancelled_schedule_alone(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);
        $this->makeBooking($schedule, 10);
        $schedule->update(['status' => 'dibatalkan']);

        $this->artisan('schedule:sync-status')->assertSuccessful();

        $this->assertSame('dibatalkan', $schedule->fresh()->status);
    }

    public function test_sync_status_command_reports_zero_changes_when_already_correct(): void
    {
        $schedule = $this->makeSchedule($this->makePackage(), 10);
        $this->makeBooking($schedule, 4);
        $schedule->syncStatus();

        $this->artisan('schedule:sync-status')
            ->expectsOutputToContain('1 diperiksa, 0 diubah.')
            ->assertSuccessful();

        $this->assertSame('tersedia', $schedule->fresh()->status);
    }
}
