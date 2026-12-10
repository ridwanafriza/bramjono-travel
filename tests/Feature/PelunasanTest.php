<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pelunasan;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji fitur pelunasan sisa DP: form customer + verifikasi admin.
 */
class PelunasanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function makeDpBooking(int $daysFromNow = 7, array $overrides = []): Booking
    {
        $customer = User::factory()->create();
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Pelunasan',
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

    private function makePelunasan(Booking $booking, array $overrides = []): Pelunasan
    {
        return Pelunasan::forceCreate(array_merge([
            'booking_id' => $booking->id,
            'nominal_bayar' => 500000,
            'bukti_transfer' => 'bookings/bukti-pelunasan.jpg',
            'status' => 'menunggu_verifikasi',
        ], $overrides));
    }

    private function uploadBukti(int $nominal = 500000): array
    {
        return [
            'bukti_transfer' => UploadedFile::fake()->create('bukti-pelunasan.jpg', 100, 'image/jpeg'),
            'nominal_bayar' => $nominal,
        ];
    }

    // ---------- customer ----------

    public function test_pelunasan_page_shows_sisa_and_deadline(): void
    {
        $booking = $this->makeDpBooking(7);

        $this->actingAs($booking->user)
            ->get(route('booking.payRemaining', $booking))
            ->assertOk()
            ->assertSee('500.000')      // sisa pelunasan
            ->assertSee('H-2');         // info deadline
    }

    public function test_customer_can_submit_pelunasan_proof(): void
    {
        $booking = $this->makeDpBooking(7);

        $this->actingAs($booking->user)
            ->post(route('booking.payRemaining.store', $booking), $this->uploadBukti())
            ->assertRedirect(route('booking.history'))
            ->assertSessionHas('success');

        $pelunasan = Pelunasan::where('booking_id', $booking->id)->first();
        $this->assertNotNull($pelunasan);
        $this->assertSame('menunggu_verifikasi', $pelunasan->status);
        $this->assertSame(500000.0, (float) $pelunasan->nominal_bayar);
        Storage::disk('local')->assertExists($pelunasan->bukti_transfer);

        // status booking tetap 'dp' sampai admin verifikasi
        $this->assertSame('dp', $booking->fresh()->status_pembayaran);
        $this->assertSame('disetujui', $booking->fresh()->status_booking);
    }

    public function test_cannot_submit_twice_while_pending(): void
    {
        $booking = $this->makeDpBooking(7);
        $this->makePelunasan($booking);

        $this->actingAs($booking->user)
            ->from(route('booking.payRemaining', $booking))
            ->post(route('booking.payRemaining.store', $booking), $this->uploadBukti())
            ->assertRedirect(route('booking.payRemaining', $booking))
            ->assertSessionHas('error');

        $this->assertSame(1, Pelunasan::where('booking_id', $booking->id)->count());
    }

    public function test_nominal_below_sisa_is_rejected(): void
    {
        $booking = $this->makeDpBooking(7);

        $this->actingAs($booking->user)
            ->post(route('booking.payRemaining.store', $booking), $this->uploadBukti(100000))
            ->assertSessionHasErrors('nominal_bayar');

        $this->assertSame(0, Pelunasan::where('booking_id', $booking->id)->count());
    }

    public function test_other_customer_cannot_open_or_pay(): void
    {
        $booking = $this->makeDpBooking(7);
        $other = User::factory()->create();

        $this->actingAs($other)
            ->get(route('booking.payRemaining', $booking))
            ->assertForbidden();

        $this->actingAs($other)
            ->post(route('booking.payRemaining.store', $booking), $this->uploadBukti())
            ->assertForbidden();

        $this->assertSame(0, Pelunasan::where('booking_id', $booking->id)->count());
    }

    public function test_cannot_pay_after_deadline_h2(): void
    {
        // H-1 = batas sudah lewat
        $booking = $this->makeDpBooking(1);

        $this->actingAs($booking->user)
            ->get(route('booking.payRemaining', $booking))
            ->assertRedirect(route('booking.history'))
            ->assertSessionHas('error');

        $this->actingAs($booking->user)
            ->post(route('booking.payRemaining.store', $booking), $this->uploadBukti())
            ->assertSessionHas('error');

        $this->assertSame(0, Pelunasan::where('booking_id', $booking->id)->count());
    }

    public function test_lunasi_button_only_shown_for_active_dp_bookings(): void
    {
        $dpBooking = $this->makeDpBooking(7);
        $lunasBooking = $this->makeDpBooking(7, [
            'status_pembayaran' => 'lunas',
            'nominal_bayar' => 1000000,
        ]);

        $this->actingAs($dpBooking->user)
            ->get(route('booking.history'))
            ->assertOk()
            ->assertSee('Lunasi Rp 500.000');

        $this->actingAs($lunasBooking->user)
            ->get(route('booking.history'))
            ->assertOk()
            ->assertDontSee('Lunasi Rp');
    }

    // ---------- admin ----------

    public function test_admin_and_superadmin_use_confirmation_modal_for_pelunasan(): void
    {
        $booking = $this->makeDpBooking(7);
        $this->makePelunasan($booking);

        foreach (['administrator', 'superadmin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('admin.bookings.detail', $booking))->assertOk()
                ->assertSee('id="modal-confirm"', false)
                ->assertSee('data-confirm-label="Ya, Verifikasi Pelunasan"', false)
                ->assertSee('data-confirm-label="Ya, Tolak Pelunasan"', false)
                ->assertDontSee('onsubmit="return confirm(', false);
        }
    }

    public function test_admin_verify_pelunasan_makes_booking_lunas(): void
    {
        $booking = $this->makeDpBooking(7);
        $pelunasan = $this->makePelunasan($booking);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.pelunasan.verify', $pelunasan))
            ->assertRedirect(route('admin.bookings.detail', $booking))
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $pelunasan->fresh()->status);
        $this->assertSame('lunas', $booking->fresh()->status_pembayaran);
        $this->assertSame(1000000.0, (float) $booking->fresh()->nominal_bayar);

        // customer dikabari (bell + email)
        $kinds = $booking->user->notifications()->get()->pluck('data.kind');
        $this->assertContains('lunas', $kinds->all());
    }

    public function test_admin_can_verify_pelunasan_after_trip_is_selesai(): void
    {
        // Bukti masuk sebelum/sesudah tanggal pulang: trip sudah "selesai"
        // tetapi pembayaran tetap harus bisa dicatat admin.
        $booking = $this->makeDpBooking(7, ['status_booking' => 'selesai']);
        $pelunasan = $this->makePelunasan($booking);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.pelunasan.verify', $pelunasan))
            ->assertRedirect(route('admin.bookings.detail', $booking))
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $pelunasan->fresh()->status);
        $this->assertSame('lunas', $booking->fresh()->status_pembayaran);
        $this->assertSame('selesai', $booking->fresh()->status_booking);
    }

    public function test_admin_cannot_verify_insufficient_pelunasan(): void
    {
        $booking = $this->makeDpBooking(7);
        $pelunasan = $this->makePelunasan($booking, ['nominal_bayar' => 300000]);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->from(route('admin.bookings.detail', $booking))
            ->put(route('admin.pelunasan.verify', $pelunasan))
            ->assertRedirect(route('admin.bookings.detail', $booking))
            ->assertSessionHas('error');

        $this->assertSame('menunggu_verifikasi', $pelunasan->fresh()->status);
        $this->assertSame('dp', $booking->fresh()->status_pembayaran);
    }

    public function test_admin_reject_pelunasan_with_reason(): void
    {
        $booking = $this->makeDpBooking(7);
        $pelunasan = $this->makePelunasan($booking);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.pelunasan.reject', $pelunasan), ['alasan' => 'Bukti tidak terbaca.'])
            ->assertRedirect(route('admin.bookings.detail', $booking))
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $pelunasan->fresh()->status);
        $this->assertSame('Bukti tidak terbaca.', $pelunasan->fresh()->alasan_penolakan);

        // booking tetap DP — customer masih boleh upload bukti baru
        $this->assertSame('dp', $booking->fresh()->status_pembayaran);

        $kinds = $booking->user->notifications()->get()->pluck('data.kind');
        $this->assertContains('pelunasan_ditolak', $kinds->all());

        // customer boleh submit ulang setelah ditolak
        $this->actingAs($booking->user)
            ->post(route('booking.payRemaining.store', $booking), $this->uploadBukti())
            ->assertSessionHas('success');
        $this->assertSame(2, Pelunasan::where('booking_id', $booking->id)->count());
    }

    public function test_reject_requires_a_reason(): void
    {
        $booking = $this->makeDpBooking(7);
        $pelunasan = $this->makePelunasan($booking);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.pelunasan.reject', $pelunasan), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->assertSame('menunggu_verifikasi', $pelunasan->fresh()->status);
    }

    public function test_processed_pelunasan_cannot_be_processed_again(): void
    {
        $booking = $this->makeDpBooking(7);
        $pelunasan = $this->makePelunasan($booking, ['status' => 'disetujui']);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->from(route('admin.bookings.detail', $booking))
            ->put(route('admin.pelunasan.verify', $pelunasan))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->from(route('admin.bookings.detail', $booking))
            ->put(route('admin.pelunasan.reject', $pelunasan), ['alasan' => 'Alasan baru'])
            ->assertSessionHas('error');

        $this->assertSame('disetujui', $pelunasan->fresh()->status);
        $this->assertNull($pelunasan->fresh()->alasan_penolakan);
    }

    public function test_customer_cannot_verify_pelunasan(): void
    {
        $booking = $this->makeDpBooking(7);
        $pelunasan = $this->makePelunasan($booking);

        $this->actingAs($booking->user)
            ->put(route('admin.pelunasan.verify', $pelunasan))
            ->assertForbidden();

        $this->assertSame('menunggu_verifikasi', $pelunasan->fresh()->status);
    }

    public function test_pending_pelunasan_blocks_reminder(): void
    {
        // bukti sudah diunggah, menunggu verifikasi — command diam
        $booking = $this->makeDpBooking(3);

        $this->actingAs($booking->user)->post(route('booking.payRemaining.store', $booking), $this->uploadBukti());

        $this->artisan('booking:remind-dp')->assertSuccessful();
        $this->assertCount(0, $booking->user->notifications()->get());
    }

    public function test_pelunasan_form_accepts_exact_remaining_amount(): void
    {
        $booking = $this->makeDpBooking(7);

        $this->actingAs($booking->user)
            ->get(route('booking.payRemaining', $booking))
            ->assertOk()
            ->assertSee('step="1"', false)
            ->assertDontSee('step="1000"', false);
    }

    public function test_booking_proof_is_private_and_owner_or_admin_only(): void
    {
        $booking = $this->makeDpBooking(7);
        Storage::disk('local')->put($booking->bukti_transfer, 'isi-bukti');

        $this->actingAs($booking->user)
            ->get(route('booking.proof', $booking))
            ->assertOk();

        $other = User::factory()->create(['role' => 'customer']);
        $this->actingAs($other)
            ->get(route('booking.proof', $booking))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)
            ->get(route('booking.proof', $booking))
            ->assertOk();

        auth()->logout();
        $this->get(route('booking.proof', $booking))->assertRedirect(route('login'));
    }

    public function test_pelunasan_proof_is_private_and_owner_or_admin_only(): void
    {
        $booking = $this->makeDpBooking(7);
        $pelunasan = $this->makePelunasan($booking);
        Storage::disk('local')->put($pelunasan->bukti_transfer, 'isi-bukti');

        $this->actingAs($booking->user)
            ->get(route('booking.pelunasan.proof', [$booking, $pelunasan]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $other = User::factory()->create(['role' => 'customer']);
        $this->actingAs($other)
            ->get(route('booking.pelunasan.proof', [$booking, $pelunasan]))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)
            ->get(route('booking.pelunasan.proof', [$booking, $pelunasan]))
            ->assertOk();

        // pelunasan milik booking lain tidak boleh dibuka lewat booking ini
        $lain = $this->makeDpBooking(9);
        $this->actingAs($booking->user)
            ->get(route('booking.pelunasan.proof', [$lain, $pelunasan]))
            ->assertNotFound();
    }
}
