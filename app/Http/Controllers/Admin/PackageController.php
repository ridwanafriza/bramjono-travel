<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TravelPackage;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $kategori = (string) $request->query('kategori');

        // nilai status divalidasi dulu — selain 'aktif'/'nonaktif' diabaikan
        // (dulu select status tampil di view tapi tidak pernah diproses sama sekali)
        $status = (string) $request->query('status');
        if (! in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = '';
        }

        $packages = TravelPackage::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_paket', 'like', "%{$search}%")
                        ->orWhereHas('vehicle', fn ($vq) => $vq->where('nama', 'like', "%{$search}%"))
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when($kategori !== '', function ($query) use ($kategori) {
                $query->where('kategori', $kategori);
            })
            ->when($status !== '', function ($query) use ($status) {
                $query->where('is_active', $status === 'aktif');
            })
            ->withCount('schedules')
            ->with(['vehicle', 'schedules' => fn ($query) => $query->orderByDesc('tanggal_berangkat')])
            ->latest()
            ->paginate(self::PER_PAGE);

        // jumlah filter aktif — dipakai badge di tombol Filter (q tidak dihitung,
        // kolom pencarian punya kotak sendiri)
        $activeFilterCount = count(array_filter(
            ['kategori' => $kategori, 'status' => $status],
            fn ($value) => $value !== ''
        ));

        // modal Edit: ?modal=edit&package={id} dari redirect gagal validasi
        $editing = null;
        if ($request->query('modal') === 'edit') {
            $editing = TravelPackage::find($request->query('package'));
        }

        return view('admin.packages.index', [
            'packages' => $packages,
            'search' => $search,
            'kategori' => $kategori,
            'status' => $status,
            'activeFilterCount' => $activeFilterCount,
            'editing' => $editing,
            'kategoriOptions' => TravelPackage::KATEGORI_LABELS,
            'opsiMakanOptions' => TravelPackage::OPSI_MAKAN_LABELS,
            'vehicleOptions' => Vehicle::query()->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create', [
            'kategoriOptions' => TravelPackage::KATEGORI_LABELS,
            'opsiMakanOptions' => TravelPackage::OPSI_MAKAN_LABELS,
            'vehicleOptions' => Vehicle::query()->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $this->validatedData($request);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.packages.index');
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('foto_destinasi')) {
            $data['foto_destinasi'] = $request->file('foto_destinasi')->store('packages', 'public');
        }

        TravelPackage::create($data);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket travel berhasil ditambahkan.');
    }

    public function show(TravelPackage $package): View
    {
        // jadwal dipaginasi (maks 10/halaman) supaya detail paket yang
        // jadwalnya banyak tidak membuat halaman scroll panjang
        $schedules = $package->schedules()
            ->orderBy('tanggal_berangkat')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.packages.show', [
            'package' => $package,
            'schedules' => $schedules,
        ]);
    }

    public function edit(TravelPackage $package): View
    {
        return view('admin.packages.edit', [
            'package' => $package,
            'kategoriOptions' => TravelPackage::KATEGORI_LABELS,
            'opsiMakanOptions' => TravelPackage::OPSI_MAKAN_LABELS,
            'vehicleOptions' => Vehicle::query()->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, TravelPackage $package)
    {
        try {
            $data = $this->validatedData($request);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.packages.index', ['package' => $package->id]);
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('foto_destinasi')) {
            $fotoBaru = $request->file('foto_destinasi')->store('packages', 'public');

            if ($package->foto_destinasi) {
                Storage::disk('public')->delete($package->foto_destinasi);
            }

            $data['foto_destinasi'] = $fotoBaru;
        } elseif ($request->boolean('hapus_foto') && $package->foto_destinasi) {
            Storage::disk('public')->delete($package->foto_destinasi);
            $data['foto_destinasi'] = null;
        }

        $package->update($data);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket travel berhasil diperbarui.');
    }

    public function destroy(TravelPackage $package)
    {
        // FK memakai RESTRICT: paket yang sudah punya jadwal atau booking
        // tidak boleh dihapus supaya riwayat transaksi tetap utuh.
        if ($package->schedules()->exists() || Booking::where('package_id', $package->id)->exists()) {
            return back()->with('error', 'Paket tidak bisa dihapus karena sudah memiliki jadwal atau booking. Nonaktifkan paket ini saja.');
        }

        if ($package->foto_destinasi) {
            Storage::disk('public')->delete($package->foto_destinasi);
        }

        $package->delete();

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket travel berhasil dihapus.');
    }

    /**
     * Aturan validasi dipakai bersama oleh store() dan update().
     */
    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'nama_paket' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(TravelPackage::KATEGORI_LABELS))],
            'deskripsi' => ['nullable', 'string'],
            'foto_destinasi' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:4096',
            ],
            'tingkat_budget' => ['nullable', 'integer', 'min:1'],
            'opsi_makan' => ['nullable', Rule::in(array_keys(TravelPackage::OPSI_MAKAN_LABELS))],
            'minimal_peserta' => ['nullable', 'integer', 'min:1'],
            'harga_per_orang' => ['required', 'numeric', 'min:0'],
            // Batas atas estimasi hanya untuk custom; paket lain diisi NULL.
            'harga_estimasi_max' => array_filter([
                'nullable',
                'numeric',
                'min:0',
                $request->input('kategori') === 'custom' ? 'gte:harga_per_orang' : null,
            ]),
            'vehicle_id' => ['nullable', 'integer', Rule::exists('ms_vehicles', 'id')],
            'nama_hotel' => ['nullable', 'string', 'max:150'],
            'kategori_hotel' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'hapus_foto' => ['nullable', 'boolean'],
        ], [
            'nama_paket.required' => 'Nama paket wajib diisi.',
            'kategori.required' => 'Kategori paket wajib diisi.',
            'kategori.in' => 'Kategori paket tidak valid.',
            'harga_per_orang.required' => 'Harga per orang wajib diisi.',
            'harga_per_orang.numeric' => 'Harga per orang harus berupa angka.',
            'harga_estimasi_max.numeric' => 'Estimasi harga maksimum harus berupa angka.',
            'harga_estimasi_max.gte' => 'Estimasi harga maksimum tidak boleh lebih kecil dari harga mulai.',
            'foto_destinasi.image' => 'Foto destinasi harus berupa gambar.',
            'foto_destinasi.mimes' => 'Foto destinasi harus berformat JPG, JPEG, PNG, atau WebP.',
            'foto_destinasi.mimetypes' => 'Foto destinasi harus berformat JPG, JPEG, PNG, atau WebP.',
            'foto_destinasi.max' => 'Ukuran foto destinasi maksimal 4 MB.',
        ]);

        if (($data['kategori'] ?? null) !== 'custom') {
            $data['harga_estimasi_max'] = null;
        }

        return $data;
    }
}
