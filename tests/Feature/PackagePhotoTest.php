<?php

namespace Tests\Feature;

use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PackagePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * WebP 10x10 minimal (tanpa butuh ekstensi GD).
     */
    private function fakeWebp(string $name = 'destinasi.webp'): UploadedFile
    {
        $content = base64_decode(
            'UklGRjoAAABXRUJQVlA4IC4AAAAQAgCdASoKAAoAAUAmJaACdLoB+AH4AAPIAP7udn/+oLQ18vxov/U4MHPn4/wA'
        );

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'administrator']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama_paket' => 'Paket Bromo WebP',
            'kategori' => 'open_trip',
            'deskripsi' => 'Paket uji foto destinasi.',
            'harga_per_orang' => 750000,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_can_upload_webp_photo_when_creating_package(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.packages.store'), $this->payload([
                'foto_destinasi' => $this->fakeWebp(),
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package = TravelPackage::where('nama_paket', 'Paket Bromo WebP')->firstOrFail();

        $this->assertNotNull($package->foto_destinasi);
        Storage::disk('public')->assertExists($package->foto_destinasi);
    }

    public function test_non_webp_photo_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.packages.create'))
            ->post(route('admin.packages.store'), $this->payload([
                'foto_destinasi' => UploadedFile::fake()->createWithContent('destinasi.png', 'bukan gambar'),
            ]))
            ->assertRedirect(route('admin.packages.create'))
            ->assertSessionHasErrors('foto_destinasi');

        $this->assertDatabaseCount('ms_travel_packages', 0);
    }

    public function test_admin_can_replace_photo_and_delete_it(): void
    {
        $package = TravelPackage::create($this->payload([
            'foto_destinasi' => 'packages/foto-lama.webp',
        ]));

        Storage::disk('public')->put('packages/foto-lama.webp', 'lama');

        $this->actingAs($this->admin())
            ->put(route('admin.packages.update', $package), $this->payload([
                'foto_destinasi' => $this->fakeWebp('foto-baru.webp'),
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();

        Storage::disk('public')->assertMissing('packages/foto-lama.webp');
        Storage::disk('public')->assertExists($package->foto_destinasi);
        $this->assertNotSame('packages/foto-lama.webp', $package->foto_destinasi);

        $this->actingAs($this->admin())
            ->put(route('admin.packages.update', $package), $this->payload([
                'hapus_foto' => '1',
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();

        $this->assertNull($package->foto_destinasi);
        Storage::disk('public')->assertMissing('packages/foto-lama.webp');
    }

    public function test_uploaded_photo_is_shown_in_customer_catalog(): void
    {
        $package = TravelPackage::create($this->payload([
            'foto_destinasi' => 'packages/bromo.webp',
        ]));

        Storage::disk('public')->put('packages/bromo.webp', 'foto');

        $this->get(route('packages.index'))
            ->assertOk()
            ->assertSee($package->foto_destinasi_url, false);

        $this->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee($package->foto_destinasi_url, false);
    }
}
