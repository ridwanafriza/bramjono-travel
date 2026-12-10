<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CustomRequest;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fitur permintaan Custom Trip / Carter (halaman /custom-travel).
 */
class CustomRequestTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'jenis_permintaan' => 'custom_trip',
            'destinasi_rute' => 'Bromo, Malang',
            'tanggal_berangkat' => '2026-12-20',
            'jumlah_peserta' => 5,
            'durasi' => '2 hari 1 malam',
            'opsi_makan' => 'include',
            'detail_kebutuhan' => 'Hiace, hotel bintang 3',
        ], $overrides);
    }

    private function makeRequest(User $sender): CustomRequest
    {
        return CustomRequest::forceCreate($this->payload([
            'user_id' => $sender->id,
            'status' => 'menunggu',
        ]));
    }

    public function test_guest_tidak_bisa_kirim_permintaan(): void
    {
        $this->post('/custom-travel', $this->payload())
            ->assertRedirect('/login');

        $this->assertDatabaseCount('tr_custom_requests', 0);
    }

    public function test_permintaan_masuk_ke_database(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->post('/custom-travel', $this->payload())
            ->assertRedirect(route('packages.custom-travel'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tr_custom_requests', [
            'user_id' => $user->id,
            'nama' => 'Budi Santoso',
            'jenis_permintaan' => 'custom_trip',
            'destinasi_rute' => 'Bromo, Malang',
            'jumlah_peserta' => 5,
            'status' => 'menunggu',
        ]);
    }

    public function test_validasi_gagal_tidak_menyimpan_data(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->from('/custom-travel')
            ->post('/custom-travel', $this->payload([
                'nama' => '',
                'no_hp' => 'abc',
            ]))
            ->assertRedirect('/custom-travel')
            ->assertSessionHasErrors(['nama', 'no_hp']);

        $this->assertDatabaseCount('tr_custom_requests', 0);
    }

    public function test_status_awal_selalu_menunggu(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->post('/custom-travel', $this->payload(['status' => 'disetujui']))
            ->assertRedirect(route('packages.custom-travel'));

        $this->assertSame('menunggu', CustomRequest::first()->status);
    }

    public function test_admin_ubah_status_mengisi_handled_by(): void
    {
        $sender = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'administrator']);
        $customRequest = $this->makeRequest($sender);

        $this->actingAs($admin)
            ->put(route('admin.custom-requests.status', $customRequest), [
                'modal' => 'custom',
                'status' => 'disetujui',
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');

        $customRequest->refresh();
        $this->assertSame('disetujui', $customRequest->status);
        $this->assertSame($admin->id, $customRequest->handled_by);
    }

    public function test_admin_status_tidak_valid_modal_terbuka_lagi(): void
    {
        $sender = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'administrator']);
        $customRequest = $this->makeRequest($sender);

        $this->actingAs($admin)
            ->put(route('admin.custom-requests.status', $customRequest), [
                'modal' => 'custom',
                'status' => 'ngawur',
            ])
            ->assertRedirect(route('admin.schedules.index', ['modal' => 'custom', 'custom' => $customRequest->id]))
            ->assertSessionHasErrors('status');

        $this->assertSame('menunggu', $customRequest->fresh()->status);
    }

    /** Booking (Open Trip / Paket Travel / Custom) untuk uji filter riwayat. */
    private function makeBooking(User $customer, string $kategori = 'open_trip'): Booking
    {
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Riwayat',
            'kategori' => $kategori,
            'harga_per_orang' => 1000000,
            'is_active' => true,
        ]);

        // paket custom dipesan langsung tanpa jadwal
        $schedule = $kategori === 'custom' ? null : Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => '2026-12-20',
            'tanggal_pulang' => '2026-12-21',
            'kuota_kursi' => 10,
            'status' => 'tersedia',
        ]);

        return Booking::forceCreate([
            'user_id' => $customer->id,
            'schedule_id' => $schedule?->id,
            'package_id' => $package->id,
            'nama_pemesan' => $customer->name,
            'no_hp_pemesan' => $customer->phone,
            'email_pemesan' => $customer->email,
            'jumlah_peserta' => 2,
            'total_harga' => 2000000,
            'status_pembayaran' => 'lunas',
            'nominal_bayar' => 2000000,
            'status_booking' => 'menunggu_verifikasi',
        ]);
    }

    private function kodeCustom(CustomRequest $customRequest): string
    {
        return 'CUS-'.str_pad((string) $customRequest->id, 5, '0', STR_PAD_LEFT);
    }

    public function test_riwayat_menampilkan_permintaan_custom_trip(): void
    {
        $sender = User::factory()->create(['role' => 'customer']);
        $customRequest = $this->makeRequest($sender);

        $this->actingAs($sender)
            ->get(route('booking.history'))
            ->assertOk()
            ->assertSee($this->kodeCustom($customRequest))
            ->assertSee('Bromo, Malang')
            ->assertSee('Menunggu')
            ->assertSee('Custom Trip');
    }

    public function test_filter_tipe_memisahkan_custom_trip_dan_open_trip(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->makeBooking($customer);
        $customRequest = $this->makeRequest($customer);
        $kode = $this->kodeCustom($customRequest);

        // tanpa filter: keduanya tampil di satu tabel
        $this->actingAs($customer)->get(route('booking.history'))
            ->assertOk()->assertSee('BRM-')->assertSee($kode);

        // filter custom trip: booking open trip ikut tersembunyi
        $this->actingAs($customer)->get(route('booking.history', ['tipe' => 'custom_trip']))
            ->assertOk()->assertSee($kode)->assertDontSee('BRM-');

        // filter open trip: permintaan custom ikut tersembunyi
        $this->actingAs($customer)->get(route('booking.history', ['tipe' => 'open_trip']))
            ->assertOk()->assertSee('BRM-')->assertDontSee($kode);

        // filter yang tidak ada isinya -> pesan kosong + tombol reset
        $this->actingAs($customer)->get(route('booking.history', ['tipe' => 'paket_travel']))
            ->assertOk()->assertSee('Tidak ada pesanan bertipe Paket Travel.');
    }

    public function test_filter_tipe_mengikuti_kategori_paket_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->makeBooking($customer, 'open_trip');
        $customBooking = $this->makeBooking($customer, 'custom');
        $customRequest = $this->makeRequest($customer);
        $kodeBookingCustom = 'BRM-'.str_pad((string) $customBooking->id, 5, '0', STR_PAD_LEFT);

        // booking atas paket custom masuk ke tipe custom_trip
        $this->actingAs($customer)->get(route('booking.history', ['tipe' => 'custom_trip']))
            ->assertOk()
            ->assertSee($kodeBookingCustom)
            ->assertSee($this->kodeCustom($customRequest));

        $this->actingAs($customer)->get(route('booking.history', ['tipe' => 'open_trip']))
            ->assertOk()
            ->assertDontSee($kodeBookingCustom)
            ->assertDontSee($this->kodeCustom($customRequest));
    }

    public function test_filter_tipe_tidak_valid_diabaikan(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->makeBooking($customer);
        $customRequest = $this->makeRequest($customer);

        $this->actingAs($customer)->get(route('booking.history', ['tipe' => 'ngawur']))
            ->assertOk()
            ->assertSee('BRM-')
            ->assertSee($this->kodeCustom($customRequest));
    }

    public function test_riwayat_hanya_menampilkan_pesanan_sendiri(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $customRequest = $this->makeRequest($other);

        $this->actingAs($owner)->get(route('booking.history'))
            ->assertOk()
            ->assertDontSee($this->kodeCustom($customRequest))
            ->assertDontSee('Bromo, Malang');
    }

    public function test_admin_tolak_wajib_mengisi_alasan(): void
    {
        $sender = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'administrator']);
        $customRequest = $this->makeRequest($sender);

        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->put(route('admin.custom-requests.status', $customRequest), [
                'modal' => 'custom',
                'status' => 'ditolak',
                'alasan' => '',
            ])
            ->assertRedirect(route('admin.schedules.index', ['modal' => 'custom', 'custom' => $customRequest->id]))
            ->assertSessionHasErrors('alasan');

        $this->assertSame('menunggu', $customRequest->fresh()->status);
        $this->assertNull($customRequest->fresh()->alasan_penolakan);
    }

    public function test_alasan_penolakan_disimpan_dan_terlihat_customer(): void
    {
        $sender = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'administrator']);
        $customRequest = $this->makeRequest($sender);
        $reason = 'Armada tidak tersedia pada tanggal tersebut.';

        $this->actingAs($admin)
            ->put(route('admin.custom-requests.status', $customRequest), [
                'modal' => 'custom',
                'status' => 'ditolak',
                'alasan' => $reason,
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');

        $customRequest->refresh();
        $this->assertSame('ditolak', $customRequest->status);
        $this->assertSame($reason, $customRequest->alasan_penolakan);

        // admin melihat alasan di tabel Permintaan Custom Trip
        $this->actingAs($admin)->get(route('admin.schedules.index'))
            ->assertOk()->assertSee($reason);

        // customer pelaku melihatnya di riwayat pesanan
        $this->actingAs($sender)->get(route('booking.history'))
            ->assertOk()->assertSee('Ditolak')->assertSee($reason);

        // customer lain tidak melihatnya
        $this->actingAs(User::factory()->create())->get(route('booking.history'))
            ->assertOk()->assertDontSee($reason);
    }

    public function test_alasan_dihapus_ketika_status_bukan_ditolak(): void
    {
        $sender = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'administrator']);
        $customRequest = $this->makeRequest($sender);

        $this->actingAs($admin)
            ->put(route('admin.custom-requests.status', $customRequest), [
                'modal' => 'custom',
                'status' => 'ditolak',
                'alasan' => 'Alasan sementara',
            ])->assertSessionHas('success');

        $this->actingAs($admin)
            ->put(route('admin.custom-requests.status', $customRequest), [
                'modal' => 'custom',
                'status' => 'diproses',
            ])->assertSessionHas('success');

        $customRequest->refresh();
        $this->assertSame('diproses', $customRequest->status);
        $this->assertNull($customRequest->alasan_penolakan);
    }
}
