<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    /**
     * Halaman Laporan Pemesanan (poin #6).
     *
     * Filternya sengaja disamakan dengan daftar Pemesanan (rentang tanggal
     * booking masuk, status booking, status pembayaran) supaya angka yang
     * diekspor sama dengan yang dilihat admin di layar.
     */
    public function index(Request $request): View
    {
        // ringkasan dihitung dari SEMUA data yang cocok filter (bukan cuma
        // halaman yang sedang tampil) supaya angkanya tetap benar walau
        // tabelnya dibatasi 10 baris per halaman
        $summary = $this->summary($this->filtered($request)->get());

        $bookings = $this->filtered($request)
            ->with('schedule.package')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.reports.index', [
            'bookings' => $bookings,
            'summary' => $summary,
            'statusOptions' => $this->statusOptions(),
            'paymentOptions' => $this->paymentOptions(),
            'bookingFrom' => $this->dateParam($request, 'booking_from'),
            'bookingTo' => $this->dateParam($request, 'booking_to'),
            'status' => (string) $request->query('status'),
            'payment' => (string) $request->query('payment'),
            'search' => trim((string) $request->query('q')),
            'isFiltered' => $this->isFiltered($request),
        ]);
    }

    /**
     * Ekspor PDF (dompdf) — laporan resmi yang bisa diprint / diarsipkan.
     */
    public function pdf(Request $request): Response
    {
        $bookings = $this->filtered($request)->with('schedule.package')->latest('id')->get();

        $pdf = Pdf::loadView('admin.reports.pdf', [
            'bookings' => $bookings,
            'summary' => $this->summary($bookings),
            'bookingFrom' => $this->dateParam($request, 'booking_from'),
            'bookingTo' => $this->dateParam($request, 'booking_to'),
            'status' => (string) $request->query('status'),
            'payment' => (string) $request->query('payment'),
            'statusOptions' => $this->statusOptions(),
            'paymentOptions' => $this->paymentOptions(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($this->fileName('pdf'));
    }

    /**
     * Ekspor CSV (dibuka langsung oleh Excel, tanpa library tambahan).
     *
     * Pakai stream supaya laporan besar tidak menumpuk di memory, plus BOM
     * UTF-8 di depan biar Excel tidak salah baca karakter Indonesia.
     */
    public function csv(Request $request): Response
    {
        $bookings = $this->filtered($request)->with('schedule.package')->latest('id')->get();

        $header = [
            'Kode Booking',
            'Tanggal Booking',
            'Nama Pemesan',
            'Email',
            'No HP',
            'Paket',
            'Berangkat',
            'Pulang',
            'Peserta',
            'Total Harga',
            'Dibayar',
            'Status Pembayaran',
            'Status Booking',
        ];

        $name = $this->fileName('csv');

        return response()->streamDownload(function () use ($bookings, $header) {
            $out = fopen('php://output', 'w');

            // BOM UTF-8: biar Excel (Windows) membaca teks UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);

            foreach ($bookings as $booking) {
                fputcsv($out, [
                    $booking->kode(),
                    $booking->created_at?->format('d/m/Y') ?? '',
                    $booking->nama_pemesan,
                    $booking->email_pemesan,
                    $booking->no_hp_pemesan,
                    $booking->schedule?->package->nama_paket ?? $booking->package?->nama_paket ?? '-',
                    $booking->schedule?->tanggal_berangkat?->format('d/m/Y') ?? '-',
                    $booking->schedule?->tanggal_pulang?->format('d/m/Y') ?? '-',
                    $booking->jumlah_peserta,
                    (float) $booking->total_harga,
                    (float) ($booking->nominal_bayar ?? 0),
                    $booking->status_pembayaran,
                    $booking->status_booking,
                ]);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Query laporan sesuai filter query string (rentang tanggal + status).
     */
    private function filtered(Request $request): Builder
    {
        $status = (string) $request->query('status');
        $payment = (string) $request->query('payment');
        $search = trim((string) $request->query('q'));
        $from = $this->dateParam($request, 'booking_from');
        $to = $this->dateParam($request, 'booking_to');

        return Booking::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_pemesan', 'like', "%{$search}%")
                        ->orWhere('email_pemesan', 'like', "%{$search}%")
                        ->orWhere('no_hp_pemesan', 'like', "%{$search}%");
                });
            })
            // array_key_exists (bukan in_array): filter pakai VALUE di query
            // string, sedangkan array opsimya key => label
            ->when($status !== '' && array_key_exists($status, $this->statusOptions()), function ($query) use ($status) {
                $query->where('status_booking', $status);
            })
            ->when($payment !== '' && array_key_exists($payment, $this->paymentOptions()), function ($query) use ($payment) {
                $query->where('status_pembayaran', $payment);
            })
            ->when($from !== '', function ($query) use ($from) {
                $query->whereDate('created_at', '>=', $from);
            })
            ->when($to !== '', function ($query) use ($to) {
                $query->whereDate('created_at', '<=', $to);
            });
    }

    /** Total baris + nilai booking yang tidak batal/ditolak (untuk ringkasan). */
    private function summary($bookings): array
    {
        $sah = $bookings->filter(
            fn (Booking $booking) => ! in_array($booking->status_booking, ['ditolak', 'dibatalkan'], true)
        );

        return [
            'jumlah' => $bookings->count(),
            'nilai' => (float) $sah->sum(fn (Booking $booking) => (float) $booking->total_harga),
            'peserta' => (int) $sah->sum('jumlah_peserta'),
        ];
    }

    /** Apakah ada filter aktif — dipakai untuk label "terfilter" di view. */
    private function isFiltered(Request $request): bool
    {
        return $this->dateParam($request, 'booking_from') !== ''
            || $this->dateParam($request, 'booking_to') !== ''
            || (string) $request->query('status') !== ''
            || (string) $request->query('payment') !== ''
            || trim((string) $request->query('q')) !== '';
    }

    private function statusOptions(): array
    {
        return [
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            'selesai' => 'Selesai',
        ];
    }

    private function paymentOptions(): array
    {
        return [
            'belum_dp' => 'Belum Bayar',
            'dp' => 'DP 50%',
            'lunas' => 'Lunas',
        ];
    }

    private function fileName(string $ext): string
    {
        $from = $this->dateParam(request(), 'booking_from');
        $to = $this->dateParam(request(), 'booking_to');

        $rentang = $from !== '' || $to !== '' ? ($from ?: 'awal').'_'.($to ?: 'sekarang') : 'semua';

        return "laporan-pemesanan-{$rentang}.{$ext}";
    }
}
