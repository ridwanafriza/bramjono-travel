{{--
    Dua baris atas dashboard (dipakai admin & superadmin):

    1. Statistik — filter periode + grafik batang (kiri, panjang) +
       donut status bayar (kanan, kotak)
    2. Panel aksi — antrean menunggu verifikasi (kiri, panjang) +
       pelunasan / custom trip / jadwal segera (kanan, kotak)

    Data disiapkan Admin\DashboardController::ringkasan().
    Chart CSS murni (div + conic-gradient), tanpa library — aman offline.
    Dropdown periode pakai GET biasa, jadi filter ikut tersimpan di URL.
    Animasi (bar tumbuh + sapuan donut) juga CSS keyframe — jalan ulang
    otomatis tiap halaman reload, termasuk saat ganti periode.
--}}
@php
    $maksChart = max(1, $chartBulan->max('jumlah'));
    $labelBayar = [
        'belum_dp' => 'Belum Bayar',
        'dp' => 'DP 50%',
        'lunas' => 'Lunas',
    ];
@endphp

{{-- ===== Baris 1: statistik ===== --}}
<div class="admin-grid">
    <section class="form-card">
        <div class="section-head chart-head">
            <div>
                <h2 style="font-size: 22px">Pemesanan {{ $periodeLabel }}</h2>
                <p class="muted">Jumlah pesanan masuk per bulan ({{ $chartTotal }} total).</p>
            </div>
            <form method="GET" class="chart-filter">
                <label for="periode-chart">Periode</label>
                <select name="periode" id="periode-chart" onchange="this.form.submit()">
                    @foreach ($periodeOpsi as $kunci => $nama)
                        <option value="{{ $kunci }}" @selected($periode === $kunci)>{{ $nama }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($chartTotal > 0)
            <div class="chart-bars">
                {{-- --i = urutan kolom (delay bergelombang), --tinggi = tinggi bar final --}}
                @foreach ($chartBulan as $bulan)
                    <div class="chart-col"
                         style="--i: {{ $loop->index }}; --tinggi: {{ round($bulan['jumlah'] / $maksChart * 100) }}%">
                        <b>{{ $bulan['jumlah'] }}</b>
                        <div class="chart-track">
                            <i></i>
                        </div>
                        <small>{{ $bulan['label'] }}</small>
                    </div>
                @endforeach
            </div>
        @else
            <p class="empty" style="padding: 35px 20px">Belum ada pemesanan pada periode ini.</p>
        @endif
    </section>

    <section class="form-card">
        <h2 style="font-size: 22px">Status Pembayaran</h2>
        <p class="muted">Komposisi seluruh pesanan.</p>

        <div class="donut-wrap">
            <div class="donut" style="background: {{ $donutStyle }}">
                <div class="donut-center">
                    <strong>{{ $totalBayar }}</strong>
                    <small>pesanan</small>
                </div>
            </div>
            <ul class="donut-legend">
                @foreach ($bayar as $status => $jumlah)
                    <li style="--l: {{ $loop->index }}">
                        <i class="dot {{ $status }}"></i>
                        {{ $labelBayar[$status] }}
                        <b>{{ $jumlah }}</b>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
</div>

{{-- ===== Baris 2: panel aksi ===== --}}
<div class="admin-grid" style="margin-top: 20px">
    <section class="form-card">
        <div class="section-head" style="margin-bottom: 12px">
            <div>
                <h2 style="font-size: 22px">Menunggu verifikasi</h2>
                <p class="muted">Pesanan baru yang perlu disetujui atau ditolak.</p>
            </div>
            <a class="btn btn-outline" href="{{ route('admin.bookings.index') }}">
                Buka Pemesanan <i data-lucide="arrow-right"></i>
            </a>
        </div>

        @if ($pendingBookings->isEmpty())
            <p class="empty">Tidak ada pesanan yang menunggu verifikasi. Semua beres. 🎉</p>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pemesan</th>
                            <th>Paket / Jadwal</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingBookings as $booking)
                            <tr>
                                <td><strong>{{ $booking->kode() }}</strong></td>
                                <td>
                                    {{ $booking->nama_pemesan }}
                                    <br><small class="muted">{{ $booking->created_at?->format('d M Y') ?? '-' }}</small>
                                </td>
                                <td>
                                    {{ $booking->schedule?->package?->nama_paket ?? $booking->package?->nama_paket ?? '-' }}
                                    <br><small class="muted">
                                        {{ $booking->schedule?->tanggal_berangkat?->format('d M Y') ?? 'Tanpa jadwal tetap' }}
                                    </small>
                                </td>
                                <td>Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="stack-col">
        <section class="form-card">
            <div class="mini-head">
                <h3>Pelunasan menunggu</h3>
                <a href="{{ route('admin.bookings.index') }}">Lihat</a>
            </div>
            @forelse ($pendingPelunasan as $pelunasan)
                <div class="mini-row">
                    <span>{{ $pelunasan->booking?->kode() ?? '-' }}</span>
                    <small>Rp{{ number_format($pelunasan->nominal_bayar, 0, ',', '.') }}</small>
                </div>
            @empty
                <p class="muted" style="margin: 6px 0 0">Tidak ada bukti pelunasan masuk.</p>
            @endforelse
        </section>

        <section class="form-card">
            <div class="mini-head">
                <h3>Custom trip masuk</h3>
                <a href="{{ route('admin.schedules.index') }}">Lihat</a>
            </div>
            @forelse ($pendingCustom as $permintaan)
                <div class="mini-row">
                    <span>{{ $permintaan->nama }}</span>
                    <small>{{ $permintaan->jenis_permintaan_label }}</small>
                </div>
            @empty
                <p class="muted" style="margin: 6px 0 0">Belum ada permintaan baru.</p>
            @endforelse
        </section>

        <section class="form-card">
            <div class="mini-head">
                <h3>Berangkat ≤ 7 hari</h3>
                <a href="{{ route('admin.schedules.index') }}">Lihat</a>
            </div>
            @forelse ($jadwalSegeraList as $jadwal)
                <div class="mini-row">
                    <span>{{ $jadwal->package?->nama_paket ?? '-' }}</span>
                    <small>{{ $jadwal->tanggal_berangkat?->format('d M') ?? '-' }}</small>
                </div>
            @empty
                <p class="muted" style="margin: 6px 0 0">Tidak ada keberangkatan minggu ini.</p>
            @endforelse
        </section>
    </div>
</div>
