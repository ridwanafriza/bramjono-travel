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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
    public function create(TravelPackage $travelPackage, Request $request): View|RedirectResponse
    {
        // Paket custom tidak punya jadwal, sedangkan tr_bookings.schedule_id
        // wajib diisi. Jalur pesannya lewat form /custom-travel.
        if ($travelPackage->kategori === 'custom') {
            return redirect()
                ->route('packages.custom-travel', ['package_id' => $travelPackage->id])
                ->with('info', 'Paket custom dipesan lewat form permintaan di bawah ini.');
        }

        if (! $travelPackage->is_active) {
            return redirect()
                ->route('packages.index')
                ->with('error', 'Paket ini sedang tidak tersedia.');
        }

        $scheduleId = $request->query('schedule_id');
        $schedule = null;

        if ($scheduleId) {
            $schedule = Schedule::where('id', $scheduleId)
                ->where('package_id', $travelPackage->id)
                ->where('status', '!=', 'dibatalkan')
                ->whereDate('tanggal_berangkat', '>=', today())
                ->first();
        }

        $schedules = collect();
        if (in_array($travelPackage->kategori, Schedule::KATEGORI_JADWAL, true)) {
            $schedules = $travelPackage->schedules()
                ->where('status', '!=', 'dibatalkan')
                ->whereDate('tanggal_berangkat', '>=', today())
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

        // Paket custom tidak boleh masuk tr_bookings (lihat create()).
        if ($package->kategori === 'custom') {
            return redirect()
                ->route('packages.custom-travel', ['package_id' => $package->id])
                ->with('info', 'Paket custom dipesan lewat form permintaan di halaman ini.');
        }

        if (! $package->is_active) {
            return redirect()
                ->route('packages.index')
                ->with('error', 'Paket ini sedang tidak tersedia.');
        }

        $data = $request->validate([
            'package_id' => ['required', 'integer'],
            'schedule_id' => ['required', 'integer'],
            'nama_pemesan' => ['required', 'string', 'max:150'],
            'no_hp_pemesan' => ['required', 'string', 'regex:/^[0-9]{9,15}$/'],
            'email_pemesan' => ['required', 'email', 'max:150'],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'catatan_tambahan' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'string', 'in:full,dp'],
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            // min:1 — Rp0 tidak masuk akal dan bikin status "lunas" palsu.
            // max mengikuti batas kolom DECIMAL(12,2).
            'nominal_bayar' => ['required', 'numeric', 'min:1', 'max:9999999999'],
        ], [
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

        // Validasi minimal peserta paket — dicek SEBELUM upload bukti transfer
        // supaya file tidak tersimpan percuma saat pesanan ditolak.
        // Paket tanpa minimal_peserta (null) bebas berapa pun jumlahnya.
        $jumlahPeserta = (int) $data['jumlah_peserta'];
        $minimalPeserta = $package->minimal_peserta ? (int) $package->minimal_peserta : null;

        if ($minimalPeserta !== null && $jumlahPeserta < $minimalPeserta) {
            return back()
                ->withInput()
                ->withErrors([
                    'jumlah_peserta' => 'Paket ini minimal '.$minimalPeserta.
                        ' peserta per pemesanan. Silakan tambah jumlah peserta atau pilih paket lain.',
                ]);
        }

        // Nominal harus menutup metode yang dipilih: Full = total, DP = 50%.
        // Dicek sebelum upload supaya file tidak tersimpan percuma.
        $totalHarga = (float) $package->harga_per_orang * $jumlahPeserta;
        $nominal = (float) $data['nominal_bayar'];
        $minimalBayar = $data['payment_method'] === 'full' ? $totalHarga : $totalHarga * 0.5;

        if ($nominal < $minimalBayar) {
            return back()
                ->withInput()
                ->withErrors([
                    'nominal_bayar' => $data['payment_method'] === 'full'
                        ? 'Nominal pembayaran Full minimal Rp '.number_format($totalHarga, 0, ',', '.').'.'
                        : 'Nominal DP minimal 50% dari total (Rp '.number_format($minimalBayar, 0, ',', '.').').',
                ]);
        }

        // Bukti transfer disimpan privat (storage/app/private/bookings/).
        // Dibuka lewat route ber-otorisasi, bukan URL publik.
        $buktiPath = $request->file('bukti_transfer')->store('bookings', 'local');
        // Satu transaksi: baris jadwal dikunci, kuota dicek, lalu booking dibuat.
        // Tanpa transaksi, lockForUpdate() tidak menahan apa pun.
        $error = DB::transaction(function () use ($data, $package, $jumlahPeserta, $totalHarga, $buktiPath) {
            // Jadwal harus milik paket ini — dijaga juga oleh FK gabungan.
            $schedule = Schedule::where('id', $data['schedule_id'])
                ->where('package_id', $package->id)
                ->lockForUpdate()
                ->first();

            if (! $schedule) {
                return ['schedule_id' => 'Jadwal tidak tersedia untuk paket ini.'];
            }

            if ($schedule->status === 'dibatalkan') {
                return ['schedule_id' => 'Jadwal ini sudah dibatalkan. Silakan pilih jadwal lain.'];
            }

            // Jadwal yang sudah berangkat tidak boleh dipesan lagi.
            if ($schedule->tanggal_berangkat->lt(today())) {
                return ['schedule_id' => 'Jadwal ini sudah lewat. Silakan pilih jadwal lain.'];
            }

            // Cek sisa kursi terhadap JUMLAH peserta, bukan hanya "habis atau tidak".
            $sisa = $schedule->sisaKursi();
            if ($jumlahPeserta > $sisa) {
                return ['jumlah_peserta' => 'Sisa kursi jadwal ini hanya '.$sisa.
                    ' orang. Silakan kurangi jumlah peserta atau pilih jadwal lain.'];
            }

            // Status di-set EKSPLISIT setelah fill(), bukan lewat mass
            // assignment: status_booking/status_pembayaran tidak ada di
            // $fillable Booking supaya request customer tidak bisa memalsukan
            // "lunas"/"disetujui" dengan menambah field di form.
            $booking = new Booking;
            $booking->fill([
                'user_id' => Auth::id(),
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'nama_pemesan' => $data['nama_pemesan'],
                'no_hp_pemesan' => $data['no_hp_pemesan'],
                'email_pemesan' => $data['email_pemesan'],
                // Isian textarea "Catatan Tambahan" pindah ke kolom sendiri.
                // Kolom `catatan` lama dibiarkan berisi data historis (tidak diisi form baru).
                'catatan_tambahan' => $data['catatan_tambahan'] ?? null,
                'jumlah_peserta' => $jumlahPeserta,
                'total_harga' => $totalHarga,
                'bukti_transfer' => $buktiPath,
                'nominal_bayar' => $data['nominal_bayar'],
            ]);
            $booking->status_pembayaran = $data['payment_method'] === 'full' ? 'lunas' : 'dp';
            $booking->status_booking = 'menunggu_verifikasi';
            $booking->save();

            // kursi baru terisi -> status jadwal disinkronkan (tersedia/hampir_penuh/penuh)
            $schedule->syncStatus();

            return null;
        });

        if ($error) {
            return back()->withInput()->withErrors($error);
        }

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
     * Tombol "Konfirmasi via WhatsApp": catat waktu pengiriman
     * (whatsapp_sent_at) lalu arahkan customer ke WhatsApp admin dengan
     * pesan yang sudah terisi detail pesanan.
     */
    public function whatsapp(Booking $booking): RedirectResponse
    {
        // keamanan: pesanan harus milik user yang sedang login
        if ((int) $booking->user_id !== (int) Auth::id()) {
            abort(403, 'Ini bukan pesanan kamu.');
        }

        $booking->forceFill(['whatsapp_sent_at' => now()])->save();

        $booking->loadMissing(['schedule.package', 'package']);

        $paket = $booking->schedule?->package->nama_paket
            ?? $booking->package?->nama_paket
            ?? '-';

        $baris = [
            'Halo Admin Bramjono Transwisata,',
            'Saya ingin konfirmasi pesanan berikut:',
            '',
            'Kode: '.$booking->kode(),
            'Paket: '.$paket,
        ];

        if ($booking->schedule?->tanggal_berangkat) {
            $baris[] = 'Jadwal: '.$booking->schedule->tanggal_berangkat->format('d M Y')
                .' - '.($booking->schedule->tanggal_pulang?->format('d M Y') ?? '-');
        }

        $baris[] = 'Pemesan: '.$booking->nama_pemesan
            .' ('.$booking->no_hp_pemesan.')';
        $baris[] = 'Jumlah peserta: '.$booking->jumlah_peserta.' orang';

        $baris[] = 'Total: Rp '.number_format((float) $booking->total_harga, 0, ',', '.');
        $baris[] = 'Status: '.$booking->status_booking;

        $nomor = preg_replace('/\D+/', '', (string) config('transwisata.whatsapp_admin'));

        return redirect()->away(
            'https://wa.me/'.$nomor.'?text='.rawurlencode(implode("\n", $baris))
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

        $buktiPath = $request->file('bukti_transfer')->store('bookings', 'local');

        // Status eksplisit: kolom status tidak fillable (anti mass assignment).
        $pelunasan = new Pelunasan;
        $pelunasan->fill([
            'booking_id' => $booking->id,
            'nominal_bayar' => $data['nominal_bayar'],
            'bukti_transfer' => $buktiPath,
        ]);
        $pelunasan->status = 'menunggu_verifikasi';
        $pelunasan->save();

        return redirect()
            ->route('booking.history')
            ->with('success', 'Bukti pelunasan berhasil dikirim dan menunggu verifikasi admin.');
    }

    /**
     * Tampilkan bukti transfer DP dari disk privat.
     * Hanya pemilik pesanan atau admin/superadmin.
     */
    public function proof(Booking $booking): StreamedResponse
    {
        $user = Auth::user();
        $isOwner = (int) $booking->user_id === (int) $user->id;

        abort_unless($isOwner || $user->isAdmin() || $user->isSuperadmin(), 403);
        abort_unless(
            $booking->bukti_transfer && Storage::disk('local')->exists($booking->bukti_transfer),
            404
        );

        $response = Storage::disk('local')->response($booking->bukti_transfer);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Tampilkan bukti pelunasan dari disk privat.
     * Pelunasan harus milik booking di URL; hanya pemilik atau admin/superadmin.
     */
    public function proofPelunasan(Booking $booking, Pelunasan $pelunasan): StreamedResponse
    {
        $user = Auth::user();
        $isOwner = (int) $booking->user_id === (int) $user->id;

        abort_unless((int) $pelunasan->booking_id === (int) $booking->id, 404);
        abort_unless($isOwner || $user->isAdmin() || $user->isSuperadmin(), 403);
        abort_unless(
            $pelunasan->bukti_transfer && Storage::disk('local')->exists($pelunasan->bukti_transfer),
            404
        );

        $response = Storage::disk('local')->response($pelunasan->bukti_transfer);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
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

        // DP yang nominalnya sudah menutup total tidak punya sisa tagihan.
        if ($booking->sisaPelunasan() <= 0) {
            return 'Pesanan ini sudah lunas.';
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
