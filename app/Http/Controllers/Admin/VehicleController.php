<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Modul Kendaraan — CRUD data mandiri di tabel ms_vehicles.
 * Paket memakai kendaraan lewat kolom vehicle_id; edit sekali langsung
 * berlaku untuk semua paket pemakai.
 */
class VehicleController extends Controller
{
    /**
     * Daftar kendaraan + pencarian cepat (q) + filter tipe & kapasitas minimal.
     * Semua lewat GET supaya hasil filter bisa di-share / di-refresh.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        // tipe divalidasi dulu — selain opsi yang dikenal diabaikan
        $tipe = (string) $request->query('tipe');
        if (! in_array($tipe, Vehicle::TIPE_OPTIONS, true)) {
            $tipe = '';
        }

        $kapasitas = (int) $request->query('kapasitas');
        if ($kapasitas < 1) {
            $kapasitas = 0;
        }

        $vehicles = Vehicle::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhereHas('packages', fn ($pq) => $pq->where('nama_paket', 'like', "%{$search}%"));
                });
            })
            ->when($tipe !== '', fn ($query) => $query->where('tipe', $tipe))
            ->when($kapasitas > 0, fn ($query) => $query->where('kapasitas', '>=', $kapasitas))
            ->with(['packages' => fn ($query) => $query->withCount('schedules')])
            ->orderBy('nama')
            ->paginate(self::PER_PAGE);

        // jumlah filter aktif — badge di tombol Filter (q tidak dihitung,
        // kolom pencarian punya kotak sendiri)
        $activeFilterCount = count(array_filter(
            ['tipe' => $tipe, 'kapasitas' => $kapasitas > 0 ? (string) $kapasitas : ''],
            fn ($value) => $value !== ''
        ));

        // modal Edit: ?modal=edit&vehicle={id} dari redirect gagal validasi
        $editing = null;
        if ($request->query('modal') === 'edit') {
            $editing = Vehicle::find($request->query('vehicle'));
        }

        return view('admin.vehicles.index', [
            'vehicles' => $vehicles,
            'search' => $search,
            'tipe' => $tipe,
            'kapasitas' => $kapasitas,
            'activeFilterCount' => $activeFilterCount,
            'editing' => $editing,
            'tipeOptions' => Vehicle::TIPE_OPTIONS,
        ]);
    }

    /** Halaman detail kendaraan + daftar paket yang memakainya. */
    public function show(Vehicle $vehicle): View
    {
        // dipaginasi 10/halaman — header paket memakai ->total()
        $packages = $vehicle->packages()
            ->withCount('schedules')
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.vehicles.show', [
            'vehicle' => $vehicle,
            'packages' => $packages,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $data = $this->validatedData($request);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.vehicles.index');
        }

        Vehicle::create($data);

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        try {
            $data = $this->validatedData($request);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.vehicles.index', ['vehicle' => $vehicle->id]);
        }

        $vehicle->update($data);

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', 'Kendaraan berhasil diperbarui.');
    }

    /** Hapus hanya bila belum dipakai paket mana pun. */
    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $jumlahPaket = $vehicle->packages()->count();

        if ($jumlahPaket > 0) {
            return redirect()
                ->route('admin.vehicles.index')
                ->with('error', "Kendaraan {$vehicle->nama} masih dipakai {$jumlahPaket} paket — lepas dulu di Paket Wisata.");
        }

        $vehicle->delete();

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', 'Kendaraan berhasil dihapus.');
    }

    /** Aturan validasi dipakai bersama oleh store() dan update(). */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tipe' => ['required', Rule::in(Vehicle::TIPE_OPTIONS)],
            'kapasitas' => ['nullable', 'integer', 'min:1'],
        ], [
            'nama.required' => 'Nama kendaraan wajib diisi.',
            'tipe.required' => 'Tipe kendaraan wajib dipilih.',
            'tipe.in' => 'Tipe kendaraan tidak valid.',
        ]);
    }
}
