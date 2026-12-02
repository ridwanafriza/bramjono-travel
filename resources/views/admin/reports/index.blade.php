@extends('layouts.admin')

@section('title', 'Laporan Pemesanan - Panel Admin Bramjono')
@section('heading', 'Laporan')

@section('content')
    {{--
        Halaman Laporan Pemesanan (poin #6).

        - Filter memakai komponen x-filter-toolbar yang sama dengan daftar
          Pemesanan, jadi tampilannya konsisten.
        - Export lewat link GET biasa (PDF = dompdf, CSV = untuk Excel); tidak
          pakai modal karena tidak ada input yang perlu dikonfirmasi.
    --}}
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Laporan Pemesanan</h2>
            <p>Filter data, lalu ekspor menjadi PDF (dompdf) atau CSV untuk Excel.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap">
            <a class="btn btn-primary"
                href="{{ route('admin.reports.pdf', request()->query()) }}">
                <i data-lucide="file-text"></i> Unduh PDF
            </a>
            <a class="btn btn-outline"
                href="{{ route('admin.reports.csv', request()->query()) }}">
                <i data-lucide="sheet"></i> Unduh CSV (Excel)
            </a>
        </div>
    </div>

    <x-filter-toolbar
        :action="route('admin.reports.index')"
        :search="$search"
        search-placeholder="Nama pemesan, email, atau no. HP..."
        search-label="Cari pemesanan pada laporan"
        filter-title="Filter Laporan"
        :active-filter-count="count(array_filter([
            'status' => $status,
            'payment' => $payment,
            'booking_from' => $bookingFrom,
            'booking_to' => $bookingTo,
        ], fn ($value) => $value !== ''))"
        :reset-url="route('admin.reports.index')">
        <div class="form-grid">
            <div class="field">
                <label for="status">Status Booking</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="payment">Status Pembayaran</label>
                <select id="payment" name="payment">
                    <option value="">Semua pembayaran</option>
                    @foreach ($paymentOptions as $value => $label)
                        <option value="{{ $value }}" @selected($payment === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="booking_from">Tanggal booking dari</label>
                <input id="booking_from" name="booking_from" type="date" value="{{ $bookingFrom }}">
            </div>
            <div class="field">
                <label for="booking_to">Tanggal booking sampai</label>
                <input id="booking_to" name="booking_to" type="date" value="{{ $bookingTo }}">
            </div>
        </div>
    </x-filter-toolbar>

    {{-- Ringkasan hasil filter --}}
    <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px">
        <div style="flex: 1; min-width: 160px; background: #fff; border: 1px solid #e5e7eb;
            border-radius: 10px; padding: 14px 16px">
            <small class="muted">Jumlah Pesanan</small>
            <div style="font-size: 22px; font-weight: 700">{{ $summary['jumlah'] }}</div>
        </div>
        <div style="flex: 1; min-width: 160px; background: #fff; border: 1px solid #e5e7eb;
            border-radius: 10px; padding: 14px 16px">
            <small class="muted">Total Peserta</small>
            <div style="font-size: 22px; font-weight: 700">{{ $summary['peserta'] }} orang</div>
        </div>
        <div style="flex: 2; min-width: 200px; background: #fff; border: 1px solid #e5e7eb;
            border-radius: 10px; padding: 14px 16px">
            <small class="muted">Nilai Pesanan (tanpa batal/ditolak)</small>
            <div style="font-size: 22px; font-weight: 700">
                Rp {{ number_format($summary['nilai'], 0, ',', '.') }}
            </div>
        </div>
    </div>

    @if ($isFiltered)
        <p class="muted" style="margin-bottom: 10px">
            Hasil sedang <strong>difilter</strong> — ekspor PDF/CSV selalu memuat
            <strong>semua</strong> data yang cocok filter, bukan hanya halaman ini.
            <a href="{{ route('admin.reports.index') }}">Reset filter</a>
        </p>
    @endif

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Customer</th>
                    <th>Paket</th>
                    <th>Berangkat</th>
                    <th>Peserta</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>
                            <strong>{{ $booking->kode() }}</strong>
                            <br><small class="muted">{{ $booking->created_at?->format('d M Y') ?? '-' }}</small>
                        </td>
                        <td>{{ $booking->nama_pemesan ?: ($booking->user->name ?? '-') }}</td>
                        <td>{{ $booking->schedule?->package?->nama_paket ?? $booking->package?->nama_paket ?? '-' }}</td>
                        <td>{{ $booking->schedule?->tanggal_berangkat?->format('d M Y') ?? '-' }}</td>
                        <td>{{ $booking->jumlah_peserta }} orang</td>
                        <td>Rp {{ number_format((float) $booking->total_harga, 0, ',', '.') }}</td>
                        <td>
                            @if ($booking->status_pembayaran === 'lunas')
                                <span class="badge green">Lunas</span>
                            @elseif ($booking->status_pembayaran === 'dp')
                                <span class="badge orange">DP 50%</span>
                            @else
                                <span class="status danger">Belum Bayar</span>
                            @endif
                        </td>
                        <td>
                            @if (in_array($booking->status_booking, ['disetujui', 'selesai'], true))
                                <span class="status success">{{ ucfirst($booking->status_booking) }}</span>
                            @elseif (in_array($booking->status_booking, ['ditolak', 'dibatalkan'], true))
                                <span class="status danger">{{ ucfirst($booking->status_booking) }}</span>
                            @else
                                <span class="status pending">Menunggu Verifikasi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 34px 16px" class="muted">
                            @if ($isFiltered)
                                Tidak ada pemesanan yang cocok dengan filter.
                            @else
                                Belum ada pemesanan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- navigasi halaman: maks 10 baris, tombol sebelumnya/berikutnya di bawah --}}
    <x-pagination :paginator="$bookings" />
@endsection
