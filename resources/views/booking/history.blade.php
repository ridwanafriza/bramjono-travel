@extends('layouts.app')

@section('title', 'Pesanan Saya - Bramjono Transwisata')

@section('content')
    <main>
        <section class="page-head">
            <div class="container">
                <span class="eyebrow">Riwayat Pemesanan</span>
                <h1>Pesanan Saya</h1>
                <p>Daftar semua pemesanan travel yang Anda lakukan.</p>
            </div>
        </section>

        <section class="section">
            <div class="container">
                @if ($bookings->isEmpty())
                    <div class="table-wrap">
                        <div style="text-align: center; padding: 48px 16px" class="muted">
                            <i data-lucide="clock" style="width: 48px; height: 48px; margin-bottom: 12px; opacity: 0.4"></i>
                            <p>Belum ada pemesanan.</p>
                            <a class="btn btn-primary" href="{{ route('packages.index') }}">Lihat Katalog Paket</a>
                        </div>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kode Pesanan</th>
                                    <th>Paket</th>
                                    <th>Tanggal</th>
                                    <th>Peserta</th>
                                    <th>Total</th>
                                    <th>Pembayaran</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bookings as $booking)
                                    @php
                                        $kode = 'BRM-' . str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT);
                                        $tanggal = $booking->schedule?->tanggal_berangkat?->format('d M Y') ?? $booking->created_at?->format('d M Y');
                                        $paket = $booking->schedule?->package->nama_paket ?? 'Paket Travel';

                                        // label + warna badge status (match lebih aman daripada
                                        // ternary bersarang — status 'selesai' dulu ikut
                                        // tampil "Menunggu Verifikasi")
                                        $statusLabel = match ($booking->status_booking) {
                                            'disetujui' => 'Disetujui',
                                            'ditolak' => 'Ditolak',
                                            'dibatalkan' => 'Dibatalkan',
                                            'selesai' => 'Selesai',
                                            default => 'Menunggu Verifikasi',
                                        };
                                        $statusClass = match ($booking->status_booking) {
                                            'disetujui', 'selesai' => 'success',
                                            'ditolak', 'dibatalkan' => 'danger',
                                            default => 'pending',
                                        };

                                        // boleh dibatalkan customer selama belum selesai
                                        $bisaDibatalkan = in_array(
                                            $booking->status_booking,
                                            ['menunggu_verifikasi', 'disetujui'],
                                            true
                                        );

                                        // booking DP yang belum lunas -> tombol pelunasan
                                        $bisaDilunasi = $booking->status_pembayaran === 'dp'
                                            && $booking->status_booking === 'disetujui'
                                            && $booking->schedule?->tanggal_berangkat
                                            && $booking->hariKeberangkatan() > 1;
                                    @endphp

                                    <tr>
                                        <td>
                                            <strong>{{ $kode }}</strong>
                                            <br><small class="muted">{{ $booking->created_at?->format('d M Y H:i') }}</small>
                                        </td>
                                        <td>{{ $paket }}</td>
                                        <td>{{ $tanggal }}</td>
                                        <td>{{ $booking->jumlah_peserta }} orang</td>
                                        <td>Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</td>
                                        <td>
                                            <span class="badge
                                                @if($booking->status_pembayaran === 'lunas') green
                                                @elseif($booking->status_pembayaran === 'dp') orange
                                                @else muted-badge @endif">
                                                {{ $booking->status_pembayaran === 'lunas' ? 'Lunas' : ($booking->status_pembayaran === 'dp' ? 'DP 50%' : 'Belum Bayar') }}
                                            </span>
                                            @if ($booking->status_pembayaran === 'dp' && $booking->sisaPelunasan() > 0)
                                                <br><small class="muted">
                                                    Sisa Rp {{ number_format($booking->sisaPelunasan(), 0, ',', '.') }}
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="status {{ $statusClass }}">{{ $statusLabel }}</span>
                                            @if (in_array($booking->status_booking, ['ditolak', 'dibatalkan'], true) && $booking->alasan_penolakan)
                                                <div style="margin-top: 6px; white-space: pre-wrap"><strong>{{ $booking->status_booking === 'ditolak' ? 'Alasan penolakan' : 'Alasan pembatalan' }}:</strong> {{ $booking->alasan_penolakan }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($bisaDilunasi)
                                                <a class="btn btn-primary" style="font-size: 13px; padding: 7px 12px; margin-bottom: 6px"
                                                    href="{{ route('booking.payRemaining', $booking) }}">
                                                    💰 Lunasi Rp {{ number_format($booking->sisaPelunasan(), 0, ',', '.') }}
                                                </a>
                                                <br>
                                            @endif
                                            @if ($bisaDibatalkan)
                                                <form method="POST"
                                                    action="{{ route('booking.cancel', $booking) }}"
                                                    style="display: inline">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="btn btn-danger"
                                                        data-modal-open="modal-confirm"
                                                        data-confirm="Yakin batalkan pesanan {{ $kode }}? Kursi yang ditahan akan dikembalikan ke kuota."
                                                        data-confirm-label="Ya, Batalkan">
                                                        Batalkan
                                                    </button>
                                                </form>
                                            @else
                                                <span class="muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </main>

    <script>
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    </script>
@endsection
