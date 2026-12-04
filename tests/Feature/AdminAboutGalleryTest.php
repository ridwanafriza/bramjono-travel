<?php

namespace Tests\Feature;

use App\Models\AboutProfile;
use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    private function admin(): User
    {
        return User::factory()->create(['role' => 'administrator']);
    }

    private function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    public function test_admin_can_create_about_profile_with_webp(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.about.store'), [
                'hero_judul' => 'Judul Hero',
                'hero_deskripsi' => 'Deskripsi hero.',
                'tentang_judul' => 'Tentang Kami',
                'tentang_deskripsi' => 'Isi tentang.',
                'foto_hero' => $this->fakeWebp('hero.webp'),
                'foto_story' => $this->fakeWebp('story.webp'),
            ])
            ->assertRedirect(route('admin.about.index'));

        $about = AboutProfile::firstOrFail();

        $this->assertSame('Judul Hero', $about->hero_judul);
        Storage::disk('public')->assertExists($about->foto_hero);
        Storage::disk('public')->assertExists($about->foto_story);
    }

    public function test_non_webp_about_photo_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.about.create'))
            ->post(route('admin.about.store'), [
                'hero_judul' => 'Judul',
                'foto_hero' => UploadedFile::fake()->createWithContent('hero.png', 'bukan gambar'),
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
                'foto_hero' => $this->fakeWebp('baru.webp'),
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

    public function test_admin_can_create_gallery_item_with_webp(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.gallery.store'), [
                'judul' => 'Foto Bromo',
                'deskripsi' => 'Sunrise.',
                'kategori' => 'trip',
                'urutan' => 1,
                'is_active' => '1',
                'foto' => $this->fakeWebp('bromo.webp'),
            ])
            ->assertRedirect(route('admin.gallery.index'));

        $item = GalleryItem::firstOrFail();

        $this->assertSame('Foto Bromo', $item->judul);
        $this->assertSame('trip', $item->kategori);
        Storage::disk('public')->assertExists($item->foto);
    }

    public function test_gallery_requires_webp_on_create(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.gallery.store'), [
                'judul' => 'Foto',
                'kategori' => 'trip',
                'modal' => 'create',
                'foto' => UploadedFile::fake()->createWithContent('foto.png', 'bukan gambar'),
            ])
            ->assertRedirect(route('admin.gallery.index', ['modal' => 'create']))
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('ms_gallery_items', 0);
    }

    public function test_invalid_gallery_photo_on_edit_reopens_modal(): void
    {
        $item = GalleryItem::create([
            'judul' => 'Lama',
            'kategori' => 'trip',
            'foto' => 'gallery/lama.webp',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.gallery.update', $item), [
                'judul' => 'Baru',
                'kategori' => 'trip',
                'modal' => 'edit',
                'foto' => UploadedFile::fake()->createWithContent('foto.png', 'bukan gambar'),
            ])
            ->assertRedirect(route('admin.gallery.index', [
                'modal' => 'edit',
                'gallery' => $item->id,
            ]))
            ->assertSessionHasErrors('foto');
    }

    public function test_admin_can_update_and_delete_gallery_item(): void
    {
        $item = GalleryItem::create([
            'judul' => 'Lama',
            'kategori' => 'trip',
            'foto' => 'gallery/lama.webp',
            'is_active' => true,
        ]);
        Storage::disk('public')->put('gallery/lama.webp', 'lama');

        $this->actingAs($this->admin())
            ->put(route('admin.gallery.update', $item), [
                'judul' => 'Baru',
                'kategori' => 'custom',
                'foto' => $this->fakeWebp('baru.webp'),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.gallery.index'));

        $item->refresh();

        $this->assertSame('Baru', $item->judul);
        $this->assertSame('custom', $item->kategori);
        Storage::disk('public')->assertMissing('gallery/lama.webp');
        Storage::disk('public')->assertExists($item->foto);

        $this->actingAs($this->admin())
            ->delete(route('admin.gallery.destroy', $item))
            ->assertRedirect(route('admin.gallery.index'));

        $this->assertDatabaseCount('ms_gallery_items', 0);
    }

    public function test_admin_content_pages_render(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.about.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.about.create'))->assertOk();

        $this->actingAs($admin)->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSee('modal-create', false)
            ->assertSee('modal-edit', false);

        $about = AboutProfile::create(['hero_judul' => 'Judul']);
        $this->actingAs($admin)->get(route('admin.about.edit', $about))->assertOk();

        GalleryItem::create([
            'judul' => 'Foto',
            'kategori' => 'trip',
            'foto' => 'gallery/foto.webp',
            'is_active' => true,
        ]);
        $this->actingAs($admin)->get(route('admin.gallery.index'))->assertOk();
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
}
