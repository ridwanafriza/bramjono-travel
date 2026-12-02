{{--
    PDF Laporan Pemesanan (dompdf, poin #6) — A4 landscape.

    Aturan dompdf: pakai <table> biasa, font DejaVu Sans, tanpa emoji,
    tanpa flexbox / sticky.
--}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Pemesanan — Bramjono Transwisata</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            color: #1f2937;
            margin: 0;
        }

        .head {
            border-bottom: 3px solid #0f766e;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .head td {
            vertical-align: top;
        }

        .brand {
            font-size: 16px;
            font-weight: bold;
            color: #0f766e;
        }

        .brand-sub {
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }

        .doc-title {
            text-align: right;
            font-size: 14px;
            font-weight: bold;
        }

        .doc-sub {
            text-align: right;
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }

        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .summary td {
            border: 1px solid #d1d5db;
            padding: 7px 9px;
            width: 25%;
        }

        .summary .label {
            font-size: 8.5px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .summary .value {
            font-size: 13px;
            font-weight: bold;
            margin-top: 3px;
        }

        table.list {
            width: 100%;
            border-collapse: collapse;
        }

        table.list thead th {
            background: #0f766e;
            color: #fff;
            border: 1px solid #0f766e;
            padding: 6px 7px;
            text-align: left;
            font-size: 9px;
        }

        table.list tbody td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
        }

        table.list tbody tr:nth-child(even) td {
            background: #f9fafb;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 26px 10px;
            color: #6b7280;
        }

        .footer {
            margin-top: 16px;
            font-size: 8.5px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>

<body>
    <table class="head">
        <tr>
            <td style="width: 55%">
                <div class="brand">Bramjono Transwisata</div>
                <div class="brand-sub">Laporan Pemesanan — dicetak {{ now()->format('d/m/Y H:i') }}</div>
            </td>
            <td style="width: 45%">
                <div class="doc-title">LAPORAN PEMESANAN</div>
                <div class="doc-sub">
                    Periode booking:
                    {{ $bookingFrom !== '' ? \Carbon\Carbon::parse($bookingFrom)->format('d/m/Y') : 'semua' }}
                    —
                    {{ $bookingTo !== '' ? \Carbon\Carbon::parse($bookingTo)->format('d/m/Y') : 'sekarang' }}
                </div>
                <div class="doc-sub">
                    Status:
                    {{ $status !== '' ? ($statusOptions[$status] ?? $status) : 'semua' }} |
                    Pembayaran:
                    {{ $payment !== '' ? ($paymentOptions[$payment] ?? $payment) : 'semua' }}
                </div>
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Jumlah Pesanan</div>
                <div class="value">{{ $summary['jumlah'] }}</div>
            </td>
            <td>
                <div class="label">Total Peserta</div>
                <div class="value">{{ $summary['peserta'] }} orang</div>
            </td>
            <td>
                <div class="label">Nilai Pesanan</div>
                <div class="value">Rp {{ number_format($summary['nilai'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Dibuat oleh</div>
                <div class="value" style="font-size: 10px">
                    {{ auth()->user()?->name ?? '-' }}
                </div>
            </td>
        </tr>
    </table>

    <table class="list">
        <thead>
            <tr>
                <th style="width: 8%">Kode</th>
                <th style="width: 7%">Tgl Booking</th>
                <th style="width: 14%">Customer</th>
                <th style="width: 15%">Paket</th>
                <th style="width: 7%">Berangkat</th>
                <th style="width: 5%" class="num">Peserta</th>
                <th style="width: 10%" class="num">Total</th>
                <th style="width: 10%" class="num">Dibayar</th>
                <th style="width: 9%">Pembayaran</th>
                <th style="width: 9%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td><strong>{{ $booking->kode() }}</strong></td>
                    <td>{{ $booking->created_at?->format('d/m/Y') ?? '-' }}</td>
                    <td>
                        {{ $booking->nama_pemesan }}
                        <br><span style="color: #6b7280; font-size: 8.5px">{{ $booking->email_pemesan }}</span>
                    </td>
                    <td>{{ $booking->schedule?->package?->nama_paket ?? $booking->package?->nama_paket ?? '-' }}</td>
                    <td>{{ $booking->schedule?->tanggal_berangkat?->format('d/m/Y') ?? '-' }}</td>
                    <td class="num">{{ $booking->jumlah_peserta }}</td>
                    <td class="num">{{ number_format((float) $booking->total_harga, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float) ($booking->nominal_bayar ?? 0), 0, ',', '.') }}</td>
                    <td>{{ $booking->status_pembayaran === 'belum_dp' ? 'Belum Bayar' : ($booking->status_pembayaran === 'dp' ? 'DP 50%' : 'Lunas') }}</td>
                    <td>{{ ucfirst($booking->status_booking) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="empty">Tidak ada pemesanan yang cocok dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Nilai pesanan tidak menghitung pemesanan yang dibatalkan atau ditolak.
        Dokumen ini dihasilkan otomatis oleh panel admin Bramjono Transwisata.
    </div>
</body>

</html>
