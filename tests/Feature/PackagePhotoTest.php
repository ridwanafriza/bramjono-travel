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
     * Gambar 1x1 minimal asli (tanpa butuh ekstensi GD).
     */
    private function fakeImage(string $name): UploadedFile
    {
        $content = match (pathinfo($name, PATHINFO_EXTENSION)) {
            'webp' => base64_decode(
                'UklGRjoAAABXRUJQVlA4IC4AAAAQAgCdASoKAAoAAUAmJaACdLoB+AH4AAPIAP7udn/+oLQ18vxov/U4MHPn4/wA'
            ),
            'png' => base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
            ),
            'gif' => base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'),
            'jpg', 'jpeg' => base64_decode(
                '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/9oACAEBAAA/APn+iiigD//Z'
            ),
            default => 'bukan gambar',
        };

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

    public function test_admin_can_upload_supported_photo_formats(): void
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $nama = 'Paket Format '.$ext;

            $this->actingAs($this->admin())
                ->post(route('admin.packages.store'), $this->payload([
                    'nama_paket' => $nama,
                    'foto_destinasi' => $this->fakeImage('destinasi.'.$ext),
                ]))
                ->assertRedirect(route('admin.packages.index'))
                ->assertSessionHasNoErrors();

            $package = TravelPackage::where('nama_paket', $nama)->firstOrFail();

            $this->assertNotNull($package->foto_destinasi);
            Storage::disk('public')->assertExists($package->foto_destinasi);
        }
    }

    public function test_non_image_file_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.packages.create'))
            ->post(route('admin.packages.store'), $this->payload([
                'foto_destinasi' => UploadedFile::fake()->createWithContent('destinasi.pdf', 'bukan gambar'),
            ]))
            ->assertRedirect(route('admin.packages.create'))
            ->assertSessionHasErrors('foto_destinasi');

        $this->assertDatabaseCount('ms_travel_packages', 0);
    }

    public function test_gif_photo_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.packages.create'))
            ->post(route('admin.packages.store'), $this->payload([
                'foto_destinasi' => $this->fakeImage('destinasi.gif'),
            ]))
            ->assertRedirect(route('admin.packages.create'))
            ->assertSessionHasErrors('foto_destinasi');

        $this->assertDatabaseCount('ms_travel_packages', 0);
    }

    public function test_admin_can_replace_photo_with_png(): void
    {
        $package = TravelPackage::create($this->payload([
            'foto_destinasi' => 'packages/foto-lama.webp',
        ]));

        Storage::disk('public')->put('packages/foto-lama.webp', 'lama');

        $this->actingAs($this->admin())
            ->put(route('admin.packages.update', $package), $this->payload([
                'foto_destinasi' => $this->fakeImage('foto-baru.png'),
            ]))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasNoErrors();

        $package->refresh();

        $this->assertStringEndsWith('.png', $package->foto_destinasi);
        Storage::disk('public')->assertMissing('packages/foto-lama.webp');
        Storage::disk('public')->assertExists($package->foto_destinasi);
    }

    public function test_admin_can_delete_photo(): void
    {
        $package = TravelPackage::create($this->payload([
            'foto_destinasi' => 'packages/foto-lama.webp',
        ]));

        Storage::disk('public')->put('packages/foto-lama.webp', 'lama');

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
