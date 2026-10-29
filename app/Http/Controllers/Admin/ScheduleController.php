<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\TravelPackage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');
        $kategori = $request->query('kategori');

        $schedules = Schedule::query()
            ->with('package')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('package', function ($qq) use ($search) {
                        $qq->where('nama_paket', 'like', "%{$search}%");
                    })->orWhere('status', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($kategori !== null && $kategori !== '', function ($query) use ($kategori) {
                $query->whereHas('package', function ($qq) use ($kategori) {
                    $qq->where('kategori', $kategori);
                });
            })
            ->orderByDesc('tanggal_berangkat')
            ->get();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'search' => $search,
            'status' => $status,
            'kategori' => $kategori,
            'statusOptions' => Schedule::STATUS_LABELS,
            'kategoriOptions' => TravelPackage::KATEGORI_LABELS,
        ]);
    }

    public function create(Request $request): View
    {
        $packages = $this->jadwalPackages();

        $selectedPackageId = $request->query('package_id');
        if ($selectedPackageId !== null && ! $packages->contains('id', (int) $selectedPackageId)) {
            $selectedPackageId = null;
        }

        return view('admin.schedules.create', [
            'packages' => $packages,
            'statusOptions' => Schedule::STATUS_LABELS,
            'selectedPackageId' => $selectedPackageId !== null ? (int) $selectedPackageId : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateSchedule($request);

        Schedule::create($data);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal trip berhasil ditambahkan.');
    }

    public function show(Schedule $schedule): View
    {
        $schedule->load('package');

        return view('admin.schedules.show', [
            'schedule' => $schedule,
        ]);
    }

    public function edit(Schedule $schedule): View
    {
        $schedule->load('package');

        $packages = $this->jadwalPackages();

        // paket lama boleh sudah nonaktif, tetap tampil biar select tidak kosong
        if ($schedule->package && ! $packages->contains('id', $schedule->package_id)) {
            $packages->prepend($schedule->package);
        }

        return view('admin.schedules.edit', [
            'schedule' => $schedule,
            'packages' => $packages,
            'statusOptions' => Schedule::STATUS_LABELS,
        ]);
    }

    public function update(Request $request, Schedule $schedule)
    {
        $data = $this->validateSchedule($request, $schedule);

        $schedule->update($data);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal trip berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule)
    {
        // jadwal yang sudah punya booking tidak boleh dihapus
        // (biar riwayat pesanan customer tidak menggantung)
        if ($schedule->bookings()->exists()) {
            return back()->with(
                'error',
                'Jadwal ini sudah memiliki pemesanan dan tidak bisa dihapus. Ubah status menjadi "Dibatalkan" sebagai gantinya.'
            );
        }

        $schedule->delete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal trip berhasil dihapus.');
    }

    /**
     * Validasi bersama store & update.
     * Hanya paket berkategori jadwal fix (open_trip / paket_travel) yang boleh dipilih.
     */
    private function validateSchedule(Request $request, ?Schedule $schedule = null): array
    {
        $data = $request->validate([
            'package_id' => [
                'required',
                'integer',
                Rule::exists('ms_travel_packages', 'id')->where(function ($query) {
                    $query->whereIn('kategori', Schedule::KATEGORI_JADWAL);
                }),
            ],
            'tanggal_berangkat' => ['required', 'date'],
            'tanggal_pulang' => ['required', 'date', 'after_or_equal:tanggal_berangkat'],
            'kuota_kursi' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in(array_keys(Schedule::STATUS_LABELS))],
        ], [
            'package_id.required' => 'Paket wajib dipilih.',
            'package_id.exists' => 'Paket tidak valid atau kategori tidak mendukung jadwal.',
            'tanggal_berangkat.required' => 'Tanggal berangkat wajib diisi.',
            'tanggal_berangkat.date' => 'Tanggal berangkat tidak valid.',
            'tanggal_pulang.required' => 'Tanggal pulang wajib diisi.',
            'tanggal_pulang.date' => 'Tanggal pulang tidak valid.',
            'tanggal_pulang.after_or_equal' => 'Tanggal pulang tidak boleh sebelum tanggal berangkat.',
            'kuota_kursi.required' => 'Kuota kursi wajib diisi.',
            'kuota_kursi.integer' => 'Kuota kursi harus berupa angka.',
            'kuota_kursi.min' => 'Kuota kursi minimal 1.',
            'status.required' => 'Status jadwal wajib dipilih.',
            'status.in' => 'Status jadwal tidak valid.',
        ]);

        // saat edit: kuota tidak boleh kurang dari kursi yang sudah terisi
        $kursiTerisi = $schedule?->kursi_terisi ?? 0;
        if ((int) $data['kuota_kursi'] < $kursiTerisi) {
            throw ValidationException::withMessages([
                'kuota_kursi' => 'Kuota kursi tidak boleh kurang dari jumlah kursi terisi ('.$kursiTerisi.').',
            ]);
        }

        $data['kursi_terisi'] = $kursiTerisi;

        return $data;
    }

    /**
     * Paket aktif yang boleh punya jadwal (open_trip & paket_travel).
     */
    private function jadwalPackages()
    {
        return TravelPackage::query()
            ->where('is_active', true)
            ->whereIn('kategori', Schedule::KATEGORI_JADWAL)
            ->orderBy('nama_paket')
            ->get();
    }
}
