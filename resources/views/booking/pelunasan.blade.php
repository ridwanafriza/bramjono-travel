@extends('layouts.app')

@section('title', 'Pelunasan DP - Bramjono Transwisata')

@section('content')
    <main>
        <section class="page-head">
            <div class="container">
                <span class="eyebrow">Pelunasan DP</span>
                <h1>Lunasi Sisa Pembayaran</h1>
                <p>Pesanan {{ $booking->kode() }} — {{ $booking->schedule?->package?->nama_paket ?? 'Paket Travel' }}</p>
            </div>
        </section>

        <section class="section">
            <div class="container" style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 22px; align-items: start">

                {{-- Kolom kiri: info + form / status --}}
                <div class="form-card">
                    {{-- Hitung mundur deadline --}}
                    @if ($hari !== null)
                        @if ($hari <= 1)
                            <div style="margin-bottom: 16px; padding: 12px 16px; background: #fee2e2;
                                border-radius: 8px; border-left: 4px solid #ef4444; color: #b91c1c">
                                <strong>Batas pelunasan sudah lewat (H-2).</strong>
                                Pesanan akan dibatalkan otomatis dan DP hangus. Silakan hubungi admin.
                            </div>
                        @elseif ($hari === 2)
                            <div style="margin-bottom: 16px; padding: 12px 16px; background: #fef3c7;
                                border-radius: 8px; border-left: 4px solid #d97706">
                                <strong>⚠ Hari ini batas pelunasan (H-2)!</strong>
                                Lunasi sekarang sebelum pesanan dibatalkan otomatis mulai H-1.
                            </div>
                        @else
                            <div style="margin-bottom: 16px; padding: 12px 16px; background: #d1fae5;
                                border-radius: 8px; border-left: 4px solid #10b981">
                                <strong>H-{{ $hari }}</strong> menuju keberangkatan —
                                batas pelunasan {{ $deadline?->format('d M Y') }} (H-2).
                            </div>
                        @endif
                    @endif

                    {{-- Status bukti pelunasan yang sudah dikirim --}}
                    @if ($pelunasan)
                        @if ($pelunasan->status === 'menunggu_verifikasi')
                            <div style="padding: 14px 16px; background: #fef3c7; border-radius: 8px;
                                border-left: 4px solid #d97706; margin-bottom: 16px">
                                <strong>Bukti pelunasan sedang menunggu verifikasi admin.</strong>
                                <div style="margin-top: 6px; font-size: 14px">
                                    Nominal: Rp {{ number_format($pelunasan->nominal_bayar, 0, ',', '.') }}
                                    &nbsp;·&nbsp; Dikirim {{ $pelunasan->created_at?->format('d M Y H:i') }}
                                </div>
                                @if ($pelunasan->bukti_transfer)
                                    <img src="{{ route('booking.pelunasan.proof', [$booking, $pelunasan]) }}"
                                        alt="Bukti pelunasan"
                                        style="max-width: 260px; max-height: 260px; border-radius: 8px;
                                            border: 1px solid var(--line); margin-top: 10px; display: block">
                                @endif
                            </div>
                        @elseif ($pelunasan->status === 'ditolak')
                            <div style="padding: 14px 16px; background: #fee2e2; border-radius: 8px;
                                border-left: 4px solid #ef4444; margin-bottom: 16px; color: #b91c1c">
                                <strong>Bukti pelunasan ditolak.</strong>
                                @if ($pelunasan->alasan_penolakan)
                                    <div style="margin-top: 6px; white-space: pre-wrap">
                                        Alasan: {{ $pelunasan->alasan_penolakan }}</div>
                                @endif
                                <div style="margin-top: 6px; font-size: 14px">
                                    Silakan perbaiki lalu unggah bukti baru di bawah ini.
                                </div>
                            </div>
                        @endif
                    @endif

                    {{-- Form pelunasan (hanya bila belum ada yang menunggu verifikasi) --}}
                    @if (! $adaMenunggu && $sisa > 0 && $hari !== null && $hari > 1)
                        <form method="POST" data-loading-form action="{{ route('booking.payRemaining.store', $booking) }}"
                            enctype="multipart/form-data">
                            @csrf

                            <div class="form-grid">
                                <label class="full">
                                    Bukti Transfer / Screenshot Pelunasan <span style="color: #dc2626">*</span>
                                    <input name="bukti_transfer" type="file"
                                        accept="image/jpg,image/jpeg,image/png,image/webp" required>
                                    <small class="muted">Format JPG, PNG, atau WebP. Maksimal 4 MB.</small>
                                    @error('bukti_transfer')
                                        <div class="form-error">{{ $message }}</div>
                                    @enderror
                                </label>

                                <label class="full">
                                    Nominal Pelunasan (Rp) <span style="color: #dc2626">*</span>
                                    <input name="nominal_bayar" type="number"
                                        value="{{ old('nominal_bayar', (int) $sisa) }}"
                                        min="1" step="1" required>
                                    <small class="muted">Sisa pelunasan: Rp {{ number_format($sisa, 0, ',', '.') }}</small>
                                    @error('nominal_bayar')
                                        <div class="form-error">{{ $message }}</div>
                                    @enderror
                                </label>
                            </div>

                            <div style="display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap">
                                <button class="btn btn-primary" type="submit" data-loading-label="Mengirim Bukti...">
                                    Kirim Bukti Pelunasan <i data-lucide="arrow-right"></i>
                                </button>
                                <a class="btn btn-outline" href="{{ route('booking.history') }}">Kembali ke Pesanan</a>
                            </div>
                        </form>
                    @elseif ($adaMenunggu)
                        <div class="muted" style="font-size: 14px">
                            Form pelunasan dikunci sampai bukti sebelumnya diverifikasi admin.
                            <a href="{{ route('booking.history') }}">Lihat status pesanan</a>
                        </div>
                    @elseif ($sisa <= 0)
                        <div style="padding: 14px 16px; background: #d1fae5; border-radius: 8px; color: #065f46">
                            ✅ Pesanan ini sudah lunas. Terima kasih!
                        </div>
                    @endif
                </div>

                {{-- Kolom kanan: rincian tagihan --}}
                <aside class="summary">
                    <span class="badge orange">DP 50%</span>
                    <h3>{{ $booking->schedule?->package?->nama_paket ?? 'Paket Travel' }}</h3>

                    <p>
                        {{ $booking->schedule?->tanggal_berangkat?->format('d M Y') ?? '-' }} –
                        {{ $booking->schedule?->tanggal_pulang?->format('d M Y') ?? '-' }}
                    </p>

                    <div class="summary-row">
                        <span>Total Harga</span>
                        <strong>Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</strong>
                    </div>

                    <div class="summary-row">
                        <span>Sudah Dibayar (DP)</span>
                        <strong>Rp {{ number_format($booking->nominal_bayar ?? 0, 0, ',', '.') }}</strong>
                    </div>

                    <div class="summary-total">
                        <span>Sisa Pelunasan</span>
                        <strong>Rp {{ number_format($sisa, 0, ',', '.') }}</strong>
                        @if ($deadline)
                            <small class="muted">Batas: {{ $deadline->format('d M Y') }} (H-2)</small>
                        @endif
                    </div>

                    {{-- QRIS (sama dengan halaman pemesanan) --}}
                    <div style="margin-top: 14px">
                        <button type="button" id="qrisToggle" aria-expanded="false" aria-controls="qrisPanel"
                            style="width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 10px; border: 1px solid var(--line); border-radius: 8px; padding: 11px 12px; background: #fff; cursor: pointer; font: inherit; font-weight: 700; font-size: 13px; color: var(--ink-2); text-align: left;">
                            <span style="display: flex; align-items: center; gap: 8px">
                                <i data-lucide="qr-code" style="width: 16px; height: 16px"></i>
                                Tunjukkan QRIS
                            </span>
                            <span id="qrisChevron" style="display: inline-flex; transition: transform .2s ease">
                                <i data-lucide="chevron-down" style="width: 16px; height: 16px"></i>
                            </span>
                        </button>

                        <div id="qrisPanel" hidden
                            style="margin-top: 10px; border: 1px solid var(--line); border-radius: 10px; padding: 16px; background: var(--brand-soft, #f7f8f9); text-align: center;">
                            <img src="{{ asset('assets/qris-bramjono.jpeg') }}" alt="QRIS Bramjono Transwisata"
                                style="width: 100%; max-width: 240px; height: auto; border: 1px solid var(--line); border-radius: 8px; background: #fff; margin: 0 auto; display: block;">
                            <p class="muted" style="margin: 12px 0 10px; font-size: 13px">
                                Scan QRIS di atas untuk membayar sisa pelunasan, lalu unggah bukti transfer pada form.
                            </p>
                            <a class="btn btn-outline" href="{{ asset('assets/qris-bramjono.jpeg') }}"
                                download="qris-bramjono.jpeg" target="_blank" rel="noopener"
                                style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; padding: 8px 14px;">
                                <i data-lucide="download" style="width: 15px; height: 15px"></i>
                                Download QRIS
                            </a>
                        </div>
                    </div>

                    <div style="margin-top: 14px; padding: 12px; border: 1px dashed var(--line);
                        border-radius: 8px; font-size: 13px" class="muted">
                        Kode Pesanan: <strong style="color: var(--ink)">{{ $booking->kode() }}</strong><br>
                        Setelah admin memverifikasi, status pembayaran berubah menjadi
                        <strong style="color: var(--ink)">Lunas</strong>.
                    </div>
                </aside>
            </div>
        </section>
    </main>

    <script>
        // dropdown QRIS (struktur sama dengan halaman pemesanan)
        (function () {
            var toggle = document.getElementById('qrisToggle');
            var panel = document.getElementById('qrisPanel');
            var chevron = document.getElementById('qrisChevron');
            if (!toggle || !panel) return;
            toggle.addEventListener('click', function () {
                var open = panel.hasAttribute('hidden');
                if (open) { panel.removeAttribute('hidden'); } else { panel.setAttribute('hidden', ''); }
                toggle.setAttribute('aria-expanded', String(open));
                if (chevron) chevron.style.transform = open ? 'rotate(180deg)' : '';
            });
        })();

        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    </script>
@endsection
