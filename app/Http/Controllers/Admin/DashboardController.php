<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CustomRequest;
use App\Models\Pelunasan;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Dashboard panel: ringkasan seluruh modul (pemesanan, pelunasan,
 * custom trip, jadwal, paket, kendaraan) + data chart CSS murni
 * dengan filter periode. Dashboard superadmin memakai data yang sama
 * lewat warisan kelas ini.
 */
class DashboardController extends Controller
{
    public function show(Request $request): View
    {
        return view('admin.dashboard', $this->ringkasan($request));
    }

    /**
     * Satu tempat menghitung semua angka dashboard supaya halaman
     * admin dan superadmin tidak mengulang query yang sama.
     */
    protected function ringkasan(Request $request): array
    {
        $now = now();
        $periode = $this->periodeChart($request);

        // Grafik batang: jumlah pemesanan per bulan pada periode terpilih
        $chartBulan = $this->chartPeriode($periode['key'], $now);

        // Donut: komposisi status pembayaran seluruh pemesanan
        $bayar = [
            'belum_dp' => Booking::where('status_pembayaran', 'belum_dp')
                ->orWhereNull('status_pembayaran')->count(),
            'dp' => Booking::where('status_pembayaran', 'dp')->count(),
            'lunas' => Booking::where('status_pembayaran', 'lunas')->count(),
        ];
        $totalBayar = array_sum($bayar);

        return [
            // Chart bar + donut (di-render jadi gaya CSS di view)
            'chartBulan' => $chartBulan,
            'chartTotal' => $chartBulan->sum('jumlah'),
            'periode' => $periode['key'],
            'periodeLabel' => $periode['label'],
            'periodeOpsi' => $periode['opsi'],
            'bayar' => $bayar,
            'totalBayar' => $totalBayar,
            'donutStyle' => $this->donutStyle($bayar, $totalBayar),

            // Panel aksi: antrean yang menunggu admin
            'pendingBookings' => Booking::where('status_booking', 'menunggu_verifikasi')
                ->with(['schedule.package', 'package'])->latest('id')->take(5)->get(),
            'pendingPelunasan' => Pelunasan::where('status', 'menunggu_verifikasi')
                ->with('booking')->latest('id')->take(4)->get(),
            'pendingCustom' => CustomRequest::where('status', 'menunggu')
                ->latest()->take(4)->get(),
            'jadwalSegeraList' => Schedule::whereBetween('tanggal_berangkat', [
                $now->toDateString(),
                $now->copy()->addDays(7)->toDateString(),
            ])->with('package')->orderBy('tanggal_berangkat')->take(4)->get(),

            // Pemesanan terbaru (dipakai baris bawah dashboard admin)
            'pemesananTerbaru' => Booking::with(['schedule.package', 'package'])
                ->latest('id')->take(6)->get(),
        ];
    }

    /**
     * Baca ?periode= dari URL. Nilai di luar daftar opsi jatuh ke default
     * supaya input sembarang dari URL tidak membuat chart error.
     */
    private function periodeChart(Request $request): array
    {
        $opsi = [
            '6bulan' => '6 bulan terakhir',
            '12bulan' => '12 bulan terakhir',
            'tahun' => 'tahun ini',
            'semua' => 'seluruh waktu',
        ];

        $key = (string) $request->query('periode', '6bulan');

        if (! array_key_exists($key, $opsi)) {
            $key = '6bulan';
        }

        return ['key' => $key, 'label' => $opsi[$key], 'opsi' => $opsi];
    }

    /**
     * Grafik batang: jumlah pemesanan per bulan pada periode terpilih.
     * Satu query saja — tanggal dihitung per bulan di PHP supaya rentang
     * panjang ("seluruh waktu") tidak memicu query berulang.
     */
    private function chartPeriode(string $key, Carbon $now): Collection
    {
        $mulai = match ($key) {
            '12bulan' => $now->copy()->subMonthsNoOverflow(11)->startOfMonth(),
            'tahun' => $now->copy()->startOfYear(),
            'semua' => $this->bulanPertamaPemesanan($now),
            default => $now->copy()->subMonthsNoOverflow(5)->startOfMonth(),
        };

        // whereBetween otomatis mengecualikan created_at NULL
        $perBulan = Booking::whereBetween('created_at', [
            $mulai,
            $now->copy()->endOfMonth(),
        ])->get(['created_at'])->countBy(
            fn ($booking) => $booking->created_at->format('Y-m')
        );

        $hasil = collect();
        $bulan = $mulai->copy();
        $bulanIni = $now->copy()->startOfMonth();

        while ($bulan->lte($bulanIni)) {
            $hasil->push([
                'label' => $bulan->format('M y'),
                'jumlah' => $perBulan->get($bulan->format('Y-m'), 0),
            ]);
            $bulan = $bulan->addMonthsNoOverflow(1);
        }

        return $hasil;
    }

    /**
     * Bulan pemesanan terama untuk periode "seluruh waktu";
     * belum ada data → jatuh ke 6 bulan terakhir supaya chart tetap tampil.
     */
    private function bulanPertamaPemesanan(Carbon $now): Carbon
    {
        $terlama = Booking::min('created_at');

        return $terlama
            ? Carbon::parse($terlama)->startOfMonth()
            : $now->copy()->subMonthsNoOverflow(5)->startOfMonth();
    }

    /**
     * Gaya conic-gradient donut dari persentase tiap status pembayaran.
     * Tiap stop dikalikan variabel CSS --sweep supaya sapuan jarum jam
     * bisa dianimasikan; sisa cincinnya jadi lintasan abu-abu.
     * Data kosong jadi cincin abu-abu polos supaya chart tidak hilang.
     */
    private function donutStyle(array $bayar, int $total): string
    {
        $warna = $this->warnaBayar();

        if ($total <= 0) {
            return 'conic-gradient(#e5e9e8 0 100%)';
        }

        $offset = 0;
        $segmen = [];
        foreach ($bayar as $status => $jumlah) {
            $persen = $jumlah / $total * 100;
            $segmen[] = sprintf(
                '%s calc(var(--sweep) * %.3f%%) calc(var(--sweep) * %.3f%%)',
                $warna[$status],
                $offset,
                $offset + $persen
            );
            $offset += $persen;
        }

        // lintasan abu: tertutup penuh saat --sweep = 1, menyusut saat sapuan jalan
        $segmen[] = sprintf('#e5e9e8 calc(var(--sweep) * %.3f%%) 100%%', $offset);

        return 'conic-gradient('.implode(', ', $segmen).')';
    }

    /** Warna donut per status pembayaran. */
    protected function warnaBayar(): array
    {
        return [
            'belum_dp' => '#f28c18',
            'dp' => '#25b9c6',
            'lunas' => '#218a62',
        ];
    }
}
