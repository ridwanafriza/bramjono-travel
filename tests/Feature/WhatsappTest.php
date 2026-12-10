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
 * Fitur tombol "Konfirmasi via WhatsApp": redirect ke wa.me dengan pesan
 * detail pesanan, mencatat whatsapp_sent_at, dan menolak akses pesanan orang.
 *
 * Data peserta (nama + nomor kursi per orang) sudah dihapus dari aplikasi.
 */
class WhatsappTest extends TestCase
{
    use RefreshDatabase;

    private function makePackage(): TravelPackage
    {
        return TravelPackage::create([
            'nama_paket' => 'Paket Uji WhatsApp',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);
    }

    private function makeSchedule(TravelPackage $package): Schedule
    {
        return Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDays(3)->toDateString(),
            'kuota_kursi' => 20,
            'status' => 'tersedia',
        ]);
    }

    private function payload(TravelPackage $package, Schedule $schedule, array $overrides = []): array
    {
        return array_merge([
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => 'Penulis Uji',
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => 'uji@example.com',
            'jumlah_peserta' => 1,
            'payment_method' => 'full',
            'nominal_bayar' => 500000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
        ], $overrides);
    }

    private function makeBooking(User $customer, TravelPackage $package, Schedule $schedule): Booking
    {
        return Booking::forceCreate([
            'user_id' => $customer->id,
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => 'Penulis Uji',
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => 'uji@example.com',
            'jumlah_peserta' => 1,
            'total_harga' => 500000,
            'status_pembayaran' => 'lunas',
            'status_booking' => 'menunggu_verifikasi',
        ]);
    }

    public function test_booking_without_participant_details_still_works(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule))
            ->assertRedirect(route('booking.history'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tr_bookings', 1);
    }

    public function test_booking_rejects_zero_nominal(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule, ['nominal_bayar' => 0]))
            ->assertSessionHasErrors('nominal_bayar');

        $this->assertDatabaseCount('tr_bookings', 0);
    }

    public function test_whatsapp_redirect_marks_sent_at(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);
        $booking = $this->makeBooking($customer, $package, $schedule);

        $response = $this->actingAs($customer)->get(route('booking.whatsapp', $booking));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/', $response->headers->get('Location'));
        $this->assertStringContainsString('BRM-', urldecode($response->headers->get('Location')));
        $this->assertNotNull($booking->fresh()->whatsapp_sent_at);
    }

    public function test_whatsapp_rejects_other_customers_booking(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);
        $booking = $this->makeBooking($owner, $package, $schedule);

        $this->actingAs($other)
            ->get(route('booking.whatsapp', $booking))
            ->assertForbidden();
    }
}
