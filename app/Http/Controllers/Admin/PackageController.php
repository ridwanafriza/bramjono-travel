<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TravelPackage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $kategori = $request->query('kategori');

        $packages = TravelPackage::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_paket', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when($kategori, function ($query) use ($kategori) {
                $query->where('kategori', $kategori);
            })
            ->withCount('schedules')
            ->latest()
            ->get();

        return view('admin.packages.index', [
            'packages' => $packages,
            'search' => $search,
            'kategori' => $kategori,
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create', [
            'kategoriOptions' => TravelPackage::KATEGORI_LABELS,
            'opsiMakanOptions' => TravelPackage::OPSI_MAKAN_LABELS,
            'tipeKendaraanOptions' => TravelPackage::TIPE_KENDARAAN_OPTIONS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_paket' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(TravelPackage::KATEGORI_LABELS))],
            'deskripsi' => ['nullable', 'string'],
            'tingkat_budget' => ['nullable', 'integer', 'min:1'],
            'opsi_makan' => ['nullable', Rule::in(array_keys(TravelPackage::OPSI_MAKAN_LABELS))],
            'minimal_peserta' => ['nullable', 'integer', 'min:1'],
            'harga_per_orang' => ['required', 'numeric', 'min:0'],
            'nama_kendaraan' => ['nullable', 'string', 'max:100'],
            'tipe_kendaraan' => ['nullable', Rule::in(TravelPackage::TIPE_KENDARAAN_OPTIONS)],
            'kapasitas_kendaraan' => ['nullable', 'integer', 'min:1'],
            'nama_hotel' => ['nullable', 'string', 'max:150'],
            'kategori_hotel' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_paket.required' => 'Nama paket wajib diisi.',
            'kategori.required' => 'Kategori paket wajib diisi.',
            'kategori.in' => 'Kategori paket tidak valid.',
            'harga_per_orang.required' => 'Harga per orang wajib diisi.',
            'harga_per_orang.numeric' => 'Harga per orang harus berupa angka.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        TravelPackage::create($data);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket travel berhasil ditambahkan.');
    }

    public function show(TravelPackage $package): View
    {
        $package->load('schedules');

        return view('admin.packages.show', compact('package'));
    }

    public function edit(TravelPackage $package): View
    {
        return view('admin.packages.edit', [
            'package' => $package,
            'kategoriOptions' => TravelPackage::KATEGORI_LABELS,
            'opsiMakanOptions' => TravelPackage::OPSI_MAKAN_LABELS,
            'tipeKendaraanOptions' => TravelPackage::TIPE_KENDARAAN_OPTIONS,
        ]);
    }

    public function update(Request $request, TravelPackage $package)
    {
        $data = $request->validate([
            'nama_paket' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(TravelPackage::KATEGORI_LABELS))],
            'deskripsi' => ['nullable', 'string'],
            'tingkat_budget' => ['nullable', 'integer', 'min:1'],
            'opsi_makan' => ['nullable', Rule::in(array_keys(TravelPackage::OPSI_MAKAN_LABELS))],
            'minimal_peserta' => ['nullable', 'integer', 'min:1'],
            'harga_per_orang' => ['required', 'numeric', 'min:0'],
            'nama_kendaraan' => ['nullable', 'string', 'max:100'],
            'tipe_kendaraan' => ['nullable', Rule::in(TravelPackage::TIPE_KENDARAAN_OPTIONS)],
            'kapasitas_kendaraan' => ['nullable', 'integer', 'min:1'],
            'nama_hotel' => ['nullable', 'string', 'max:150'],
            'kategori_hotel' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $package->update($data);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket travel berhasil diperbarui.');
    }

    public function destroy(TravelPackage $package)
    {
        $package->delete();

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket travel berhasil dihapus.');
    }
}
