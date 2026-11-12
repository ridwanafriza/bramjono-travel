@extends('layouts.admin')

@section('title', 'Detail Pesanan #{{ $booking->id }} - Panel Admin Bramjono')
@section('heading', 'Detail Pesanan')

@php
    use Illuminate\Support\Facades\Storage;
@endphp

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Detail Pesanan #{{ $booking->id }}</h2>
            <p>Verifikasi pembayaran dan data pemesan sebelum menyetujui pemesanan.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.bookings.index') }}">Kembali ke Daftar</a>
    </div>

    @if ($booking->status_booking === 'menunggu_verifikasi')
        <div style="margin-bottom: 18px; padding: 12px 16px; background: #fef3c7; border-radius: 8px; border-left: 4px solid #d97706">
            <strong>Status:</strong> Menunggu Verifikasi &nbsp;|&nbsp;
            <strong>Pembayaran:</strong>
            <span class="badge
                @if($booking->status_pembayaran === 'dp') orange
                @else muted-badge @endif">
                {{ $booking->status_pembayaran === 'dp' ? 'DP 50%' : ($booking->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Bayar') }}
            </span>
        </div>
    @elseif ($booking->status_booking === 'disetujui')
        <div style="margin-bottom: 18px; padding: 12px 16px; background: #d1fae5; border-radius: 8px; border-left: 4px solid #10b981">
            <strong>Status:</strong> Disetujui &nbsp;|&nbsp;
            <strong>Pembayaran:</strong>
            <span class="badge orange">{{ $booking->status_pembayaran === 'lunas' ? 'Lunas' : 'DP 50%' }}</span>
        </div>
    @elseif ($booking->status_booking === 'ditolak')
        <div style="margin-bottom: 18px; padding: 12px 16px; background: #fee2e2; border-radius: 8px; border-left: 4px solid #ef4444">
            <strong>Status:</strong> Ditolak
            @if ($booking->alasan_penolakan)
                <p style="white-space: pre-wrap"><strong>Alasan penolakan:</strong> {{ $booking->alasan_penolakan }}</p>
            @endif
        </div>
    @endif

    <div class="form-card" style="max-width: 900px">
        <div class="form-grid">
            <div>
                <strong>Kode Pesanan</strong>
                <div style="margin-top: 6px">BRM-{{ str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT) }}</div>
            </div>
            <div>
                <strong>Tanggal Pemesanan</strong>
                <div style="margin-top: 6px">{{ $booking->created_at?->format('d M Y H:i') }}</div>
            </div>
            <div class="full">
                <strong>Nama Pemesan</strong>
                <div style="margin-top: 6px">{{ $booking->nama_pemesan }}</div>
            </div>
            <div>
                <strong>No. WhatsApp</strong>
                <div style="margin-top: 6px">{{ $booking->no_hp_pemesan }}</div>
            </div>
            <div>
                <strong>Email</strong>
                <div style="margin-top: 6px">{{ $booking->email_pemesan }}</div>
            </div>
            <div>
                <strong>Paket</strong>
                <div style="margin-top: 6px">{{ $booking->schedule?->package->nama_paket ?? '-' }}</div>
            </div>
            <div>
                <strong>Jadwal</strong>
                <div style="margin-top: 6px">
                    {{ $booking->schedule?->tanggal_berangkat?->format('d M Y') }} –
                    {{ $booking->schedule?->tanggal_pulang?->format('d M Y') }}
                </div>
            </div>
            <div>
                <strong>Jumlah Peserta</strong>
                <div style="margin-top: 6px">{{ $booking->jumlah_peserta }} orang</div>
            </div>
            <div>
                <strong>Total Harga</strong>
                <div style="margin-top: 6px">Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</div>
            </div>
            <div>
                <strong>Metode Pembayaran</strong>
                <div style="margin-top: 6px">
                    {{ $booking->status_pembayaran === 'lunas' ? 'Full (Lunas)' : ($booking->status_pembayaran === 'dp' ? 'DP 50%' : '-') }}
                </div>
            </div>
            <div>
                <strong>Status Pembayaran</strong>
                <div style="margin-top: 6px">
                    <span class="badge
                        @if($booking->status_pembayaran === 'lunas') orange
                        @elseif($booking->status_pembayaran === 'dp') orange
                        @else muted-badge @endif">
                        {{ $booking->status_pembayaran === 'lunas' ? 'Lunas' : ($booking->status_pembayaran === 'dp' ? 'DP 50%' : 'Belum Bayar') }}
                    </span>
                </div>
            </div>
            <div>
                <strong>Nominal Dibayar</strong>
                <div style="margin-top: 6px">
                    {{ $booking->nominal_bayar ? 'Rp ' . number_format($booking->nominal_bayar, 0, ',', '.') : '-' }}
                </div>
            </div>
            <div class="full">
                <strong>Bukti Transfer</strong>
                <div style="margin-top: 6px">
                    @if ($booking->bukti_transfer)
                        <img src="{{ Storage::disk('public')->url($booking->bukti_transfer) }}"
                            alt="Bukti transfer" style="max-width: 300px; max-height: 300px; border-radius: 8px; border: 1px solid var(--line)">
                        <br><a href="{{ Storage::disk('public')->url($booking->bukti_transfer) }}" target="_blank"
                            class="btn btn-soft" style="font-size: 13px; margin-top: 6px">
                            Buka bukti asli
                        </a>
                    @else
                        <div style="color: #dc2626; font-size: 14px">Belum diunggah</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Aksi Verifikasi --}}
        @if ($booking->status_booking === 'menunggu_verifikasi')
            <div style="margin-top: 24px; display: flex; gap: 10px; flex-wrap: wrap">
                {{-- Verifikasi --}}
                @if ($booking->status_pembayaran !== 'belum_dp' && $booking->bukti_transfer)
                    <form method="POST" action="{{ route('admin.bookings.verify', $booking) }}"
                        onsubmit="return confirm('Yakin memverifikasi pemesanan ini?')">
                        @csrf
                        @method('PUT')

                        <button class="btn btn-primary" type="submit">
                            Verifikasi
                        </button>
                    </form>
                @elseif (!$booking->bukti_transfer)
                    <div style="padding: 10px; background: #fee2e2; border-radius: 8px; color: #b91c1c; font-size: 14px">
                        ⚠ Tidak dapat diverifikasi — customer belum mengunggah bukti transfer.
                    </div>
                @else
                    <div style="padding: 10px; background: #fee2e2; border-radius: 8px; color: #b91c1c; font-size: 14px">
                        ⚠ Tidak dapat diverifikasi — customer belum melakukan pembayaran.
                    </div>
                @endif

                {{-- Tolak --}}
                <form method="POST" action="{{ route('admin.bookings.reject', $booking) }}"
                    style="display: inline"
                    onsubmit="return confirm('Yakin menolak pemesanan ini?')">
                    @csrf
                    @method('PUT')

                    <label style="margin-right: 8px; display: block; margin-bottom: 6px">
                        Alasan Penolakan
                        <textarea name="alasan" rows="2" placeholder="Tulis alasan penolakan" required></textarea>
                    </label>

                    <button class="btn btn-danger" type="submit">
                        Tolak
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection

<script>
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
</script>
