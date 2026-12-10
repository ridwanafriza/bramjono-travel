<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomRequest;
use App\Models\Schedule;
use App\Models\TravelPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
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

        // rentang tanggal keberangkatan, format YYYY-MM-DD
        $berangkatFrom = $this->dateParam($request, 'berangkat_from');
        $berangkatTo = $this->dateParam($request, 'berangkat_to');

        $schedules = Schedule::query()
            ->with('package')
            ->withCount('bookings')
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
            ->when($berangkatFrom !== '', function ($query) use ($berangkatFrom) {
                $query->whereDate('tanggal_berangkat', '>=', $berangkatFrom);
            })
            ->when($berangkatTo !== '', function ($query) use ($berangkatTo) {
                $query->whereDate('tanggal_berangkat', '<=', $berangkatTo);
            })
            ->orderByDesc('tanggal_berangkat')
            ->paginate(self::PER_PAGE);

        // paket sudah terpilih dari link "Tambah Jadwal" di halaman detail paket
        $selectedPackageId = $request->query('package_id');

        // modal Edit: ?modal=edit&schedule={id} dari tombol Edit / redirect gagal validasi
        $editing = null;
        if ($request->query('modal') === 'edit') {
            $editing = Schedule::with('package')->find($request->query('schedule'));
        }

        // permintaan Custom Trip / Carter — daftar terpisah, page name khusus
        // biar tidak tabrakan dengan paginasi tabel jadwal di atasnya
        $customRequests = CustomRequest::query()
            ->with(['user', 'package', 'handler'])
            ->orderByDesc('created_at')
            ->paginate(self::PER_PAGE, ['*'], 'custom_page');

        // modal Ubah Status permintaan: ?modal=custom&custom={id}
        $editingCustom = null;
        if ($request->query('modal') === 'custom') {
            $editingCustom = CustomRequest::find($request->query('custom'));
        }

        $packages = $this->jadwalPackages();

        // paket lama boleh sudah nonaktif, tetap ditambahkan biar select tidak kosong
        $editPackages = $packages->merge(
            TravelPackage::query()
                ->whereIn('id', $schedules->pluck('package_id'))
                ->whereNotIn('id', $packages->pluck('id'))
                ->get()
        );
        if ($editing?->package && ! $editPackages->contains('id', $editing->package_id)) {
            $editPackages->prepend($editing->package);
        }

        if ($selectedPackageId !== null && ! $packages->contains('id', (int) $selectedPackageId)) {
            $selectedPackageId = null;
        }

        // jumlah filter aktif — badge di tombol Filter (q tidak dihitung)
        $activeFilterCount = count(array_filter([
            'kategori' => (string) $kategori,
            'status' => (string) $status,
            'berangkat_from' => $berangkatFrom,
            'berangkat_to' => $berangkatTo,
        ], fn ($value) => $value !== ''));

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'search' => $search,
            'status' => $status,
            'kategori' => $kategori,
            'berangkatFrom' => $berangkatFrom,
            'berangkatTo' => $berangkatTo,
            'activeFilterCount' => $activeFilterCount,
            'statusOptions' => Schedule::STATUS_LABELS,
            'kategoriOptions' => TravelPackage::KATEGORI_LABELS,
            'packages' => $packages,
            'editPackages' => $editPackages,
            'editing' => $editing,
            'selectedPackageId' => $selectedPackageId !== null ? (int) $selectedPackageId : null,
            'customRequests' => $customRequests,
            'editingCustom' => $editingCustom,
            'customStatusOptions' => CustomRequest::STATUS_LABELS,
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
        try {
            $data = $this->validateSchedule($request);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.schedules.index');
        }

        $schedule = Schedule::create($data);

        // jadwal baru belum punya booking -> status disinkronkan ke kenyataan
        // (kecuali admin sengaja memilih "Dibatalkan", lihat Schedule::syncStatus)
        $schedule->syncStatus();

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

        return view('admin.schedules.edit', [
            'schedule' => $schedule,
            'packages' => $this->jadwalPackages($schedule),
            'statusOptions' => Schedule::STATUS_LABELS,
        ]);
    }

    public function update(Request $request, Schedule $schedule)
    {
        try {
            $data = $this->validateSchedule($request, $schedule);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.schedules.index', ['schedule' => $schedule->id]);
        }

        $schedule->update($data);

        // kuota / tanggal berubah -> status jadwal (tersedia/hampir_penuh/penuh)
        // dihitung ulang dari booking yang menahan kursi
        $schedule->syncStatus();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal trip berhasil diperbarui.');
    }

    /**
     * Ubah status permintaan Custom Trip / Carter dari modal di halaman Jadwal.
     * Kolom handled_by otomatis diisi admin yang mengubah statusnya.
     *
     * Status "ditolak" wajib menyertakan alasan supaya customer tahu
     * kenapa permintaannya ditolak (tampil di riwayat pesanannya).
     * Alasan otomatis dikosongkan kalau statusnya bukan ditolak.
     */
    public function updateCustomStatus(Request $request, CustomRequest $customRequest)
    {
        try {
            $data = $request->validate([
                'status' => ['required', Rule::in(array_keys(CustomRequest::STATUS_LABELS))],
                'alasan' => ['required_if:status,ditolak', 'nullable', 'string', 'max:500'],
            ], [
                'status.required' => 'Status wajib dipilih.',
                'status.in' => 'Status tidak valid.',
                'alasan.required_if' => 'Alasan penolakan wajib diisi saat status Ditolak.',
                'alasan.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]);
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'admin.schedules.index', ['custom' => $customRequest->id]);
        }

        // Set eksplisit: status/alasan_penolakan/handled_by tidak fillable,
        // supaya tidak bisa ikut terisi lewat mass assignment.
        $customRequest->status = $data['status'];
        $customRequest->alasan_penolakan = $data['status'] === 'ditolak' ? ($data['alasan'] ?? null) : null;
        $customRequest->handled_by = $request->user()?->id;
        $customRequest->save();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Status permintaan custom trip berhasil diperbarui.');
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

        // saat edit: kuota tidak boleh kurang dari kursi yang sudah terisi.
        // $schedule->kursi_terisi dihitung dari pemesanan
        // (lihat Schedule::getKursiTerisiAttribute), bukan kolom tersimpan.
        $kursiTerisi = $schedule?->kursi_terisi ?? 0;
        if ((int) $data['kuota_kursi'] < $kursiTerisi) {
            throw ValidationException::withMessages([
                'kuota_kursi' => 'Kuota kursi tidak boleh kurang dari jumlah kursi terisi ('.$kursiTerisi.').',
            ]);
        }

        // Kolom legacy ms_travel_packages_id: tidak ada di migration, tapi masih
        // ada di sebagian database dan bisa berupa NOT NULL tanpa default.
        // Kalau tidak diisi, insert gagal: "Field 'ms_travel_packages_id'
        // doesn't have a default value". Isi dari package_id agar tetap sinkron.
        static $hasLegacyColumn = null;
        if ($hasLegacyColumn ??= Schema::hasColumn('tr_schedules', 'ms_travel_packages_id')) {
            $data['ms_travel_packages_id'] = (int) $data['package_id'];
        }

        return $data;
    }

    /**
     * Paket aktif yang boleh punya jadwal (open_trip & paket_travel).
     * Paket lama saat edit tetap disisipkan biar select tidak kosong.
     */
    private function jadwalPackages(?Schedule $schedule = null)
    {
        $packages = TravelPackage::query()
            ->where('is_active', true)
            ->whereIn('kategori', Schedule::KATEGORI_JADWAL)
            ->orderBy('nama_paket')
            ->get();

        if ($schedule?->package && ! $packages->contains('id', $schedule->package_id)) {
            $packages->prepend($schedule->package);
        }

        return $packages;
    }
}
