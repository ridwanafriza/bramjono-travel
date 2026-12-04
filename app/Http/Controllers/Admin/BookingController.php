<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pelunasan;
use App\Notifications\DpReminderNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Daftar semua pemesanan untuk admin & superadmin.
     * Dilengkapi pencarian dan filter status.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status');
        $payment = $request->query('payment');

        // rentang tanggal booking masuk (created_at), format YYYY-MM-DD
        $bookingFrom = $this->dateParam($request, 'booking_from');
        $bookingTo = $this->dateParam($request, 'booking_to');

        $bookings = Booking::query()
            ->with('user', 'schedule.package')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_pemesan', 'like', "%{$search}%")
                        ->orWhere('email_pemesan', 'like', "%{$search}%")
                        ->orWhere('no_hp_pemesan', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('status_booking', $status);
            })
            ->when($payment !== null && $payment !== '', function ($query) use ($payment) {
                $query->where('status_pembayaran', $payment);
            })
            ->when($bookingFrom !== '', function ($query) use ($bookingFrom) {
                $query->whereDate('created_at', '>=', $bookingFrom);
            })
            ->when($bookingTo !== '', function ($query) use ($bookingTo) {
                $query->whereDate('created_at', '<=', $bookingTo);
            })
            ->latest('id')
            ->paginate(self::PER_PAGE);

        $statusOptions = [
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            'selesai' => 'Selesai',
        ];

        $paymentOptions = [
            'belum_dp' => 'Belum Bayar',
            'dp' => 'DP 50%',
            'lunas' => 'Lunas',
        ];

        // jumlah filter aktif — badge di tombol Filter (q tidak dihitung,
        // kolom pencarian punya kotak sendiri)
        $activeFilterCount = count(array_filter([
            'status' => (string) $status,
            'payment' => (string) $payment,
            'booking_from' => $bookingFrom,
            'booking_to' => $bookingTo,
        ], fn ($value) => $value !== ''));

        // booking DP yang mendekati batas H-2 — tampil di panel merah atas daftar
        $dpWarnings = Booking::query()
            ->with(['user', 'schedule.package'])
            ->where('status_pembayaran', 'dp')
            ->whereIn('status_booking', ['menunggu_verifikasi', 'disetujui'])
            ->whereNotNull('schedule_id')
            ->get()
            ->map(function (Booking $booking) {
                $booking->hari_menuju = $booking->hariKeberangkatan();

                return $booking;
            })
            ->filter(fn (Booking $booking) => $booking->hari_menuju !== null && $booking->hari_menuju <= 3)
            ->sortBy('hari_menuju')
            ->values();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'search' => $search,
            'status' => $status,
            'payment' => $payment,
            'bookingFrom' => $bookingFrom,
            'bookingTo' => $bookingTo,
            'activeFilterCount' => $activeFilterCount,
            'statusOptions' => $statusOptions,
            'paymentOptions' => $paymentOptions,
            'dpWarnings' => $dpWarnings,
        ]);
    }

    /**
     * Detail pesanan untuk verifikasi manual oleh admin/superadmin.
     */
    public function detail(Booking $booking): View
    {
        $booking->load('user', 'schedule.package');

        return view('admin.bookings.detail', [
            'booking' => $booking,
            'sisa' => $booking->sisaPelunasan(),
            'pelunasan' => $booking->pelunasan()->first(),
        ]);
    }

    /**
     * Verifikasi pembayaran oleh admin/superadmin.
     *
     * Logika verifikasi:
     * - Customer harus mengunggah bukti transfer (bukti_transfer tidak null)
     * - Full (lunas): cek nominal_bayar >= total_harga -> disetujui + lunas (hijau)
     * - DP 50%: nominal setidaknya 50% dari total_harga -> disetujui + dp
     * - Belum ada bukti transfer / belum bayar -> tidak bisa verifikasi
     */
    public function verify(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status_booking !== 'menunggu_verifikasi') {
            return back()->with('error', 'Pesanan ini sudah diproses dan tidak dapat diverifikasi.');
        }

        // Cek apakah customer sudah mengunggah bukti transfer
        if (! $booking->bukti_transfer) {
            return back()
                ->with('error', 'Tidak dapat memverifikasi: customer belum mengunggah bukti transfer.');
        }

        // Cek apakah status_pembayaran bukan belum_dp
        if (! in_array($booking->status_pembayaran, ['dp', 'lunas'], true)) {
            return back()
                ->with('error', 'Tidak dapat memverifikasi: customer belum melakukan pembayaran.');
        }

        // Validasi nominal sesuai metode pembayaran
        $totalHarga = (float) $booking->total_harga;
        $nominal = (float) ($booking->nominal_bayar ?? 0);

        if ($booking->status_pembayaran === 'lunas') {
            // Full: nominal harus >= total harga
            if ($nominal < $totalHarga) {
                return back()
                    ->with('error', 'Nominal pembayaran (Rp '.number_format($nominal, 0, ',', '.').
                        ') kurang dari total harga paket (Rp '.number_format($totalHarga, 0, ',', '.').').');
            }
        } elseif ($booking->status_pembayaran === 'dp') {
            // DP 50%: minimal setengah dari total harga
            $minimalDp = $totalHarga * 0.5;
            if ($nominal < $minimalDp) {
                return back()
                    ->with('error', 'Nominal DP minimal 50% dari total harga paket (Rp '.
                        number_format($minimalDp, 0, ',', '.').').');
            }
        }

        $booking->status_booking = 'disetujui';
        // DP yang ternyata menutup total langsung lunas — jangan sampai
        // pengingat H-1 membatalkan pesanan yang sudah dibayar penuh.
        $booking->status_pembayaran = $nominal >= $totalHarga ? 'lunas' : 'dp';
        $booking->save();

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', 'Pemesanan #'.$booking->id.' berhasil diverifikasi.');
    }

    /**
     * Tolak pemesanan oleh admin/superadmin.
     */
    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status_booking !== 'menunggu_verifikasi') {
            return back()->with('error', 'Pesanan ini sudah diproses dan tidak dapat ditolak.');
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $booking->status_booking = 'ditolak';
        $booking->alasan_penolakan = $data['alasan'];
        $booking->save();

        // penolakan melepas kursi yang ditahan -> status jadwal disinkronkan
        $booking->schedule?->syncStatus();

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', 'Pemesanan #'.$booking->id.' telah ditolak.');
    }

    /**
     * Tandai pesanan sebagai Selesai oleh admin/supermanual.
     *
     * Hanya pesanan berstatus "disetujui" yang boleh diselesaikan —
     * sama seperti auto-complete (booking:auto-complete), tapi admin
     * bisa melakukannya lebih awal, mis. setelah trip benar-benar kembali.
     */
    public function markSelesai(Booking $booking): RedirectResponse
    {
        if ($booking->status_booking !== 'disetujui') {
            return back()->with(
                'error',
                'Hanya pesanan berstatus Disetujui yang bisa ditandai selesai.'
            );
        }

        $booking->status_booking = 'selesai';
        $booking->save();

        // kursi tetap ditahan (selesai masih ada di Schedule::STATUS_MENAHAN_KURSI),
        // jadi status jadwal tidak berubah — tidak perlu syncStatus().

        $booking->user?->notify(new DpReminderNotification(
            $booking,
            DpReminderNotification::KIND_SELESAI
        ));

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', 'Pesanan #'.$booking->id.' ditandai selesai.');
    }

    /**
     * Batalkan pesanan oleh admin/superadmin (revisi: customer tidak
     * lagi bisa membatalkan sendiri — tombol & route-nya dihapus).
     *
     * Alasan wajib diisi dan disimpan di alasan_penolakan supaya tampil
     * ke customer sebagai "Alasan pembatalan" (lihat booking/history).
     * Kursi yang ditahan kembali ke kuota lewat Schedule::syncStatus().
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        if (! in_array($booking->status_booking, ['menunggu_verifikasi', 'disetujui'], true)) {
            return back()->with(
                'error',
                'Hanya pesanan berstatus Menunggu Verifikasi atau Disetujui yang bisa dibatalkan.'
            );
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $booking->status_booking = 'dibatalkan';
        $booking->alasan_penolakan = $data['alasan'];
        $booking->save();

        // kursi kembali ke kuota -> status jadwal disinkronkan ulang
        $booking->schedule?->syncStatus();

        // kabari customer lewat bell + email (sekali per booking —
        // percobaan kedua sudah ditolak guard status di atas)
        $booking->user?->notify(new DpReminderNotification(
            $booking,
            DpReminderNotification::KIND_BATAL
        ));

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', 'Pemesanan #'.$booking->id.' dibatalkan. Kursi sudah dikembalikan ke kuota.');
    }

    /**
     * Verifikasi bukti pelunasan: baris jadi 'disetujui', booking naik
     * jadi 'lunas', customer dikabari.
     */
    public function verifyPelunasan(Pelunasan $pelunasan): RedirectResponse
    {
        $error = DB::transaction(function () use ($pelunasan) {
            // Kunci baris supaya dua admin tidak memproses bukti yang sama.
            $pelunasan = Pelunasan::whereKey($pelunasan->getKey())->lockForUpdate()->firstOrFail();

            if ($pelunasan->status !== 'menunggu_verifikasi') {
                return 'Bukti pelunasan ini sudah diproses.';
            }

            $booking = Booking::whereKey($pelunasan->booking_id)->lockForUpdate()->first();

            // Trip boleh sudah "selesai" — bukti yang masuk sebelum/sesudah
            // tanggal pulang tetap harus bisa dicatat admin.
            if (! $booking || $booking->status_pembayaran !== 'dp'
                || ! in_array($booking->status_booking, ['disetujui', 'selesai'], true)) {
                return 'Pesanan ini sudah tidak dalam status pelunasan DP.';
            }

            $sisa = $booking->sisaPelunasan();
            $nominal = (float) $pelunasan->nominal_bayar;

            if ($nominal < $sisa) {
                return 'Nominal pelunasan (Rp '.number_format($nominal, 0, ',', '.').
                    ') kurang dari sisa pelunasan (Rp '.number_format($sisa, 0, ',', '.').').';
            }

            $pelunasan->status = 'disetujui';
            $pelunasan->save();

            $booking->status_pembayaran = 'lunas';
            $booking->nominal_bayar = (float) ($booking->nominal_bayar ?? 0) + $nominal;
            $booking->save();

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        $booking = $pelunasan->fresh()->booking;

        $booking->user?->notify(new DpReminderNotification(
            $booking,
            DpReminderNotification::KIND_LUNAS
        ));

        return redirect()
            ->route('admin.bookings.detail', $booking)
            ->with('success', 'Pelunasan pesanan #'.$booking->id.' terverifikasi. Status pembayaran: Lunas.');
    }

    /**
     * Tolak bukti pelunasan beserta alasannya. Booking tetap 'dp',
     * customer boleh upload ulang selama belum lewat H-2.
     */
    public function rejectPelunasan(Request $request, Pelunasan $pelunasan): RedirectResponse
    {
        if ($pelunasan->status !== 'menunggu_verifikasi') {
            return back()->with('error', 'Bukti pelunasan ini sudah diproses.');
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $pelunasan->status = 'ditolak';
        $pelunasan->alasan_penolakan = $data['alasan'];
        $pelunasan->save();

        $booking = $pelunasan->booking;
        $booking->user?->notify(new DpReminderNotification(
            $booking,
            DpReminderNotification::KIND_PELUNASAN_DITOLAK
        ));

        return redirect()
            ->route('admin.bookings.detail', $booking)
            ->with('success', 'Bukti pelunasan pesanan #'.$booking->id.' ditolak.');
    }
}
