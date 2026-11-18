<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CustomRequest;
use App\Models\Pelunasan;
use App\Models\Schedule;
use App\Models\TravelPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Tampilkan form pemesanan untuk paket travel.
     *
     * Paket Travel & Open Trip: pemilih jadwal, metode pembayaran (Full/DP).
     * Custom Travel: form permintaan custom tanpa jadwal fix.
     *
     * Catatan: struktur database tr_bookings tidak punya kolom untuk
     * payment_proof, payment_nominal, payment_method, admin_notes, dll.
     * Semua data disimpan ke kolom yang sudah ada saja.
     */
    public function create(TravelPackage $travelPackage, Request $request): View
    {
        $scheduleId = $request->query('schedule_id');
        $schedule = null;

        if ($scheduleId) {
            $schedule = Schedule::where('id', $scheduleId)
                ->where('package_id', $travelPackage->id)
                ->first();
        }

        $schedules = collect();
        if (in_array($travelPackage->kategori, Schedule::KATEGORI_JADWAL, true)) {
            $schedules = $travelPackage->schedules()
                ->where('status', '!=', 'dibatalkan')
                ->orderBy('tanggal_berangkat')
                ->get();
        }

        return view('booking.create', [
            'package' => $travelPackage,
            'schedule' => $schedule,
            'schedules' => $schedules,
        ]);
    }

    /**
     * Proses simpan pemesanan dari form booking.
     * Hanya menyimpan ke kolom yang sudah ada di tr_bookings.
     */
    public function store(Request $request): RedirectResponse
    {
        $package = TravelPackage::findOrFail($request->input('package_id'));

        $rules = [
            'package_id' => ['required', 'integer'],
            'nama_pemesan' => ['required', 'string', 'max:150'],
            'no_hp_pemesan' => ['required', 'string', 'regex:/^[0-9]{9,15}$/'],
            'email_pemesan' => ['required', 'email', 'max:150'],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];

        // Untuk Paket Travel & Open Trip: jadwal dan metode pembayaran wajib
        if (in_array($package->kategori, Schedule::KATEGORI_JADWAL, true)) {
            $rules['schedule_id'] = ['required', 'integer'];
            $rules['payment_method'] = ['required', 'string', 'in:full,dp'];
            $rules['bukti_transfer'] = ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
            $rules['nominal_bayar'] = ['required', 'numeric', 'min:0'];
        }

        $data = $request->validate($rules, [
            'package_id.required' => 'Paket wajib dipilih.',
            'schedule_id.required' => 'Jadwal keberangkatan wajib dipilih.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'bukti_transfer.required' => 'Bukti transfer wajib diunggah.',
            'bukti_transfer.file' => 'Bukti transfer harus berupa file.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berformat JPG, JPEG, PNG, atau WebP.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 4 MB.',
            'nominal_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'nominal_bayar.numeric' => 'Nominal pembayaran harus berupa angka.',
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'no_hp_pemesan.required' => 'No. WhatsApp pemesan wajib diisi.',
            'email_pemesan.required' => 'Email pemesan wajib diisi.',
            'jumlah_peserta.required' => 'Jumlah peserta wajib diisi.',
        ]);

        // Validasi kuota kursi di server sisi
        if (isset($data['schedule_id'])) {
            $schedule = Schedule::find($data['schedule_id']);
            if ($schedule && $schedule->sisaKursi() <= 0) {
                return back()
                    ->withInput()
                    ->withErrors(['schedule_id' => 'Maaf, kursi untuk jadwal ini sudah habis. Silakan pilih jadwal lain.']);
            }
        }

        // Hitung total harga
        $hargaPerOrang = (float) $package->harga_per_orang;
        $jumlahPeserta = (int) $data['jumlah_peserta'];
        $totalHarga = $hargaPerOrang * $jumlahPeserta;

        // Tentukan status berdasarkan metode pembayaran yang dipilih customer
        // status_pembayaran: belum_dp = belum bayar, dp = DP 50%, lunas = Full
        $statusPembayaran = 'belum_dp';
        if ($request->filled('payment_method')) {
            $statusPembayaran = $data['payment_method'] === 'full' ? 'lunas' : 'dp';
        }

        // Kolom wajib NOT NULL yang tidak punya default value di tr_bookings:
        // - ms_users_id_users = sama dengan user_id (foreign key ke ms_users.id)
        // - tr_schedules_package_id = package_id dari schedule (foreign key ke tr_schedules.package_id)
        //   untuk custom travel (tanpa schedule), gunakan package_id paket itu sendiri
        $schedulePackageId = $package->id;
        if (! empty($data['schedule_id'])) {
            $sched = Schedule::find($data['schedule_id']);
            if ($sched) {
                $schedulePackageId = $sched->package_id;
            }
        }

        // Upload bukti transfer ke storage/app/public/bookings/
        $buktiPath = null;
        if ($request->hasFile('bukti_transfer')) {
            $buktiPath = $request->file('bukti_transfer')->store('bookings', 'public');
        }

        $bookingData = [
            'user_id' => Auth::id(),
            'package_id' => $package->id,
            'schedule_id' => $data['schedule_id'] ?? null,
            'ms_users_id_users' => Auth::id(),
            'tr_schedules_package_id' => $schedulePackageId,
            'nama_pemesan' => $data['nama_pemesan'],
            'no_hp_pemesan' => $data['no_hp_pemesan'],
            'email_pemesan' => $data['email_pemesan'],
            'jumlah_peserta' => $jumlahPeserta,
            'total_harga' => $totalHarga,
            'status_pembayaran' => $statusPembayaran,
            'bukti_transfer' => $buktiPath,
            'nominal_bayar' => $data['nominal_bayar'] ?? null,
            'status_booking' => 'menunggu_verifikasi',
            'created_at' => now(),
        ];

        Booking::create($bookingData);

        return redirect()
            ->route('booking.history')
            ->with('success', 'Pemesanan berhasil dikirim dan menunggu verifikasi dari admin.');
    }

    /**
     * Riwayat pemesanan customer yang sedang login.
     *
     * Booking (Open Trip / Paket Travel) DIGABUNG dengan permintaan
     * Custom Trip / Carter supaya customer melihat semua pesanannya di
     * satu halaman, lengkap dengan status + alasan penolakannya.
     *
     * Filter tipe lewat query ?tipe= (open_trip | paket_travel | custom_trip);
     * nilai lain dianggap "Semua Pesanan".
     */
    public function history(Request $request): View
    {
        $tipeOptions = [
            '' => 'Semua Pesanan',
            'open_trip' => 'Open Trip',
            'paket_travel' => 'Paket Travel',
            'custom_trip' => 'Custom Trip',
        ];

        $tipe = (string) $request->query('tipe');
        if (! array_key_exists($tipe, $tipeOptions) || $tipe === '') {
            $tipe = '';
        }

        $bookings = Booking::where('user_id', Auth::id())
            ->with(['schedule.package', 'package'])
            ->latest()
            ->get();

        $customRequests = CustomRequest::where('user_id', Auth::id())
            ->with('package')
            ->latest()
            ->get();

        $totalAll = $bookings->count() + $customRequests->count();

        if ($tipe !== '') {
            $bookings = $bookings
                ->filter(fn (Booking $booking) => $booking->tipe === $tipe)
                ->values();

            // permintaan custom selalu berada di tipe custom_trip
            $customRequests = $tipe === 'custom_trip' ? $customRequests : collect();
        }

        // Digabung manual (spread), BUKAN Collection::merge(): merge() pada
        // Eloquent Collection meng-index baris lewat primary key, jadi
        // Booking id=1 dan CustomRequest id=1 saling menimpa walau beda model.
        $rows = collect([...$bookings->all(), ...$customRequests->all()])
            ->sortByDesc('created_at')
            ->values();

        return view('booking.history', [
            'rows' => $rows,
            'tipe' => $tipe,
            'tipeOptions' => $tipeOptions,
            'totalAll' => $totalAll,
        ]);
    }

    /**
     * Customer membatalkan pesanan miliknya sendiri.
     *
     * Hanya pesanan berstatus "menunggu verifikasi" atau "disetujui" yang
     * masih boleh dibatalkan (yang sudah selesai / ditolak tidak bisa).
     *
     * Kursi yang ditahan otomatis kembali ke kuota, karena kolom
     * "Terisi" pada jadwal dihitung ulang dari booking berstatus aktif
     * (lihat Schedule::getKursiTerisiAttribute).
     */
    public function cancel(Booking $booking): RedirectResponse
    {
        // keamanan: pesanan harus milik user yang sedang login
        if ((int) $booking->user_id !== (int) Auth::id()) {
            abort(403, 'Ini bukan pesanan kamu.');
        }

        if (! in_array($booking->status_booking, ['menunggu_verifikasi', 'disetujui'], true)) {
            return back()->with('error', 'Pesanan ini sudah tidak bisa dibatalkan.');
        }

        $booking->update(['status_booking' => 'dibatalkan']);

        return back()->with(
            'success',
            'Pesanan berhasil dibatalkan. Kursi yang ditahan sudah dikembalikan ke kuota.'
        );
    }

    /**
     * Halaman pelunasan sisa DP: rincian tagihan, QRIS, dan form unggah bukti.
     * Kalau bukti sebelumnya masih menunggu, tampilkan kartu status saja.
     */
    public function payRemaining(Booking $booking): View|RedirectResponse
    {
        // keamanan: pesanan harus milik user yang sedang login
        if ((int) $booking->user_id !== (int) Auth::id()) {
            abort(403, 'Ini bukan pesanan kamu.');
        }

        // bukti masih menunggu verifikasi — halaman terbuka, form dikunci
        $menunggu = $booking->pelunasan()->where('status', 'menunggu_verifikasi')->exists();

        if (! $menunggu) {
            $error = $this->cekBisaLunasi($booking);
            if ($error !== null) {
                return redirect()->route('booking.history')->with('error', $error);
            }
        }

        $booking->load('schedule.package');

        return view('booking.pelunasan', [
            'booking' => $booking,
            'sisa' => $booking->sisaPelunasan(),
            'hari' => $booking->hariKeberangkatan(),
            'deadline' => $booking->schedule?->tanggal_berangkat?->copy()->subDays(2),
            'pelunasan' => $booking->pelunasan()->first(),
            'adaMenunggu' => $menunggu,
        ]);
    }

    /**
     * Simpan bukti pelunasan. Booking tetap 'dp' sampai diverifikasi admin,
     * baru berubah jadi 'lunas'.
     */
    public function storePaymentRemaining(Request $request, Booking $booking): RedirectResponse
    {
        // keamanan: pesanan harus milik user yang sedang login
        if ((int) $booking->user_id !== (int) Auth::id()) {
            abort(403, 'Ini bukan pesanan kamu.');
        }

        if ($booking->pelunasan()->where('status', 'menunggu_verifikasi')->exists()) {
            return back()->with('error', 'Bukti pelunasan sebelumnya masih menunggu verifikasi admin.');
        }

        $error = $this->cekBisaLunasi($booking);
        if ($error !== null) {
            return back()->with('error', $error);
        }

        $sisa = $booking->sisaPelunasan();

        $data = $request->validate([
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'nominal_bayar' => ['required', 'numeric', 'min:1'],
        ], [
            'bukti_transfer.required' => 'Bukti transfer pelunasan wajib diunggah.',
            'bukti_transfer.file' => 'Bukti transfer harus berupa file.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berformat JPG, JPEG, PNG, atau WebP.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 4 MB.',
            'nominal_bayar.required' => 'Nominal pelunasan wajib diisi.',
            'nominal_bayar.numeric' => 'Nominal pelunasan harus berupa angka.',
            'nominal_bayar.min' => 'Nominal pelunasan harus lebih dari 0.',
        ]);

        if ((float) $data['nominal_bayar'] < $sisa) {
            return back()
                ->withInput()
                ->withErrors(['nominal_bayar' => 'Nominal kurang dari sisa pelunasan (Rp '.
                    number_format($sisa, 0, ',', '.').').']);
        }

        $buktiPath = $request->file('bukti_transfer')->store('bookings', 'public');

        Pelunasan::create([
            'booking_id' => $booking->id,
            'nominal_bayar' => $data['nominal_bayar'],
            'bukti_transfer' => $buktiPath,
            'status' => 'menunggu_verifikasi',
        ]);

        return redirect()
            ->route('booking.history')
            ->with('success', 'Bukti pelunasan berhasil dikirim dan menunggu verifikasi admin.');
    }

    /**
     * Cek booking masih boleh dilunasi. Balas pesan error, atau null kalau lolos.
     * Deadline = akhir hari H-2 (hari <= 1 dianggap sudah lewat).
     */
    private function cekBisaLunasi(Booking $booking): ?string
    {
        if ($booking->status_pembayaran === 'lunas') {
            return 'Pesanan ini sudah lunas.';
        }

        if ($booking->status_pembayaran !== 'dp') {
            return 'Pelunasan hanya tersedia untuk pesanan dengan metode DP.';
        }

        if ($booking->status_booking !== 'disetujui') {
            return 'Pesanan belum disetujui admin, sehingga belum bisa dilunasi.';
        }

        if (! $booking->schedule?->tanggal_berangkat) {
            return 'Pesanan ini tidak memiliki jadwal keberangkatan.';
        }

        if ($booking->hariKeberangkatan() <= 1) {
            return 'Batas pelunasan (H-2) sudah lewat. Silakan hubungi admin untuk informasi lebih lanjut.';
        }

        return null;
    }
}
