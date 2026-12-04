<?php

namespace App\Http\Controllers;

use App\Models\AboutProfile;
use App\Models\GalleryItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about', [
            'about' => AboutProfile::current(),
        ]);
    }

    public function gallery(Request $request): View
    {
        // filter kategori lewat URL (mis. /galeri?kategori=trip) — nilai lain diabaikan
        $kategori = (string) $request->query('kategori');
        if (! array_key_exists($kategori, GalleryItem::KATEGORI_LABELS)) {
            $kategori = '';
        }

        $items = GalleryItem::query()
            ->active()
            ->when($kategori !== '', fn ($query) => $query->where('kategori', $kategori))
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->paginate(6)
            ->withQueryString();

        // foto hero diambil dari item pertama (bukan item halaman aktif) supaya
        // tidak berubah saat pindah halaman
        $hero = GalleryItem::query()
            ->active()
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->first();

        return view('pages.gallery', [
            'items' => $items,
            'kategori' => $kategori,
            'kategoriOptions' => GalleryItem::KATEGORI_LABELS,
            'heroImage' => $hero?->foto_url,
        ]);
    }
}
