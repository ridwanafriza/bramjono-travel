<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use App\Notifications\DpReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Revisi pembatalan: HANYA admin/superadmin yang boleh membatalkan
 * pesanan.
 *
 * - tombol "Batalkan" di riwayat customer dihapus + route booking.cancel
 *   dibuang (endpoint lama jadi 404)
 * - admin memakai admin.bookings.batal: alasan WAJIB, status harus
 *   menunggu_verifikasi/disetujui, kursi kembali ke kuota, customer
 *   dapat notifikasi KIND_BATAL
 */
class BookingCancellationTest extends TestCase
{
    use RefreshDatabase;

    /** Booking disetujui pada jadwal berkapasitas $kuota. */
    private function makeBooking(array $overrides = [], int $kuota = 10, int $peserta = 2): Booking
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Pembatalan',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDays(3)->toDateString(),
            'kuota_kursi' => $kuota,
            'status' => 'tersedia',
        ]);

        return Booking::forceCreate(array_merge([
            'user_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'package_id' => $package->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => $peserta,
            'total_harga' => 500000 * $peserta,
            'status_pembayaran' => 'lunas',
            'bukti_transfer' => 'bookings/bukti.jpg',
            'nominal_bayar' => 500000 * $peserta,
            'status_booking' => 'disetujui',
        ], $overrides));
    }

    // ------------------------------------------------- sisi customer (hapus)

    public function test_customer_cancel_route_is_removed(): void
    {
        $booking = $this->makeBooking();

        $this->assertFalse(Route::has('booking.cancel'));

        // endpoint lama sekarang 404 — bukan 403, karena route-nya tidak ada
        $this->actingAs($booking->user)
            ->put('/pesanan/'.$booking->id.'/batal')
            ->assertNotFound();

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }

    public function test_history_page_has_no_cancel_button(): void
    {
        $booking = $this->makeBooking(['status_booking' => 'menunggu_verifikasi']);

        $this->actingAs($booking->user)
            ->get(route('booking.history'))
            ->assertOk()
            ->assertDontSee('data-confirm="Yakin batalkan pesanan')
            ->assertDontSee('/pesanan/'.$booking->id.'/batal', false);
    }

    // ------------------------------------------------------ sisi admin (baru)

    public function test_admin_can_cancel_booking_with_reason(): void
    {
        $booking = $this->makeBooking(['status_booking' => 'menunggu_verifikasi']);
        $booking->schedule->syncStatus();
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.bookings.batal', $booking), ['alasan' => 'Customer menghubungi admin, minta batal.'])
            ->assertRedirect(route('admin.bookings.index'))
            ->assertSessionHas('success');

        $fresh = $booking->fresh();
        $this->assertSame('dibatalkan', $fresh->status_booking);
        $this->assertSame('Customer menghubungi admin, minta batal.', $fresh->alasan_penolakan);

        // customer dapat notifikasi KIND_BATAL tepat satu kali
        $this->assertSame(
            1,
            $booking->user->notifications()
                ->where('data->kind', DpReminderNotification::KIND_BATAL)
                ->count()
        );

        // alasan tampil ke customer sebagai "Alasan pembatalan"
        $this->actingAs($booking->user)
            ->get(route('booking.history'))
            ->assertSee('Alasan pembatalan')
            ->assertSee('Customer menghubungi admin, minta batal.');
    }

    public function test_admin_cancellation_frees_seats(): void
    {
        // 5 peserta pada kuota 5 -> penuh
        $booking = $this->makeBooking([], 5, 5);
        $booking->schedule->syncStatus();
        $this->assertSame('penuh', $booking->schedule->fresh()->status);

        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)
            ->put(route('admin.bookings.batal', $booking), ['alasan' => 'Jadwal berubah.'])
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $booking->fresh()->status_booking);
        $this->assertSame('tersedia', $booking->schedule->fresh()->status);
    }

    public function test_admin_cancel_requires_reason(): void
    {
        $booking = $this->makeBooking();
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.bookings.batal', $booking), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
        $this->assertSame(0, $booking->user->notifications()->count());
    }

    public function test_admin_cannot_cancel_finished_rejected_or_cancelled_booking(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        foreach (['selesai', 'ditolak', 'dibatalkan'] as $status) {
            $booking = $this->makeBooking(['status_booking' => $status]);

            $this->actingAs($admin)
                ->put(route('admin.bookings.batal', $booking), ['alasan' => 'Mau coba batalkan.'])
                ->assertSessionHas('error');

            $this->assertSame($status, $booking->fresh()->status_booking, "status {$status} seharusnya tidak berubah");
            $this->assertSame(0, $booking->user->notifications()->count());
        }
    }

    public function test_customer_cannot_use_admin_cancel_route(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($booking->user)
            ->put(route('admin.bookings.batal', $booking), ['alasan' => 'Saya batalkan sendiri.'])
            ->assertForbidden();

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }

    public function test_superadmin_can_cancel_booking(): void
    {
        $booking = $this->makeBooking();
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->put(route('admin.bookings.batal', $booking), ['alasan' => 'Disesuaikan kebijakan superadmin.'])
            ->assertRedirect(route('admin.bookings.index'))
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $booking->fresh()->status_booking);
    }

    public function test_detail_page_shows_cancel_form_only_when_allowed(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $aktif = $this->makeBooking(); // disetujui
        $this->actingAs($admin)
            ->get(route('admin.bookings.detail', $aktif))
            ->assertOk()
            ->assertSee('Alasan Pembatalan')
            ->assertSee('Batalkan Pesanan');

        $selesai = $this->makeBooking(['status_booking' => 'selesai']);
        $this->actingAs($admin)
            ->get(route('admin.bookings.detail', $selesai))
            ->assertOk()
            ->assertDontSee('Alasan Pembatalan');
    }
}
