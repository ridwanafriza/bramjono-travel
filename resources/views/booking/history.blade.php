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
                @if ($totalAll > 0)
                    {{-- ===== Filter tipe pesanan: Open Trip / Paket Travel / Custom Trip ===== --}}
                    <form method="GET" action="{{ route('booking.history') }}" class="filters">
                        <div class="field" style="max-width: 320px">
                            <label for="tipe">Tipe Pesanan</label>
                            <select id="tipe" name="tipe">
                                @foreach ($tipeOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($tipe === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field" style="flex: 0 0 auto; justify-content: flex-end">
                            <button class="btn btn-primary" type="submit">Terapkan</button>
                        </div>
                        @if ($tipe !== '')
                            <div class="field" style="flex: 0 0 auto; justify-content: flex-end">
                                <a class="btn btn-outline" href="{{ route('booking.history') }}">Reset</a>
                            </div>
                        @endif
                    </form>
                @endif

                @if ($rows->isEmpty())
                    <div class="table-wrap">
                        <div style="text-align: center; padding: 48px 16px" class="muted">
                            <i data-lucide="clock" style="width: 48px; height: 48px; margin-bottom: 12px; opacity: 0.4"></i>
                            @if ($totalAll > 0)
                                <p>Tidak ada pesanan bertipe {{ $tipeOptions[$tipe] ?? 'tersebut' }}.</p>
                                <a class="btn btn-outline" href="{{ route('booking.history') }}">Tampilkan Semua Pesanan</a>
                            @else
                                <p>Belum ada pemesanan.</p>
                                <a class="btn btn-primary" href="{{ route('packages.index') }}">Lihat Katalog Paket</a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table pesanan-table">
                            <thead>
                                <tr>
                                    <th>Kode Pesanan</th>
                                    <th>Tipe</th>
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
                                @foreach ($rows as $row)
                                    @php
                                        // badge tipe — penanda visual hasil filter di atas
                                        $tipeClass = match ($row->tipe) {
                                            'custom_trip' => 'orange',
                                            'open_trip' => 'cyan',
                                            default => '',
                                        };
                                    @endphp

                                    @if ($row instanceof \App\Models\Booking)
                                        @php
                                            $kode = 'BRM-' . str_pad((string) $row->id, 5, '0', STR_PAD_LEFT);
                                            $tanggal = $row->schedule?->tanggal_berangkat?->format('d M Y')
                                                ?? $row->created_at?->format('d M Y');
                                            $paket = $row->schedule?->package->nama_paket
                                                ?? $row->package?->nama_paket
                                                ?? '-';
                                            $statusLabel = match ($row->status_booking) {
                                                'disetujui' => 'Disetujui',
                                                'ditolak' => 'Ditolak',
                                                'dibatalkan' => 'Dibatalkan',
                                                'selesai' => 'Selesai',
                                                default => 'Menunggu Verifikasi',
                                            };
                                            $statusClass = match ($row->status_booking) {
                                                'disetujui', 'selesai' => 'success',
                                                'ditolak', 'dibatalkan' => 'danger',
                                                default => 'pending',
                                            };
                                            // booking DP yang belum lunas -> tombol pelunasan
                                            $bisaDilunasi = $row->status_pembayaran === 'dp'
                                                && $row->status_booking === 'disetujui'
                                                && $row->schedule?->tanggal_berangkat
                                                && $row->hariKeberangkatan() > 1;
                                            // customer boleh batalkan kalau masih menunggu verifikasi
                                            $bisaDibatalkan = $row->status_booking === 'menunggu_verifikasi';
                                            // cetak Invoice/E-Ticket PDF (poin #6) — yang ditolak /
                                            // dibatalkan tidak berlaku sebagai tiket
                                            $bisaCetakInvoice = ! in_array($row->status_booking, ['ditolak', 'dibatalkan'], true);
                                            $labelCetak = in_array($row->status_booking, ['disetujui', 'selesai'], true)
                                                ? 'E-Ticket'
                                                : 'Cetak Invoice';
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $kode }}</strong>
                                                <br><small class="muted">{{ $row->created_at?->format('d M Y H:i') }}</small>
                                            </td>
                                            <td><span class="badge {{ $tipeClass }}">{{ $tipeOptions[$row->tipe] ?? '-' }}</span></td>
                                            <td class="cell-paket">
                                                {{ $paket }}
                                                @if ($row->catatan_tambahan)
                                                    <br><small class="muted" style="white-space: pre-wrap; word-break: break-word">
                                                        <strong>Catatan:</strong> {{ $row->catatan_tambahan }}
                                                    </small>
                                                @endif
                                            </td>
                                            <td>{{ $tanggal }}</td>
                                            <td>
                                                {{ $row->jumlah_peserta }} orang
                                                @if ($row->peserta->isNotEmpty())
                                                    <br><small class="muted">
                                                        @foreach ($row->peserta as $peserta)
                                                            {{ $peserta->nama }}@if ($peserta->nomor_kursi) · kursi {{ $peserta->nomor_kursi }}@endif
                                                            @if (! $loop->last)<br>@endif
                                                        @endforeach
                                                    </small>
                                                @endif
                                            </td>
                                            <td>Rp {{ number_format($row->total_harga, 0, ',', '.') }}</td>
                                            <td>
                                                <span class="badge
                                                    @if($row->status_pembayaran === 'lunas') green
                                                    @elseif($row->status_pembayaran === 'dp') orange
                                                    @else muted-badge @endif">
                                                    {{ $row->status_pembayaran === 'lunas' ? 'Lunas' : ($row->status_pembayaran === 'dp' ? 'DP 50%' : 'Belum Bayar') }}
                                                </span>
                                                @if ($row->status_pembayaran === 'dp' && $row->sisaPelunasan() > 0)
                                                    <br><small class="muted">
                                                        Sisa Rp {{ number_format($row->sisaPelunasan(), 0, ',', '.') }}
                                                    </small>
                                                @endif
                                            </td>
                                            <td class="cell-status">
                                                <span class="status {{ $statusClass }}">{{ $statusLabel }}</span>
                                                @if (in_array($row->status_booking, ['ditolak', 'dibatalkan'], true) && $row->alasan_penolakan)
                                                    <div class="cell-alasan" style="white-space: pre-wrap"><strong>{{ $row->status_booking === 'ditolak' ? 'Alasan penolakan' : 'Alasan pembatalan' }}:</strong> {{ $row->alasan_penolakan }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($bisaCetakInvoice)
                                                    <a class="btn btn-outline" style="font-size: 13px; padding: 7px 12px; margin-bottom: 6px"
                                                        href="{{ route('booking.invoice', $row) }}">
                                                        🎫 {{ $labelCetak }}
                                                    </a>
                                                    <br>
                                                @endif
                                                @if ($bisaDilunasi)
                                                    <a class="btn btn-primary" style="font-size: 13px; padding: 7px 12px; margin-bottom: 6px"
                                                        href="{{ route('booking.payRemaining', $row) }}">
                                                        💰 Lunasi Rp {{ number_format($row->sisaPelunasan(), 0, ',', '.') }}
                                                    </a>
                                                    <br>
                                                @endif
                                                @unless (in_array($row->status_booking, ['ditolak', 'dibatalkan'], true))
                                                    <a class="btn btn-outline" style="font-size: 13px; padding: 7px 12px; margin-bottom: 6px"
                                                        href="{{ route('booking.whatsapp', $row) }}" target="_blank" rel="noopener">
                                                        💬 WhatsApp Admin
                                                    </a>
                                                    <br>
                                                @endunless
                                                @if ($bisaDibatalkan)
                                                    <form method="POST"
                                                        action="{{ route('booking.cancel', $row) }}"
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
                                                @elseif (! $bisaCetakInvoice)
                                                    <span class="muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @else
                                        @php
                                            $kode = 'CUS-' . str_pad((string) $row->id, 5, '0', STR_PAD_LEFT);
                                            $statusLabel = $row->status_label;
                                            $statusClass = $row->statusBadgeClass();
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $kode }}</strong>
                                                <br><small class="muted">{{ $row->created_at?->format('d M Y H:i') }}</small>
                                            </td>
                                            <td><span class="badge {{ $tipeClass }}">{{ $tipeOptions[$row->tipe] ?? '-' }}</span></td>
                                            <td class="cell-paket">
                                                <strong>{{ $row->package->nama_paket ?? $row->jenis_permintaan_label }}</strong>
                                                <br><small class="muted">
                                                    {{ $row->package ? $row->jenis_permintaan_label . ' · ' : '' }}{{ $row->destinasi_rute }}
                                                </small>
                                            </td>
                                            <td>{{ $row->tanggal_berangkat?->format('d M Y') }}</td>
                                            <td>{{ $row->jumlah_peserta }} orang</td>
                                            <td><span class="muted">—</span></td>
                                            <td><span class="muted">—</span></td>
                                            <td class="cell-status">
                                                <span class="status {{ $statusClass }}">{{ $statusLabel }}</span>
                                                @if ($row->status === 'ditolak' && $row->alasan_penolakan)
                                                    <div class="cell-alasan" style="white-space: pre-wrap"><strong>Alasan penolakan:</strong> {{ $row->alasan_penolakan }}</div>
                                                @endif
                                            </td>
                                            <td><span class="muted">—</span></td>
                                        </tr>
                                    @endif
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
