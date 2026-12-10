<?php

namespace Tests\Feature;

use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackagePriceRangeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'administrator']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama_paket' => 'Custom Trip Keluarga',
            'kategori' => 'custom',
            'harga_per_orang' => 500000,
            'harga_estimasi_max' => 1000000,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_custom_price_range_is_saved_and_shown(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.packages.store'), $this->payload())
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasNoErrors();

        $package = TravelPackage::where('nama_paket', 'Custom Trip Keluarga')->firstOrFail();
        $this->assertSame('1000000.00', $package->harga_estimasi_max);

        $this->get(route('packages.custom-travel'))
            ->assertOk()
            ->assertSee('Mulai dari Rp 500.000 – Rp 1.000.000 /orang (estimasi)');
    }

    public function test_custom_max_price_must_not_be_lower_than_start_price(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.packages.create'))
            ->post(route('admin.packages.store'), $this->payload([
                'harga_per_orang' => 1000000,
                'harga_estimasi_max' => 500000,
            ]))
            ->assertRedirect(route('admin.packages.create'))
            ->assertSessionHasErrors('harga_estimasi_max');

        $this->assertDatabaseCount('ms_travel_packages', 0);
    }

    public function test_non_custom_package_ignores_max_price(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.packages.store'), $this->payload([
                'nama_paket' => 'Open Trip Bromo',
                'kategori' => 'open_trip',
            ]))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasNoErrors();

        $this->assertNull(
            TravelPackage::where('nama_paket', 'Open Trip Bromo')->firstOrFail()->harga_estimasi_max
        );
    }

    public function test_whatsapp_consult_button_is_on_public_pages(): void
    {
        $nomor = preg_replace('/\D+/', '', (string) config('transwisata.whatsapp_admin'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Konsultasi via WhatsApp')
            ->assertSee('https://wa.me/'.$nomor, false);
    }
}
