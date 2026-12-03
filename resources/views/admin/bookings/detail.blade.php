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
        <div style="display: flex; gap: 8px; flex-wrap: wrap">
            {{-- Cetak Invoice / E-Ticket PDF (poin #6) --}}
            <a class="btn btn-outline" href="{{ route('booking.invoice', $booking) }}">
                <i data-lucide="file-down"></i> Cetak Invoice (PDF)
            </a>
            <a class="btn btn-outline" href="{{ route('admin.bookings.index') }}">Kembali ke Daftar</a>
        </div>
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
    @elseif ($booking->status_booking === 'dibatalkan')
        <div style="margin-bottom: 18px; padding: 12px 16px; background: #fee2e2; border-radius: 8px; border-left: 4px solid #ef4444">
            <strong>Status:</strong> Dibatalkan
            @if ($booking->alasan_penolakan)
                <p style="white-space: pre-wrap"><strong>Alasan pembatalan:</strong> {{ $booking->alasan_penolakan }}</p>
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
                <strong>Konfirmasi WhatsApp</strong>
                <div style="margin-top: 6px">
                    {{ $booking->whatsapp_sent_at?->format('d M Y H:i') ?? 'Belum dikirim' }}
                </div>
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
                <strong>Catatan Tambahan</strong>
                <div style="margin-top: 6px; white-space: pre-wrap; word-break: break-word">
                    {{ $booking->catatan_tambahan ?: '-' }}
                </div>
            </div>
            @if ($booking->peserta->isNotEmpty())
                <div class="full">
                    <strong>Daftar Peserta</strong>
                    <ol style="margin: 6px 0 0; padding-left: 20px">
                        @foreach ($booking->peserta as $peserta)
                            <li>
                                {{ $peserta->nama }}@if ($peserta->nomor_kursi) — kursi {{ $peserta->nomor_kursi }}@endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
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

        {{-- Info pelunasan sisa DP + verifikasi bukti pelunasan --}}
        @if ($booking->status_pembayaran === 'dp' && $booking->status_booking !== 'menunggu_verifikasi')
            <div style="margin-top: 24px; padding: 14px 16px; background: #eff6ff;
                border-radius: 8px; border-left: 4px solid #2563eb">
                <strong>Sisa Pelunasan:</strong>
                Rp {{ number_format($sisa, 0, ',', '.') }}
                @if ($sisa > 0 && $booking->schedule?->tanggal_berangkat)
                    <span style="font-size: 13px">
                        — batas {{ $booking->schedule->tanggal_berangkat->copy()->subDays(2)->format('d M Y') }} (H-2),
                        hangus otomatis di H-1.
                    </span>
                @endif
            </div>
        @endif

        @if ($pelunasan)
            <div style="margin-top: 18px; padding: 16px; border: 1px solid var(--line);
                border-radius: 10px; background: #fff">
                <div style="display: flex; align-items: center; justify-content: space-between;
                    gap: 10px; flex-wrap: wrap">
                    <strong style="font-size: 16px">Bukti Pelunasan Sisa DP</strong>
                    <span class="status {{ $pelunasan->statusBadgeClass() }}">{{ $pelunasan->statusLabel() }}</span>
                </div>

                <div style="margin-top: 10px; font-size: 14px; display: grid; gap: 6px">
                    <div><strong>Nominal:</strong>
                        Rp {{ number_format($pelunasan->nominal_bayar, 0, ',', '.') }}</div>
                    <div><strong>Dikirim:</strong>
                        {{ $pelunasan->created_at?->format('d M Y H:i') ?? '-' }}</div>
                    @if ($pelunasan->alasan_penolakan)
                        <div style="color: #b91c1c; white-space: pre-wrap">
                            <strong>Alasan penolakan:</strong> {{ $pelunasan->alasan_penolakan }}</div>
                    @endif
                </div>

                @if ($pelunasan->bukti_transfer)
                    <div style="margin-top: 10px">
                        <img src="{{ Storage::disk('public')->url($pelunasan->bukti_transfer) }}"
                            alt="Bukti pelunasan" style="max-width: 300px; max-height: 300px;
                            border-radius: 8px; border: 1px solid var(--line)">
                        <br><a href="{{ Storage::disk('public')->url($pelunasan->bukti_transfer) }}"
                            target="_blank" class="btn btn-soft" style="font-size: 13px; margin-top: 6px">
                            Buka bukti asli
                        </a>
                    </div>
                @endif

                @if ($pelunasan->status === 'menunggu_verifikasi')
                    <div style="margin-top: 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-start">
                        <form method="POST" action="{{ route('admin.pelunasan.verify', $pelunasan) }}">
                            @csrf
                            @method('PUT')
                            <button class="btn btn-primary" type="submit"
                                data-modal-open="modal-confirm"
                                data-confirm="Yakin memverifikasi pelunasan pesanan {{ $booking->kode() }}? Status jadi LUNAS."
                                data-confirm-label="Ya, Verifikasi Pelunasan">Verifikasi Pelunasan</button>
                        </form>

                        <form method="POST" action="{{ route('admin.pelunasan.reject', $pelunasan) }}"
                            style="display: inline">
                            @csrf
                            @method('PUT')
                            <label style="margin-right: 8px; display: block; margin-bottom: 6px">
                                Alasan Penolakan
                                <textarea name="alasan" rows="2" maxlength="500" placeholder="Tulis alasan penolakan" required></textarea>
                            </label>
                            <button class="btn btn-danger" type="submit"
                                data-modal-open="modal-confirm"
                                data-confirm="Yakin menolak bukti pelunasan pesanan {{ $booking->kode() }}?"
                                data-confirm-label="Ya, Tolak Pelunasan">Tolak</button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        {{-- Aksi Tandai Selesai: hanya untuk pesanan yang sudah disetujui --}}
        @if ($booking->status_booking === 'disetujui')
            <div style="margin-top: 24px; display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-start">
                <form method="POST" action="{{ route('admin.bookings.selesai', $booking) }}">
                    @csrf
                    @method('PUT')
                    <button class="btn btn-primary" type="submit"
                        data-modal-open="modal-confirm"
                        data-confirm="Yakin menandai pesanan {{ $booking->kode() }} sebagai SELESAI? Tindakan ini tidak bisa dibatalkan."
                        data-confirm-label="Ya, Tandai Selesai">
                        Tandai Selesai
                    </button>
                </form>
                <span class="muted" style="font-size: 13px; align-self: center">
                    Trip sudah berakhir? Tandai selesai — atau biarkan, otomatis selesai setelah tanggal pulang.
                </span>
            </div>
        @endif

        {{-- Aksi Verifikasi --}}
        @if ($booking->status_booking === 'menunggu_verifikasi')
            <div style="margin-top: 24px; display: flex; gap: 10px; flex-wrap: wrap">
                {{-- Verifikasi --}}
                @if ($booking->status_pembayaran !== 'belum_dp' && $booking->bukti_transfer)
                    <form method="POST" action="{{ route('admin.bookings.verify', $booking) }}">
                        @csrf
                        @method('PUT')

                        <button class="btn btn-primary" type="submit"
                            data-modal-open="modal-confirm"
                            data-confirm="Yakin memverifikasi pemesanan {{ $booking->kode() }}?"
                            data-confirm-label="Ya, Verifikasi">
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
                    style="display: inline">
                    @csrf
                    @method('PUT')

                    <label style="margin-right: 8px; display: block; margin-bottom: 6px">
                        Alasan Penolakan
                        <textarea name="alasan" rows="2" maxlength="500" placeholder="Tulis alasan penolakan" required></textarea>
                    </label>

                    <button class="btn btn-danger" type="submit"
                        data-modal-open="modal-confirm"
                        data-confirm="Yakin menolak pemesanan {{ $booking->kode() }}?"
                        data-confirm-label="Ya, Tolak">
                        Tolak
                    </button>
                </form>
            </div>
        @endif

        {{-- Aksi Batalkan: hanya admin/superadmin (revisi — customer tidak
             lagi bisa membatalkan sendiri). Alasan wajib, tampil ke
             customer sebagai "Alasan pembatalan". --}}
        @if (in_array($booking->status_booking, ['menunggu_verifikasi', 'disetujui'], true))
            <div style="margin-top: 24px; display: flex; gap: 10px; flex-wrap: wrap">
                <form method="POST" action="{{ route('admin.bookings.batal', $booking) }}"
                    style="display: inline">
                    @csrf
                    @method('PUT')

                    <label style="margin-right: 8px; display: block; margin-bottom: 6px">
                        Alasan Pembatalan
                        <textarea name="alasan" rows="2" maxlength="500" placeholder="Tulis alasan pembatalan" required></textarea>
                    </label>

                    <button class="btn btn-danger" type="submit"
                        data-modal-open="modal-confirm"
                        data-confirm="Yakin membatalkan pesanan {{ $booking->kode() }}? Kursi yang ditahan akan dikembalikan ke kuota."
                        data-confirm-label="Ya, Batalkan">
                        Batalkan Pesanan
                    </button>
                </form>
                <span class="muted" style="font-size: 13px; align-self: center">
                    Hanya admin/superadmin yang bisa membatalkan; customer diarahkan menghubungi admin.
                </span>
            </div>
        @endif
    </div>
@endsection

<script>
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
</script>
