<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->get();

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

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', 'Pemesanan #'.$booking->id.' telah ditolak.');
    }
}
