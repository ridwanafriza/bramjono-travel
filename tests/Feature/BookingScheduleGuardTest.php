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
 * Pesanan hanya boleh masuk ke jadwal yang masih bisa dijual:
 * paket aktif, jadwal belum berangkat, dan tidak dibatalkan.
 */
class BookingScheduleGuardTest extends TestCase
{
    use RefreshDatabase;

    private function makePackage(array $attrs = []): TravelPackage
    {
        return TravelPackage::create(array_merge([
            'nama_paket' => 'Paket Uji Jadwal',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ], $attrs));
    }

    private function makeSchedule(TravelPackage $package, string $berangkat, string $pulang, string $status = 'tersedia'): Schedule
    {
        return Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => $berangkat,
            'tanggal_pulang' => $pulang,
            'kuota_kursi' => 10,
            'status' => $status,
        ]);
    }

    private function payload(TravelPackage $package, Schedule $schedule): array
    {
        return [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'nama_pemesan' => 'Penulis Uji',
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => 'uji@example.com',
            'jumlah_peserta' => 1,
            'payment_method' => 'full',
            'nominal_bayar' => 500000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg'),
        ];
    }

    public function test_form_only_lists_bookable_schedules(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $past = $this->makeSchedule($package, today()->subDay()->toDateString(), today()->toDateString());
        $cancelled = $this->makeSchedule($package, today()->addWeek()->toDateString(), today()->addWeek()->addDay()->toDateString(), 'dibatalkan');
        $upcoming = $this->makeSchedule($package, today()->addMonth()->toDateString(), today()->addMonth()->addDay()->toDateString());

        $this->actingAs($customer)
            ->get(route('booking.create', $package))
            ->assertOk()
            ->assertSee($upcoming->tanggal_berangkat->format('d M Y'))
            ->assertDontSee($past->tanggal_berangkat->format('d M Y'))
            ->assertDontSee($cancelled->tanggal_berangkat->format('d M Y'));
    }

    public function test_past_schedule_cannot_be_booked(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage();
        $past = $this->makeSchedule($package, today()->subDay()->toDateString(), today()->toDateString());

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $past))
            ->assertSessionHasErrors('schedule_id');

        $this->assertDatabaseCount('tr_bookings', 0);
    }

    public function test_inactive_package_cannot_be_booked(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'customer']);
        $package = $this->makePackage(['is_active' => false]);
        $schedule = $this->makeSchedule($package, today()->addMonth()->toDateString(), today()->addMonth()->addDay()->toDateString());

        $this->actingAs($customer)
            ->post(route('booking.store'), $this->payload($package, $schedule))
            ->assertRedirect(route('packages.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, Booking::count());
    }
}
