<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $kategori = (string) $request->query('kategori');

        $status = (string) $request->query('status');
        if (! in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = '';
        }

        $items = GalleryItem::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when($kategori !== '', fn ($query) => $query->where('kategori', $kategori))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'aktif'))
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        $activeFilterCount = count(array_filter([
            'kategori' => $kategori,
            'status' => $status,
        ], fn ($value) => $value !== ''));

        // modal Edit: ?modal=edit&gallery={id} dari redirect gagal validasi
        $editing = null;
        if ($request->query('modal') === 'edit') {
            $editing = GalleryItem::find($request->query('gallery'));
        }

        return view('admin.gallery.index', [
            'items' => $items,
            'search' => $search,
            'kategori' => $kategori,
            'status' => $status,
            'activeFilterCount' => $activeFilterCount,
            'editing' => $editing,
            'kategoriOptions' => GalleryItem::KATEGORI_LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $data = $this->validatedData($request, requirePhoto: true);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.gallery.index');
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('gallery', 'public');
        }

        GalleryItem::create($data);

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function update(Request $request, GalleryItem $gallery): RedirectResponse
    {
        try {
            $data = $this->validatedData($request, requirePhoto: false);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.gallery.index', ['gallery' => $gallery->id]);
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('foto')) {
            $baru = $request->file('foto')->store('gallery', 'public');

            if ($gallery->foto) {
                Storage::disk('public')->delete($gallery->foto);
            }

            $data['foto'] = $baru;
        }

        $gallery->update($data);

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Foto galeri berhasil diperbarui.');
    }

    public function destroy(GalleryItem $gallery): RedirectResponse
    {
        if ($gallery->foto) {
            Storage::disk('public')->delete($gallery->foto);
        }

        $gallery->delete();

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Foto galeri berhasil dihapus.');
    }

    private function validatedData(Request $request, bool $requirePhoto): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'kategori' => ['required', Rule::in(array_keys(GalleryItem::KATEGORI_LABELS))],
            'foto' => $requirePhoto
                ? ['required', 'image', 'mimes:webp', 'mimetypes:image/webp', 'max:4096']
                : ['nullable', 'image', 'mimes:webp', 'mimetypes:image/webp', 'max:4096'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul maksimal 150 karakter.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori tidak valid.',
            'foto.required' => 'Foto wajib diunggah.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat WebP.',
            'foto.mimetypes' => 'Foto harus berformat WebP.',
            'foto.max' => 'Ukuran foto maksimal 4 MB.',
        ]);
    }
}
