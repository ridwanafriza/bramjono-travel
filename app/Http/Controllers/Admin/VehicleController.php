<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TravelPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Modul Kendaraan — menampilkan kendaraan yang tercatat pada paket travel.
 *
 * Keputusan struktur data: TIDAK ada tabel ms_vehicles. Data kendaraan
 * (nama_kendaraan, tipe_kendaraan, kapasitas_kendaraan) disimpan per paket
 * di tabel ms_travel_packages, jadi halaman ini membaca dan MENGOLOMPOKKAN
 * kolom-kolom tersebut — paket yang memakai kendaraan sama digabung jadi
 * satu baris.
 *
 * Karena datanya milik paket, aksi di halaman ini mengarahkan admin ke
 * halaman Paket Wisata (edit / cari paket pemakai kendaraan tersebut),
 * bukan CRUD kendaraan terpisah.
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
        if (! in_array($tipe, TravelPackage::TIPE_KENDARAAN_OPTIONS, true)) {
            $tipe = '';
        }

        $kapasitas = (int) $request->query('kapasitas');
        if ($kapasitas < 1) {
            $kapasitas = 0;
        }

        $packages = TravelPackage::query()
            ->whereNotNull('nama_kendaraan')
            ->where('nama_kendaraan', '!=', '')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_kendaraan', 'like', "%{$search}%")
                        ->orWhere('nama_paket', 'like', "%{$search}%");
                });
            })
            ->when($tipe !== '', fn ($query) => $query->where('tipe_kendaraan', $tipe))
            ->when($kapasitas > 0, fn ($query) => $query->where('kapasitas_kendaraan', '>=', $kapasitas))
            ->orderBy('nama_kendaraan')
            ->orderBy('nama_paket')
            ->get();

        // jumlah filter aktif — badge di tombol Filter (q tidak dihitung,
        // kolom pencarian punya kotak sendiri)
        $activeFilterCount = count(array_filter(
            ['tipe' => $tipe, 'kapasitas' => $kapasitas > 0 ? (string) $kapasitas : ''],
            fn ($value) => $value !== ''
        ));

        return view('admin.vehicles.index', [
            'vehicles' => $this->groupByVehicle($packages),
            'search' => $search,
            'tipe' => $tipe,
            'kapasitas' => $kapasitas,
            'activeFilterCount' => $activeFilterCount,
            'tipeOptions' => TravelPackage::TIPE_KENDARAAN_OPTIONS,
        ]);
    }

    /**
     * Gabungkan paket yang memakai kendaraan sama (nama + tipe + kapasitas
     * identik) menjadi satu entri kendaraan.
     *
     * @return Collection<int, array{nama: string, tipe: string, kapasitas: int|null, packages: Collection, jumlah_paket: int, paket_aktif: int}>
     */
    private function groupByVehicle(Collection $packages): Collection
    {
        return $packages
            ->groupBy(fn ($package) => implode('|', [
                mb_strtolower(trim((string) $package->nama_kendaraan)),
                (string) $package->tipe_kendaraan,
                (string) $package->kapasitas_kendaraan,
            ]))
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'nama' => trim((string) $first->nama_kendaraan),
                    'tipe' => $first->tipe_kendaraan ?: 'Lainnya',
                    'kapasitas' => $first->kapasitas_kendaraan,
                    'packages' => $group->values(),
                    'jumlah_paket' => $group->count(),
                    'paket_aktif' => $group->where('is_active', true)->count(),
                ];
            })
            ->sortBy([['nama', 'asc'], ['tipe', 'asc']])
            ->values();
    }
}
