<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use App\Notifications\DpReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Poin #5 — pesanan otomatis "selesai" setelah trip pulang.
 *
 * Dua jalur menuju status selesai:
 * - manual : admin menekan "Tandai Selesai" (route admin.bookings.selesai)
 * - otomatis : command booking:auto-complete tiap 00:05 (tanggal_pulang < hari ini)
 *
 * Keduanya hanya boleh menyentuh booking "disetujui" dan mengirim notifikasi
 * KIND_SELESAI tepat satu kali (anti-dobel).
 */
class BookingSelesaiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Booking "disetujui" pada jadwal yang pulang $daysFromNow hari lagi.
     * Negatif = trip sudah kembali.
     */
    private function makeApprovedBooking(int $daysFromNow, array $overrides = []): Booking
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Auto Complete',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => today()->addDays($daysFromNow - 3)->toDateString(),
            'tanggal_pulang' => today()->addDays($daysFromNow)->toDateString(),
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        return Booking::forceCreate(array_merge([
            'user_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'package_id' => $package->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 2,
            'total_harga' => 1000000,
            'status_pembayaran' => 'lunas',
            'bukti_transfer' => 'bookings/bukti.jpg',
            'nominal_bayar' => 1000000,
            'status_booking' => 'disetujui',
        ], $overrides));
    }

    private function runAutoComplete(): void
    {
        $this->artisan('booking:auto-complete')->assertSuccessful();
    }

    // ------------------------------------------------------------- otomatis

    public function test_finished_trip_becomes_selesai(): void
    {
        $booking = $this->makeApprovedBooking(-1); // pulang kemarin

        $this->runAutoComplete();

        $this->assertSame('selesai', $booking->fresh()->status_booking);
    }

    public function test_upcoming_trip_stays_disetujui(): void
    {
        $booking = $this->makeApprovedBooking(5); // masih 5 hari lagi

        $this->runAutoComplete();

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }

    public function test_trip_returning_today_is_not_completed_yet(): void
    {
        // pulang hari ini: baru selesai SETELAH harinya berlalu
        $booking = $this->makeApprovedBooking(0);

        $this->runAutoComplete();

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }

    public function test_other_statuses_are_untouched(): void
    {
        $pending = $this->makeApprovedBooking(-2, ['status_booking' => 'menunggu_verifikasi']);
        $rejected = $this->makeApprovedBooking(-2, ['status_booking' => 'ditolak']);
        $cancelled = $this->makeApprovedBooking(-2, ['status_booking' => 'dibatalkan']);
        $done = $this->makeApprovedBooking(-2, ['status_booking' => 'selesai']);

        $this->runAutoComplete();

        $this->assertSame('menunggu_verifikasi', $pending->fresh()->status_booking);
        $this->assertSame('ditolak', $rejected->fresh()->status_booking);
        $this->assertSame('dibatalkan', $cancelled->fresh()->status_booking);
        $this->assertSame('selesai', $done->fresh()->status_booking);
    }

    public function test_booking_without_schedule_is_skipped(): void
    {
        $booking = $this->makeApprovedBooking(-2, ['schedule_id' => null]);

        $this->runAutoComplete();

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }

    public function test_completed_trip_sends_selesai_notification_once(): void
    {
        $booking = $this->makeApprovedBooking(-1);

        $this->runAutoComplete();
        $this->runAutoComplete(); // dijalankan lagi keesokan hari -> tidak dobel

        $kinds = $booking->user->notifications()->get()->pluck('data.kind');
        $this->assertSame(1, $kinds->filter(fn ($kind) => $kind === 'selesai')->count());
        $this->assertSame($booking->id, $booking->user->notifications()->first()->data['booking_id']);
    }

    public function test_completed_trip_keeps_seats_taken(): void
    {
        $booking = $this->makeApprovedBooking(-1);
        // kuota dipaskan ke jumlah peserta supaya jadwal jadi "penuh"
        $booking->schedule->update(['kuota_kursi' => 2]);
        $booking->schedule->syncStatus();
        $this->assertSame('penuh', $booking->schedule->fresh()->status);

        $this->runAutoComplete();

        // "selesai" masih menahan kursi -> status jadwal tidak berubah
        $this->assertSame('penuh', $booking->schedule->fresh()->status);
    }

    // --------------------------------------------------------------- manual

    public function test_admin_can_mark_approved_booking_as_selesai(): void
    {
        $booking = $this->makeApprovedBooking(5); // belum waktunya, tapi admin tandai manual
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.bookings.selesai', $booking))
            ->assertRedirect(route('admin.bookings.index'))
            ->assertSessionHas('success');

        $this->assertSame('selesai', $booking->fresh()->status_booking);

        $this->assertSame(
            1,
            $booking->user->notifications()
                ->where('data->kind', DpReminderNotification::KIND_SELESAI)
                ->count()
        );
    }

    public function test_mark_selesai_is_rejected_for_non_approved_booking(): void
    {
        $booking = $this->makeApprovedBooking(-1, ['status_booking' => 'menunggu_verifikasi']);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.bookings.selesai', $booking))
            ->assertSessionHas('error');

        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status_booking);
        $this->assertSame(0, $booking->user->notifications()->count());
    }

    public function test_customer_cannot_mark_booking_selesai(): void
    {
        $booking = $this->makeApprovedBooking(-1);

        $this->actingAs($booking->user)
            ->put(route('admin.bookings.selesai', $booking))
            ->assertForbidden();

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }
}
