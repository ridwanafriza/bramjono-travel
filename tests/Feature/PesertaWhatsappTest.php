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
 * Fitur opsional poin 3: nama & nomor kursi per peserta + tombol WhatsApp.
 */
class PesertaWhatsappTest extends TestCase
{
    use RefreshDatabase;

    private function makePackage(): TravelPackage
    {
        return TravelPackage::create([
            'nama_paket' => 'Paket Uji Peserta',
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

    private function payload(TravelPackage $package, Schedule $schedule, array $peserta = []): array
    {
        return [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => 'Penulis Uji',
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => 'uji@example.com',
            'jumlah_peserta' => max(1, count($peserta)),
            'payment_method' => 'full',
            'nominal_bayar' => 500000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
            'peserta' => $peserta,
        ];
    }

    private function makeBooking(User $customer, TravelPackage $package, Schedule $schedule): Booking
    {
        return Booking::create([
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

    public function test_booking_stores_participant_names_and_seats(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule, [
                ['nama' => 'Budi', 'nomor_kursi' => '1A'],
                ['nama' => 'Siti', 'nomor_kursi' => '1B'],
            ]))
            ->assertRedirect(route('booking.history'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tr_booking_peserta', 2);
        $this->assertDatabaseHas('tr_booking_peserta', ['nama' => 'Budi', 'nomor_kursi' => '1A']);
        $this->assertDatabaseHas('tr_booking_peserta', ['nama' => 'Siti', 'nomor_kursi' => '1B']);
    }

    public function test_booking_without_participants_still_works(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule))
            ->assertRedirect(route('booking.history'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tr_bookings', 1);
        $this->assertDatabaseCount('tr_booking_peserta', 0);
    }

    public function test_seat_without_name_is_rejected(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule, [
                ['nama' => '', 'nomor_kursi' => '2A'],
            ]))
            ->assertSessionHasErrors('peserta.0.nama');

        $this->assertDatabaseCount('tr_bookings', 0);
    }

    public function test_history_shows_participant_rows(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);
        $booking = $this->makeBooking($customer, $package, $schedule);
        $booking->peserta()->create(['nama' => 'Budi Santoso', 'nomor_kursi' => '7A']);

        $this->actingAs($customer)
            ->get(route('booking.history'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('7A');
    }

    public function test_whatsapp_redirect_marks_sent_at(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $schedule = $this->makeSchedule($package);
        $booking = $this->makeBooking($customer, $package, $schedule);
        $booking->peserta()->create(['nama' => 'Budi Santoso', 'nomor_kursi' => '7A']);

        $response = $this->actingAs($customer)->get(route('booking.whatsapp', $booking));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/', $response->headers->get('Location'));
        $this->assertStringContainsString('BRM-', urldecode($response->headers->get('Location')));
        $this->assertStringContainsString('Budi', urldecode($response->headers->get('Location')));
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
