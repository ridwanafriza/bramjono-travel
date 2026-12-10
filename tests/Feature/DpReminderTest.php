<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pelunasan;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use App\Notifications\DpReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Uji command booking:remind-dp — pengingat pelunasan DP
 * (H-3 & H-2) dan pembatalan otomatis / hangus (H-1).
 */
class DpReminderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Booking DP 50% (Rp 500.000 dari Rp 1.000.000) yang sudah disetujui,
     * dengan jadwal keberangkatan $daysFromNow hari lagi.
     */
    private function makeDpBooking(int $daysFromNow, array $overrides = []): Booking
    {
        $customer = User::factory()->create();
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Reminder DP',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => today()->addDays($daysFromNow)->toDateString(),
            'tanggal_pulang' => today()->addDays($daysFromNow + 1)->toDateString(),
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        return Booking::forceCreate(array_merge([
            'user_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => $customer->phone,
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 2,
            'total_harga' => 1000000,
            'status_pembayaran' => 'dp',
            'bukti_transfer' => 'bookings/bukti-dp.jpg',
            'nominal_bayar' => 500000,
            'status_booking' => 'disetujui',
        ], $overrides));
    }

    private function runCommand(): void
    {
        $this->artisan('booking:remind-dp')->assertSuccessful();
    }

    public function test_reminder_h3_sent_three_days_before(): void
    {
        $booking = $this->makeDpBooking(3);

        $this->runCommand();

        $notifications = $booking->user->notifications()->get();
        $this->assertCount(1, $notifications);
        $this->assertSame('h3', $notifications->first()->data['kind']);
        $this->assertStringContainsString('H-3', $notifications->first()->data['title']);
        $this->assertSame($booking->id, $notifications->first()->data['booking_id']);
    }

    public function test_reminder_h2_sent_next_day_and_never_duplicated(): void
    {
        $booking = $this->makeDpBooking(3);

        $this->runCommand(); // H-3
        $this->runCommand(); // jalan lagi di hari yang sama -> tidak dobel
        $this->assertCount(1, $booking->user->notifications()->get());

        // jadwal bergeser jadi H-2 (simulasi hari berganti)
        $booking->schedule->update(['tanggal_berangkat' => today()->addDays(2)->toDateString()]);

        $this->runCommand();
        $this->runCommand(); // tidak dobel

        $kinds = $booking->user->notifications()->get()->pluck('data.kind')->sort()->values();
        $this->assertSame(['h2', 'h3'], $kinds->all());
    }

    public function test_reminder_uses_mail_and_database_channels(): void
    {
        Notification::fake();
        $booking = $this->makeDpBooking(2);

        $this->runCommand();

        Notification::assertSentTo(
            $booking->user,
            DpReminderNotification::class,
            fn (DpReminderNotification $notification, array $channels): bool => in_array('mail', $channels, true) && in_array('database', $channels, true)
        );
    }

    public function test_no_reminder_when_departure_is_still_far(): void
    {
        $booking = $this->makeDpBooking(6);

        $this->runCommand();

        $this->assertCount(0, $booking->user->notifications()->get());
        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }

    public function test_booking_is_hangus_at_h1_with_seat_released_and_notifications(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $booking = $this->makeDpBooking(1);

        // kursi masih ditahan sebelum hangus
        $this->assertSame(2, $booking->schedule->hitungKursiTerisi());

        $this->runCommand();

        $fresh = $booking->fresh();
        $this->assertSame('dibatalkan', $fresh->status_booking);
        $this->assertStringContainsString('H-2', (string) $fresh->alasan_penolakan);

        // kursi otomatis kembali ke kuota (dihitung ulang dari booking aktif)
        $this->assertSame(0, $booking->schedule->fresh()->hitungKursiTerisi());

        // customer dikabari
        $customerKinds = $booking->user->notifications()->get()->pluck('data.kind');
        $this->assertContains('hangus', $customerKinds->all());

        // admin dikabari lewat bell
        $this->assertGreaterThan(0, $admin->fresh()->notifications()->count());
        $this->assertSame(
            'hangus_admin',
            $admin->fresh()->notifications()->first()->data['kind']
        );
    }

    public function test_hangus_is_not_duplicated_on_later_runs(): void
    {
        $booking = $this->makeDpBooking(1);

        $this->runCommand();
        $this->runCommand();

        $this->assertSame('dibatalkan', $booking->fresh()->status_booking);
        $this->assertSame(1, $booking->user->notifications()->count());
    }

    public function test_lunas_booking_is_never_reminded_or_hangus(): void
    {
        $booking = $this->makeDpBooking(1, [
            'status_pembayaran' => 'lunas',
            'nominal_bayar' => 1000000,
        ]);

        $this->runCommand();

        $this->assertCount(0, $booking->user->notifications()->get());
        $this->assertSame('disetujui', $booking->fresh()->status_booking);
        $this->assertSame('lunas', $booking->fresh()->status_pembayaran);
    }

    public function test_dp_paid_in_full_is_marked_lunas_not_hangus(): void
    {
        // Data lama: metode DP tapi nominalnya sudah menutup total.
        $booking = $this->makeDpBooking(1, ['nominal_bayar' => 1000000]);

        $this->runCommand();

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
        $this->assertSame('lunas', $booking->fresh()->status_pembayaran);
        $this->assertCount(0, $booking->user->notifications()->get());
    }

    public function test_unverified_booking_is_not_hangus(): void
    {
        $booking = $this->makeDpBooking(1, ['status_booking' => 'menunggu_verifikasi']);

        $this->runCommand();

        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status_booking);
        $this->assertCount(0, $booking->user->notifications()->get());
    }

    public function test_pending_pelunasan_blocks_hangus_until_admin_verifies(): void
    {
        $booking = $this->makeDpBooking(1);
        Pelunasan::forceCreate([
            'booking_id' => $booking->id,
            'nominal_bayar' => 500000,
            'bukti_transfer' => 'bookings/bukti-pelunasan.jpg',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->runCommand();

        // bukti sudah diunggah -> jangan hangus, biar admin yang putuskan
        $this->assertSame('disetujui', $booking->fresh()->status_booking);
        $this->assertCount(0, $booking->user->notifications()->get());
    }

    public function test_unverified_booking_older_than_three_days_is_cancelled(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $booking = $this->makeDpBooking(30, ['status_booking' => 'menunggu_verifikasi']);
        $booking->forceFill(['created_at' => now()->subDays(4)])->save();

        // kursi ditahan sebelum dibatalkan
        $this->assertSame(2, $booking->schedule->hitungKursiTerisi());

        $this->runCommand();

        $fresh = $booking->fresh();
        $this->assertSame('dibatalkan', $fresh->status_booking);
        $this->assertStringContainsString('tidak diverifikasi', (string) $fresh->alasan_penolakan);

        // kursi kembali ke kuota
        $this->assertSame(0, $booking->schedule->fresh()->hitungKursiTerisi());

        $customerKinds = $booking->user->notifications()->get()->pluck('data.kind');
        $this->assertContains('kedaluwarsa', $customerKinds->all());

        $this->assertSame('kedaluwarsa_admin', $admin->fresh()->notifications()->first()->data['kind']);
    }

    public function test_fresh_unverified_booking_is_not_cancelled(): void
    {
        $booking = $this->makeDpBooking(30, ['status_booking' => 'menunggu_verifikasi']);

        $this->runCommand();

        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status_booking);
        $this->assertCount(0, $booking->user->notifications()->get());
    }

    public function test_rejected_pelunasan_gets_hangus_on_next_run(): void
    {
        $booking = $this->makeDpBooking(1);
        Pelunasan::forceCreate([
            'booking_id' => $booking->id,
            'nominal_bayar' => 500000,
            'bukti_transfer' => 'bookings/bukti-pelunasan.jpg',
            'status' => 'ditolak',
            'alasan_penolakan' => 'Bukti tidak jelas.',
        ]);

        $this->runCommand();

        $this->assertSame('dibatalkan', $booking->fresh()->status_booking);
    }
}
