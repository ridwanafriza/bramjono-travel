<?php

namespace Tests\Feature;

use App\Models\CustomRequest;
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
        return CustomRequest::create($this->payload([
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
}
