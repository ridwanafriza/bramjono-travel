{{--
    PDF Invoice / E-Ticket (barryvdh/laravel-dompdf, poin #6).

    Catatan dompdf:
    - Layout pakai <table> biasa, JANGAN flexbox / grid.
    - Font 'DejaVu Sans' supaya karakter Indonesia & simbol aman (font default
      serif/helvetica hanya punya glyph dasar).
    - Hindari emoji.
    - Inline style lewat <style> di head; selector kompleks & sticky belum
      didukung.
--}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Invoice {{ $booking->kode() }} — Bramjono Transwisata</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #1f2937;
            margin: 0;
        }

        .head {
            border-bottom: 3px solid #0f766e;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .head td {
            vertical-align: top;
        }

        .brand {
            font-size: 17px;
            font-weight: bold;
            color: #0f766e;
        }

        .brand-sub {
            font-size: 9.5px;
            color: #6b7280;
            margin-top: 3px;
        }

        .doc-title {
            text-align: right;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .doc-sub {
            text-align: right;
            font-size: 9.5px;
            color: #6b7280;
            margin-top: 3px;
        }

        h3 {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #0f766e;
            margin: 20px 0 7px;
        }

        table.grid,
        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.grid td,
        table.data td,
        table.data th {
            border: 1px solid #d1d5db;
            padding: 7px 9px;
            vertical-align: top;
        }

        table.data th {
            background: #f0fdfa;
            text-align: left;
            font-weight: bold;
            width: 34%;
        }

        table.list {
            width: 100%;
            border-collapse: collapse;
        }

        table.list thead th {
            background: #0f766e;
            color: #fff;
            text-align: left;
            padding: 7px 9px;
            border: 1px solid #0f766e;
        }

        table.list tbody td {
            padding: 7px 9px;
            border: 1px solid #d1d5db;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: bold;
            color: #fff;
            background: #6b7280;
        }

        .badge-green {
            background: #15803d;
        }

        .badge-orange {
            background: #c2410c;
        }

        .badge-red {
            background: #b91c1c;
        }

        .badge-grey {
            background: #4b5563;
        }

        .note {
            margin-top: 16px;
            padding: 10px 12px;
            background: #f0fdfa;
            border: 1px solid #99f6e4;
            border-left: 4px solid #0f766e;
            font-size: 9.5px;
            line-height: 1.6;
        }

        .footer {
            margin-top: 26px;
            padding-top: 9px;
            border-top: 1px solid #d1d5db;
            font-size: 9px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>

<body>
    <table class="head">
        <tr>
            <td style="width: 62%">
                <div class="brand">Bramjono Transwisata</div>
                <div class="brand-sub">
                    Wisata, Open Trip, Paket Travel & Custom Trip<br>
                    www.bramjonotranswisata.id
                </div>
            </td>
            <td style="width: 38%">
                <div class="doc-title">INVOICE / E-TICKET</div>
                <div class="doc-sub">Kode Pesanan: <strong>{{ $booking->kode() }}</strong></div>
                <div class="doc-sub">
                    Dibuat: {{ $booking->created_at?->format('d/m/Y H:i') ?? '-' }}
                </div>
            </td>
        </tr>
    </table>

    <h3>Ringkasan Pesanan</h3>
    <table class="grid">
        <tr>
            <td style="width: 50%">
                <strong>Kode Pesanan</strong><br>{{ $booking->kode() }}
            </td>
            <td style="width: 50%">
                <strong>Status Pesanan</strong><br>
                @php
                    $badgeClass = match ($booking->status_booking) {
                        'disetujui', 'selesai' => 'badge-green',
                        'ditolak', 'dibatalkan' => 'badge-red',
                        default => 'badge-orange',
                    };
                @endphp
                <span class="badge {{ $badgeClass }}">{{ ucfirst($booking->status_booking) }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <strong>Status Pembayaran</strong><br>
                @php
                    $bayarClass = $booking->status_pembayaran === 'lunas'
                        ? 'badge-green'
                        : ($booking->status_pembayaran === 'dp' ? 'badge-orange' : 'badge-grey');
                    $bayarLabel = match ($booking->status_pembayaran) {
                        'lunas' => 'Lunas',
                        'dp' => 'DP 50%',
                        default => 'Belum Bayar',
                    };
                @endphp
                <span class="badge {{ $bayarClass }}">{{ $bayarLabel }}</span>
            </td>
            <td>
                <strong>Jumlah Peserta</strong><br>{{ $booking->jumlah_peserta }} orang
            </td>
        </tr>
    </table>

    <h3>Data Pemesan</h3>
    <table class="data">
        <tr>
            <th style="width: 26%">Nama</th>
            <td>{{ $booking->nama_pemesan }}</td>
        </tr>
        <tr>
            <th>No. HP / WhatsApp</th>
            <td>{{ $booking->no_hp_pemesan ?: '-' }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $booking->email_pemesan ?: '-' }}</td>
        </tr>
    </table>

    @if ($booking->peserta->isNotEmpty())
        <h3>Daftar Peserta</h3>
        <table class="list">
            <thead>
                <tr>
                    <th style="width: 10%">No</th>
                    <th>Nama Peserta</th>
                    <th style="width: 25%">Nomor Kursi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($booking->peserta as $peserta)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $peserta->nama }}</td>
                        <td>{{ $peserta->nomor_kursi ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h3>Rincian Perjalanan</h3>
    <table class="list">
        <thead>
            <tr>
                <th>Paket Wisata</th>
                <th>Tanggal Berangkat</th>
                <th>Tanggal Pulang</th>
                <th class="num">Harga</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    {{ $booking->schedule?->package->nama_paket ?? $booking->package?->nama_paket ?? '-' }}
                </td>
                <td>
                    {{ $booking->schedule?->tanggal_berangkat?->format('d/m/Y') ?? '-' }}
                </td>
                <td>
                    {{ $booking->schedule?->tanggal_pulang?->format('d/m/Y') ?? '-' }}
                </td>
                <td class="num">
                    Rp {{ number_format((float) $booking->total_harga, 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>

    <h3>Ringkasan Biaya</h3>
    <table class="data">
        <tr>
            <th>Total Harga</th>
            <td class="num" style="text-align: right">
                Rp {{ number_format((float) $booking->total_harga, 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <th>Sudah Dibayar</th>
            <td class="num" style="text-align: right">
                Rp {{ number_format($dibayar, 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <th>Sisa Pelunasan</th>
            <td class="num" style="text-align: right">
                <strong>Rp {{ number_format($sisa, 0, ',', '.') }}</strong>
            </td>
        </tr>
    </table>

    @if ($booking->catatan_tambahan)
        <h3>Catatan Tambahan</h3>
        <table class="data">
            <tr>
                <td style="white-space: pre-wrap">{{ $booking->catatan_tambahan }}</td>
            </tr>
        </table>
    @endif

    @if ($booking->status_booking === 'ditolak' && $booking->alasan_penolakan)
        <div class="note">
            <strong>Pesanan ini ditolak.</strong><br>
            Alasan: {{ $booking->alasan_penolakan }}
        </div>
    @elseif ($booking->status_booking === 'dibatalkan')
        <div class="note">
            <strong>Pesanan ini sudah dibatalkan</strong> dan tidak berlaku sebagai e-ticket.
        </div>
    @else
        <div class="note">
            <strong>Cara pakai e-ticket:</strong><br>
            1. Tunjukkan dokumen ini (cetak atau dari layar HP) kepada crew saat keberangkatan.<br>
            2. Datang 30 menit sebelum jam keberangkatan sesuai jadwal di atas.<br>
            3. Pelunasan (kalau masih ada sisa) dibayar paling lambat H-2 sebelum keberangkatan.
        </div>
    @endif

    <div class="footer">
        Dokumen ini diterbitkan otomatis oleh sistem Bramjono Transwisata pada
        {{ now()->format('d/m/Y H:i') }} — bukti resmi pemesanan.
    </div>
</body>

</html>
