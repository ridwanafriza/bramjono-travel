<?php

namespace Tests\Feature;

use App\Models\AboutProfile;
use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAboutGalleryTest extends TestCase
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
    private function fakeWebp(string $name = 'foto.webp'): UploadedFile
    {
        $content = base64_decode(
            'UklGRjoAAABXRUJQVlA4IC4AAAAQAgCdASoKAAoAAUAmJaACdLoB+AH4AAPIAP7udn/+oLQ18vxov/U4MHPn4/wA'
        );

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /**
     * JPEG minimal 1x1.
     */
    private function fakeJpg(string $name = 'foto.jpg'): UploadedFile
    {
        $content = base64_decode(
            '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKp//2Q=='
        );

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /**
     * Bukan gambar: ekstensi .txt membuat rule `image` gagal.
     */
    private function fakeNonImage(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('dokumen.txt', 'ini bukan gambar');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'administrator']);
    }

    private function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    /** @param  array<string, mixed>  $overrides */
    private function galleryPayload(array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Foto Bromo',
            'deskripsi' => 'Sunrise.',
            'kategori' => 'trip',
            'urutan' => 1,
            'is_active' => '1',
            'foto' => $this->fakeJpg('bromo.jpg'),
        ], $overrides);
    }

    /** @param  array<string, mixed>  $attributes */
    private function makeGalleryItem(array $attributes = []): GalleryItem
    {
        return GalleryItem::create(array_merge([
            'judul' => 'Lama',
            'kategori' => 'trip',
            'foto' => 'gallery/lama.webp',
            'is_active' => true,
        ], $attributes));
    }

    // =====================================================================
    // Halaman publik — tetap dibaca dari database
    // =====================================================================

    public function test_public_about_page_reads_from_database(): void
    {
        AboutProfile::create([
            'hero_judul' => 'Hero dari DB',
            'tentang_judul' => 'Tentang dari DB',
            'tahun_berdiri' => '2021',
        ]);

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Hero dari DB')
            ->assertSee('Tentang dari DB')
            ->assertSee('2021');
    }

    public function test_public_gallery_only_shows_active_items(): void
    {
        GalleryItem::create([
            'judul' => 'Tampil',
            'kategori' => 'trip',
            'foto' => 'gallery/tampil.webp',
            'is_active' => true,
        ]);

        GalleryItem::create([
            'judul' => 'Sembunyi',
            'kategori' => 'trip',
            'foto' => 'gallery/sembunyi.webp',
            'is_active' => false,
        ]);

        $this->get(route('gallery'))
            ->assertOk()
            ->assertSee('Tampil')
            ->assertDontSee('Sembunyi');
    }

    public function test_public_gallery_is_paginated_and_filtered(): void
    {
        foreach (range(1, 7) as $i) {
            GalleryItem::create([
                'judul' => 'Foto Trip '.$i,
                'kategori' => 'trip',
                'foto' => 'gallery/trip-'.$i.'.webp',
                'is_active' => true,
                'urutan' => $i,
            ]);
        }

        GalleryItem::create([
            'judul' => 'Foto Rental',
            'kategori' => 'rental',
            'foto' => 'gallery/rental.webp',
            'is_active' => true,
            'urutan' => 8,
        ]);

        // halaman 1: 6 item pertama
        $this->get(route('gallery'))
            ->assertOk()
            ->assertSee('Foto Trip 1')
            ->assertSee('Foto Trip 6')
            ->assertDontSee('Foto Trip 7')
            ->assertSee('page=2', false);

        // halaman 2: sisanya
        $this->get(route('gallery', ['page' => 2]))
            ->assertOk()
            ->assertSee('Foto Trip 7')
            ->assertDontSee('Foto Trip 1');

        // filter kategori
        $this->get(route('gallery', ['kategori' => 'rental']))
            ->assertOk()
            ->assertSee('Foto Rental')
            ->assertDontSee('Foto Trip 1');
    }

    // =====================================================================
    // Format foto Galeri: JPG / JPEG / PNG / WebP
    // =====================================================================

    public function test_superadmin_can_create_gallery_item_with_jpg(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.gallery.store'), $this->galleryPayload())
            ->assertRedirect(route('admin.gallery.index'));

        $item = GalleryItem::firstOrFail();

        $this->assertSame('Foto Bromo', $item->judul);
        $this->assertSame('trip', $item->kategori);
        $this->assertTrue(str_ends_with($item->foto, '.jpg'));
        Storage::disk('public')->assertExists($item->foto);
    }

    public function test_gallery_accepts_webp_photo(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.gallery.store'), $this->galleryPayload([
                'judul' => 'Foto WebP',
                'foto' => $this->fakeWebp('bromo.webp'),
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $item = GalleryItem::firstOrFail();

        $this->assertSame('Foto WebP', $item->judul);
        $this->assertTrue(str_ends_with($item->foto, '.webp'));
        Storage::disk('public')->assertExists($item->foto);
    }

    public function test_gallery_rejects_non_image_on_create(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.gallery.store'), $this->galleryPayload([
                'modal' => 'create',
                'foto' => $this->fakeNonImage(),
            ]))
            ->assertRedirect(route('admin.gallery.index', ['modal' => 'create']))
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('ms_gallery_items', 0);
    }

    public function test_invalid_gallery_photo_on_edit_reopens_modal(): void
    {
        $item = $this->makeGalleryItem();

        $this->actingAs($this->superadmin())
            ->put(route('admin.gallery.update', $item), $this->galleryPayload([
                'judul' => 'Baru',
                'modal' => 'edit',
                'foto' => $this->fakeNonImage(),
            ]))
            ->assertRedirect(route('admin.gallery.index', [
                'modal' => 'edit',
                'gallery' => $item->id,
            ]))
            ->assertSessionHasErrors('foto');

        $this->assertSame('Lama', $item->fresh()->judul);
    }

    public function test_superadmin_can_update_and_delete_gallery_item(): void
    {
        $item = $this->makeGalleryItem();
        Storage::disk('public')->put('gallery/lama.webp', 'lama');

        $this->actingAs($this->superadmin())
            ->put(route('admin.gallery.update', $item), $this->galleryPayload([
                'judul' => 'Baru',
                'kategori' => 'custom',
                'is_active' => '1',
            ]))
            ->assertRedirect(route('admin.gallery.index'));

        $item->refresh();

        $this->assertSame('Baru', $item->judul);
        $this->assertSame('custom', $item->kategori);
        Storage::disk('public')->assertMissing('gallery/lama.webp');
        Storage::disk('public')->assertExists($item->foto);

        $this->actingAs($this->superadmin())
            ->delete(route('admin.gallery.destroy', $item))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseCount('ms_gallery_items', 0);
    }

    // =====================================================================
    // Hak akses: About & Galeri HANYA superadmin
    // =====================================================================

    public function test_administrator_gets_403_on_gallery_routes(): void
    {
        $item = $this->makeGalleryItem();
        Storage::disk('public')->put('gallery/lama.webp', 'lama');

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.gallery.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.gallery.store'), $this->galleryPayload())->assertForbidden();
        $this->actingAs($admin)
            ->put(route('admin.gallery.update', $item), $this->galleryPayload(['judul' => 'Baru']))
            ->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.gallery.destroy', $item))->assertForbidden();

        // tidak ada satu pun yang tersimpan / terhapus
        $this->assertSame('Lama', $item->fresh()->judul);
        $this->assertDatabaseCount('ms_gallery_items', 1);
        Storage::disk('public')->assertExists('gallery/lama.webp');
    }

    public function test_administrator_does_not_see_konten_website_menu(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Konten Website')
            ->assertDontSee(route('admin.about.index'), false)
            ->assertDontSee(route('admin.gallery.index'), false);
    }

    public function test_superadmin_sees_konten_website_menu(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Konten Website')
            ->assertSee(route('admin.about.index'), false)
            ->assertSee(route('admin.gallery.index'), false);
    }

    public function test_superadmin_can_open_about_and_gallery_pages(): void
    {
        $this->actingAs($this->superadmin())->get(route('admin.about.index'))->assertOk();
        $this->actingAs($this->superadmin())->get(route('admin.about.create'))->assertOk();

        $this->makeGalleryItem();

        $this->actingAs($this->superadmin())
            ->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSee('modal-create', false)
            ->assertSee('modal-edit', false);
    }

    // =====================================================================
    // About — panel admin dipulihkan, HANYA superadmin yang boleh ubah
    // =====================================================================

    public function test_superadmin_can_create_about_profile(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.about.store'), [
                'hero_judul' => 'Judul Hero',
                'hero_deskripsi' => 'Deskripsi hero.',
                'tentang_judul' => 'Tentang Kami',
                'tentang_deskripsi' => 'Isi tentang.',
                'foto_hero' => $this->fakeJpg('hero.jpg'),
                'foto_story' => $this->fakeWebp('story.webp'),
            ])
            ->assertRedirect(route('admin.about.index'));

        $about = AboutProfile::firstOrFail();

        $this->assertSame('Judul Hero', $about->hero_judul);
        $this->assertTrue(str_ends_with($about->foto_hero, '.jpg'));
        Storage::disk('public')->assertExists($about->foto_hero);
        Storage::disk('public')->assertExists($about->foto_story);
    }

    public function test_non_image_about_photo_is_rejected(): void
    {
        $this->actingAs($this->superadmin())
            ->from(route('admin.about.create'))
            ->post(route('admin.about.store'), [
                'hero_judul' => 'Judul',
                'foto_hero' => $this->fakeNonImage(),
            ])
            ->assertRedirect(route('admin.about.create'))
            ->assertSessionHasErrors('foto_hero');

        $this->assertDatabaseCount('ms_about_profiles', 0);
    }

    public function test_superadmin_can_update_and_delete_about(): void
    {
        $about = AboutProfile::create(['hero_judul' => 'Lama']);
        Storage::disk('public')->put('about/lama.webp', 'lama');
        $about->update(['foto_hero' => 'about/lama.webp']);

        $this->actingAs($this->superadmin())
            ->put(route('admin.about.update', $about), [
                'hero_judul' => 'Baru',
                'foto_hero' => $this->fakeJpg('baru.jpg'),
            ])
            ->assertRedirect(route('admin.about.index'));

        $about->refresh();

        $this->assertSame('Baru', $about->hero_judul);
        Storage::disk('public')->assertMissing('about/lama.webp');
        Storage::disk('public')->assertExists($about->foto_hero);

        $this->actingAs($this->superadmin())
            ->delete(route('admin.about.destroy', $about))
            ->assertRedirect(route('admin.about.index'));

        $this->assertDatabaseCount('ms_about_profiles', 0);
    }

    public function test_administrator_gets_403_on_about_routes(): void
    {
        $about = AboutProfile::create(['hero_judul' => 'Lama']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.about.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.about.create'))->assertForbidden();
        $this->actingAs($admin)
            ->post(route('admin.about.store'), ['hero_judul' => 'Baru'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->put(route('admin.about.update', $about), ['hero_judul' => 'Baru'])
            ->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.about.destroy', $about))->assertForbidden();

        // tidak ada satu pun yang berubah
        $this->assertSame('Lama', $about->fresh()->hero_judul);
        $this->assertDatabaseCount('ms_about_profiles', 1);
    }

    public function test_about_and_gallery_routes_use_expected_names(): void
    {
        foreach ([
            'admin.about.index', 'admin.about.create', 'admin.about.store',
            'admin.about.edit', 'admin.about.update', 'admin.about.destroy',
            'admin.gallery.index', 'admin.gallery.store',
            'admin.gallery.update', 'admin.gallery.destroy',
        ] as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} seharusnya ada.");
        }

        // resource about sengaja tanpa 'show'
        $this->assertFalse(Route::has('admin.about.show'));

        // halaman publik tetap ada
        $this->assertTrue(Route::has('about'));
        $this->assertTrue(Route::has('gallery'));
    }
}
