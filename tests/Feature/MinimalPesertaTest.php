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
 * Validasi minimal_peserta per pemesanan (poin revisi: cek kuota & minimal peserta).
 *
 * Aturan: paket yang punya `minimal_peserta` wajib dipesan dengan jumlah
 * peserta >= nilai itu. Paket tanpa minimal (null) bebas.
 */
class MinimalPesertaTest extends TestCase
{
    use RefreshDatabase;

    private function makePackage(?int $minimalPeserta = null): TravelPackage
    {
        return TravelPackage::create([
            'nama_paket' => 'Paket Uji Minimal Peserta',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'minimal_peserta' => $minimalPeserta,
            'is_active' => true,
        ]);
    }

    private function makeSchedule(TravelPackage $package, int $kuota = 20): Schedule
    {
        return Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDays(3)->toDateString(),
            'kuota_kursi' => $kuota,
            'status' => 'tersedia',
        ]);
    }

    private function payload(TravelPackage $package, Schedule $schedule, int $jumlah): array
    {
        return [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => 'Penulis Uji',
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => 'uji@example.com',
            'jumlah_peserta' => $jumlah,
            'payment_method' => 'full',
            'nominal_bayar' => 500000 * $jumlah,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
        ];
    }

    public function test_booking_below_minimal_peserta_is_rejected(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage(5);
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule, 4))
            ->assertRedirect()
            ->assertSessionHasErrors('jumlah_peserta');

        $this->assertDatabaseCount('tr_bookings', 0);
        // bukti transfer tidak boleh tersimpan karena pesanan ditolak
        Storage::disk('public')->assertDirectoryEmpty('bookings');
    }

    public function test_booking_at_minimal_peserta_is_accepted(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage(5);
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule, 5))
            ->assertRedirect(route('booking.history'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tr_bookings', 1);
        $this->assertSame(5, (int) Booking::firstOrFail()->jumlah_peserta);
    }

    public function test_package_without_minimal_peserta_accepts_single_participant(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage(null);
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule, 1))
            ->assertRedirect(route('booking.history'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tr_bookings', 1);
    }

    public function test_minimal_peserta_does_not_override_sisa_kursi_check(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage(2);
        // kuota kecil: sisa kursi lebih rendah daripada yang diminta
        $schedule = $this->makeSchedule($package, 3);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule, 4))
            ->assertRedirect()
            ->assertSessionHasErrors('jumlah_peserta');

        $this->assertDatabaseCount('tr_bookings', 0);
    }

    public function test_form_shows_minimal_peserta_hint(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage(5);
        $this->makeSchedule($package);

        $this->actingAs($customer)
            ->get(route('booking.create', $package))
            ->assertOk()
            ->assertSee('Minimal 5 peserta untuk paket ini.')
            ->assertSee('id="hint-minimal-peserta"', false)
            ->assertSee('min="5"', false);

        $freePackage = $this->makePackage(null);
        $this->makeSchedule($freePackage);

        $this->actingAs($customer)
            ->get(route('booking.create', $freePackage))
            ->assertOk()
            ->assertDontSee('hint-minimal-peserta', false)
            ->assertSee('min="1"', false);
    }
}
