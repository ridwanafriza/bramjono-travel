<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AboutProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(): View
    {
        return view('admin.about.index', [
            'about' => AboutProfile::current(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        $about = AboutProfile::current();

        if ($about) {
            return redirect()
                ->route('admin.about.edit', $about)
                ->with('info', 'Profil About sudah ada. Silakan edit profil yang tersedia.');
        }

        return view('admin.about.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (AboutProfile::current()) {
            return redirect()
                ->route('admin.about.index')
                ->with('error', 'Profil About sudah ada. Gunakan tombol Edit.');
        }

        $data = $this->validatedData($request);

        if ($request->hasFile('foto_hero')) {
            $data['foto_hero'] = $request->file('foto_hero')->store('about', 'public');
        }

        if ($request->hasFile('foto_story')) {
            $data['foto_story'] = $request->file('foto_story')->store('about', 'public');
        }

        AboutProfile::create($data);

        return redirect()
            ->route('admin.about.index')
            ->with('success', 'Profil About berhasil ditambahkan.');
    }

    public function edit(AboutProfile $about): View
    {
        return view('admin.about.edit', [
            'about' => $about,
        ]);
    }

    public function update(Request $request, AboutProfile $about): RedirectResponse
    {
        $data = $this->validatedData($request);

        $data = $this->handlePhoto($request, $about, $data, 'foto_hero', 'hapus_foto_hero');
        $data = $this->handlePhoto($request, $about, $data, 'foto_story', 'hapus_foto_story');

        $about->update($data);

        return redirect()
            ->route('admin.about.index')
            ->with('success', 'Profil About berhasil diperbarui.');
    }

    public function destroy(AboutProfile $about): RedirectResponse
    {
        foreach (['foto_hero', 'foto_story'] as $field) {
            if ($about->{$field}) {
                Storage::disk('public')->delete($about->{$field});
            }
        }

        $about->delete();

        return redirect()
            ->route('admin.about.index')
            ->with('success', 'Profil About berhasil dihapus.');
    }

    /**
     * Ganti atau hapus satu foto About.
     */
    private function handlePhoto(Request $request, AboutProfile $about, array $data, string $fileField, string $hapusField): array
    {
        if ($request->hasFile($fileField)) {
            $baru = $request->file($fileField)->store('about', 'public');

            if ($about->{$fileField}) {
                Storage::disk('public')->delete($about->{$fileField});
            }

            $data[$fileField] = $baru;
        } elseif ($request->boolean($hapusField) && $about->{$fileField}) {
            Storage::disk('public')->delete($about->{$fileField});
            $data[$fileField] = null;
        }

        return $data;
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'hero_judul' => ['required', 'string', 'max:255'],
            'hero_deskripsi' => ['nullable', 'string'],
            'foto_hero' => ['nullable', 'image', 'mimes:webp', 'mimetypes:image/webp', 'max:4096'],
            'tentang_judul' => ['nullable', 'string', 'max:255'],
            'tentang_deskripsi' => ['nullable', 'string'],
            'foto_story' => ['nullable', 'image', 'mimes:webp', 'mimetypes:image/webp', 'max:4096'],
            'tahun_berdiri' => ['nullable', 'string', 'max:20'],
            'jenis_usaha' => ['nullable', 'string', 'max:100'],
            'area_layanan' => ['nullable', 'string', 'max:100'],
            'status_usaha' => ['nullable', 'string', 'max:50'],
            'legalitas_nib' => ['nullable', 'string'],
            'legalitas_izin' => ['nullable', 'string'],
            'legalitas_alamat' => ['nullable', 'string'],
            'nilai_judul' => ['nullable', 'string', 'max:255'],
            'nilai_deskripsi' => ['nullable', 'string'],
            'nilai_poin' => ['nullable', 'string'],
            'hapus_foto_hero' => ['nullable', 'boolean'],
            'hapus_foto_story' => ['nullable', 'boolean'],
        ], [
            'hero_judul.required' => 'Judul hero wajib diisi.',
            'hero_judul.max' => 'Judul hero maksimal 255 karakter.',
            'foto_hero.image' => 'Foto hero harus berupa gambar.',
            'foto_hero.mimes' => 'Foto hero harus berformat WebP.',
            'foto_hero.mimetypes' => 'Foto hero harus berformat WebP.',
            'foto_hero.max' => 'Ukuran foto hero maksimal 4 MB.',
            'foto_story.image' => 'Foto story harus berupa gambar.',
            'foto_story.mimes' => 'Foto story harus berformat WebP.',
            'foto_story.mimetypes' => 'Foto story harus berformat WebP.',
            'foto_story.max' => 'Ukuran foto story maksimal 4 MB.',
        ]);
    }
}
