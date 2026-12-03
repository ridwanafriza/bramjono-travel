<?php

namespace Tests\Feature;

use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman statis yang dimigrasi dari public/*.html ke Blade,
 * redirect URL lama, dan pagination katalog publik.
 */
class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    private int $detik = 0;

    private function makePackage(string $nama, string $kategori = 'open_trip'): TravelPackage
    {
        $package = TravelPackage::create([
            'nama_paket' => $nama,
            'kategori' => $kategori,
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);

        // created_at dibuat berbeda-beda supaya urutan latest() deterministik
        $package->forceFill(['created_at' => now()->addSeconds(++$this->detik)])->save();

        return $package;
    }

    public function test_static_pages_render_as_blade(): void
    {
        $this->get('/tentang')
            ->assertOk()
            ->assertSee('Siapa Bramjono Transwisata?');

        $this->get('/galeri')
            ->assertOk()
            ->assertSee('Perjalanan yang pernah kami ceritakan.');
    }

    public function test_old_html_urls_redirect_to_blade_pages(): void
    {
        $this->get('/about.html')->assertRedirect('/tentang');
        $this->get('/gallery.html')->assertRedirect('/galeri');
        $this->get('/booking.html')->assertRedirect('/paket');
        $this->get('/history.html')->assertRedirect('/pesanan');
        $this->get('/rental.html')->assertRedirect('/carter');
        $this->get('/admin-bookings.html')->assertRedirect('/admin/bookings');
    }

    public function test_catalog_is_paginated_six_per_page(): void
    {
        foreach (range(1, 7) as $i) {
            $this->makePackage('PAKET-UJI-'.$i);
        }

        // 7 paket -> halaman 1 berisi 6 paket terbaru (PAKET-UJI-7 .. 2)
        $this->get('/paket')
            ->assertOk()
            ->assertSee('PAKET-UJI-7')
            ->assertDontSee('PAKET-UJI-1')
            ->assertSee('page=2', false);

        $this->get('/paket?page=2')
            ->assertOk()
            ->assertSee('PAKET-UJI-1');
    }

    public function test_catalog_search_filter_survives_pagination(): void
    {
        foreach (range(1, 7) as $i) {
            $this->makePackage('FILTER-UJI-'.$i);
        }
        $this->makePackage('Paket Lain');

        $this->get('/paket?q=FILTER-UJI')
            ->assertOk()
            ->assertSee('FILTER-UJI-7')
            ->assertSee('q=FILTER-UJI', false);
    }

    public function test_category_pages_are_paginated(): void
    {
        foreach (range(1, 7) as $i) {
            $this->makePackage('OPEN-UJI-'.$i, 'open_trip');
        }

        $this->get('/open-trip')
            ->assertOk()
            ->assertSee('page=2', false);
    }
}
