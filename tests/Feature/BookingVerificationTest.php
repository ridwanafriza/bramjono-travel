<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_booking_saves_order_date_visible_to_admin(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Tanggal',
            'kategori' => 'open_trip',
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDay()->toDateString(),
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        $this->actingAs($customer)->post(route('booking.store'), [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 1,
            'payment_method' => 'full',
            'nominal_bayar' => 1000000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
        ])->assertRedirect(route('booking.history'));

        $booking = Booking::firstOrFail();
        $this->assertNotNull($booking->created_at);

        $this->actingAs(User::factory()->create(['role' => 'administrator']))
            ->get(route('admin.bookings.detail', $booking))
            ->assertOk()
            ->assertSee($booking->created_at->format('d M Y H:i'));
    }

    /**
     * Fitur catatan tambahan: isian textarea "Catatan Tambahan" pada form
     * pemesanan harus masuk ke kolom tr_bookings.catatan_tambahan (bukan
     * kolom `catatan` lama), lalu tampil di riwayat customer & detail admin.
     */
    public function test_catatan_tambahan_is_saved_and_visible_to_customer_and_admin(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Catatan',
            'kategori' => 'open_trip',
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDay()->toDateString(),
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        $catatan = "Tolong kamar non-smoking.\nBawa kursi bayi.";

        $this->actingAs($customer)->post(route('booking.store'), [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 2,
            'payment_method' => 'full',
            'nominal_bayar' => 2000000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
            'catatan_tambahan' => $catatan,
        ])->assertRedirect(route('booking.history'));

        $booking = Booking::firstOrFail();
        $this->assertSame($catatan, $booking->catatan_tambahan);
        // kolom `catatan` lama tidak diisi form baru
        $this->assertNull($booking->catatan);

        $this->actingAs($customer)->get(route('booking.history'))
            ->assertOk()
            ->assertSee('Catatan:')
            ->assertSee($catatan, false);

        $this->actingAs(User::factory()->create(['role' => 'administrator']))
            ->get(route('admin.bookings.detail', $booking))
            ->assertOk()
            ->assertSee('Catatan Tambahan')
            ->assertSee($catatan, false);

        $this->actingAs($customer)->getJson('/api/bookings')
            ->assertJsonPath('bookings.0.catatan_tambahan', $catatan);
    }

    public function test_catatan_tambahan_is_optional_and_capped_at_500_chars(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Catatan Panjang',
            'kategori' => 'open_trip',
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDay()->toDateString(),
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        $payload = [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 1,
            'payment_method' => 'full',
            'nominal_bayar' => 1000000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
        ];

        // tanpa catatan tetap lolos (opsional)
        $this->actingAs($customer)->post(route('booking.store'), $payload)
            ->assertRedirect(route('booking.history'));
        $this->assertNull(Booking::latest('id')->first()->catatan_tambahan);

        // lebih dari 500 karakter ditolak
        $this->actingAs($customer)->post(route('booking.store'), [
            ...$payload,
            'bukti_transfer' => UploadedFile::fake()->create('bukti2.jpg', 20, 'image/jpeg'),
            'catatan_tambahan' => str_repeat('a', 501),
        ])->assertSessionHasErrors('catatan_tambahan');

        $this->assertSame(1, Booking::count());
    }

    private function makeBooking(array $overrides = []): Booking
    {
        $customer = User::factory()->create();
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Verifikasi',
            'kategori' => 'open_trip',
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => '2026-12-20',
            'tanggal_pulang' => '2026-12-21',
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        return Booking::forceCreate(array_merge([
            'user_id' => $customer->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => $customer->phone,
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 1,
            'total_harga' => 1000000,
            'status_pembayaran' => 'lunas',
            'bukti_transfer' => 'bookings/bukti.jpg',
            'nominal_bayar' => 1000000,
            'status_booking' => 'menunggu_verifikasi',
        ], $overrides));
    }

    public static function validPayments(): array
    {
        return [
            'full' => ['lunas', 1000000, 'administrator'],
            'dp' => ['dp', 500000, 'administrator'],
            'superadmin' => ['lunas', 1000000, 'superadmin'],
        ];
    }

    #[DataProvider('validPayments')]
    public function test_booking_actions_use_application_confirmation_modal(string $payment, int $amount, string $role): void
    {
        $booking = $this->makeBooking(['status_pembayaran' => $payment, 'nominal_bayar' => $amount]);
        $this->actingAs(User::factory()->create(['role' => $role]));

        foreach ([route('admin.bookings.index'), route('admin.bookings.detail', $booking)] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('id="modal-confirm"', false)
                ->assertSee('data-confirm="Yakin memverifikasi pemesanan '.$booking->kode().'?"', false)
                ->assertSee('data-confirm-label="Ya, Verifikasi"', false)
                ->assertSee('data-confirm="Yakin menolak pemesanan '.$booking->kode().'?"', false)
                ->assertSee('data-confirm-label="Ya, Tolak"', false)
                ->assertDontSee('onsubmit="return confirm(', false);
        }
    }

    #[DataProvider('validPayments')]
    public function test_verification_is_saved_and_visible_to_customer(string $payment, int $amount, string $role): void
    {
        $booking = $this->makeBooking(['status_pembayaran' => $payment, 'nominal_bayar' => $amount]);
        $admin = User::factory()->create(['role' => $role]);

        $this->actingAs($admin)
            ->put(route('admin.bookings.verify', $booking))
            ->assertRedirect(route('admin.bookings.index'))
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $booking->fresh()->status_booking);
        $this->assertSame($payment, $booking->fresh()->status_pembayaran);
        $this->actingAs($booking->user)->get(route('booking.history'))
            ->assertOk()->assertSee('Disetujui')->assertDontSee('Menunggu Verifikasi');
    }

    public static function invalidPayments(): array
    {
        return [
            'missing proof' => [['bukti_transfer' => null]],
            'unpaid' => [['status_pembayaran' => 'belum_dp']],
            'unknown payment' => [['status_pembayaran' => null]],
            'insufficient full payment' => [['nominal_bayar' => 999999]],
            'insufficient dp' => [['status_pembayaran' => 'dp', 'nominal_bayar' => 499999]],
        ];
    }

    #[DataProvider('invalidPayments')]
    public function test_invalid_payment_cannot_be_verified(array $overrides): void
    {
        $booking = $this->makeBooking($overrides);
        $this->actingAs(User::factory()->create(['role' => 'administrator']))
            ->from(route('admin.bookings.index'))
            ->put(route('admin.bookings.verify', $booking))
            ->assertRedirect(route('admin.bookings.index'))
            ->assertSessionHas('error');

        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status_booking);
    }

    public function test_rejection_reason_is_saved_and_visible_only_to_its_customer(): void
    {
        $booking = $this->makeBooking();
        $reason = "Bukti transfer tidak sesuai.\nSilakan hubungi admin. <script>alert(1)</script>";
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)->put(route('admin.bookings.reject', $booking), ['alasan' => $reason])
            ->assertRedirect(route('admin.bookings.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('tr_bookings', [
            'id' => $booking->id,
            'status_booking' => 'ditolak',
            'alasan_penolakan' => $reason,
        ]);
        $this->get(route('admin.bookings.index'))->assertOk()->assertSee($reason);
        $this->get(route('admin.bookings.detail', $booking))->assertOk()->assertSee($reason);
        $this->actingAs($booking->user)->get(route('booking.history'))
            ->assertOk()->assertSee('Ditolak')->assertSee($reason)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->getJson('/api/bookings')->assertJsonPath('bookings.0.alasan_penolakan', $reason);
        $this->actingAs(User::factory()->create())->get(route('booking.history'))
            ->assertOk()->assertDontSee($reason);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $booking = $this->makeBooking();
        $this->actingAs(User::factory()->create(['role' => 'administrator']))
            ->put(route('admin.bookings.reject', $booking), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status_booking);
    }

    public function test_processed_bookings_cannot_be_verified_or_rejected_again(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        foreach (['disetujui', 'ditolak', 'dibatalkan', 'selesai'] as $status) {
            $booking = $this->makeBooking(['status_booking' => $status]);
            foreach (['verify', 'reject'] as $action) {
                $this->actingAs($admin)
                    ->put(route('admin.bookings.'.$action, $booking), ['alasan' => 'Alasan baru'])
                    ->assertSessionHas('error');
                $this->assertSame($status, $booking->fresh()->status_booking);
                $this->assertNull($booking->fresh()->alasan_penolakan);
            }
        }
    }

    public function test_customer_cannot_verify_or_reject_bookings(): void
    {
        $booking = $this->makeBooking();
        foreach (['verify', 'reject'] as $action) {
            $this->actingAs($booking->user)
                ->put(route('admin.bookings.'.$action, $booking), ['alasan' => 'Tidak boleh'])
                ->assertForbidden();
        }
        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status_booking);
    }

    private function submitBooking(string $method, int $nominal)
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Nominal',
            'kategori' => 'open_trip',
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDay()->toDateString(),
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        return $this->actingAs($customer)->post(route('booking.store'), [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 1,
            'payment_method' => $method,
            'nominal_bayar' => $nominal,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
        ]);
    }

    public function test_full_payment_below_total_is_rejected_at_submission(): void
    {
        $this->submitBooking('full', 999999)->assertSessionHasErrors('nominal_bayar');

        $this->assertDatabaseCount('tr_bookings', 0);
    }

    public function test_dp_payment_below_half_is_rejected_at_submission(): void
    {
        $this->submitBooking('dp', 499999)->assertSessionHasErrors('nominal_bayar');

        $this->assertDatabaseCount('tr_bookings', 0);
    }

    public function test_dp_payment_covering_total_becomes_lunas_after_verification(): void
    {
        // Kasus yang dulu lolos: metode DP tetapi nominal = total.
        $booking = $this->makeBooking(['status_pembayaran' => 'dp', 'nominal_bayar' => 1000000]);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->put(route('admin.bookings.verify', $booking))
            ->assertRedirect(route('admin.bookings.index'))
            ->assertSessionHas('success');

        $this->assertSame('lunas', $booking->fresh()->status_pembayaran);
    }
}
