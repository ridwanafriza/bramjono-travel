@extends('layouts.app')

@section('title', 'Pesan ' . $package->nama_paket . ' - Bramjono Transwisata')

@section('content')
    <main>
        <section class="page-head">
            <div class="container">
                <span class="eyebrow">Pemesanan</span>
                <h1>{{ $package->nama_paket }}</h1>
                <p>
                    Isi data pemesan dan pastikan detail perjalanan sudah sesuai.
                    {{ $package->kategori === 'custom' ? 'Permintaan custom akan ditindaklanjuti tim kami.' : 'Pilih jadwal keberangkatan yang tersedia.' }}
                </p>
            </div>
        </section>

        <section class="section">
            <div class="container booking-layout">
                {{-- Kolom kiri: Form pemesanan --}}
                <form method="POST" action="{{ route('booking.store') }}" enctype="multipart/form-data" class="form-card">
                    @csrf

                    <input type="hidden" name="package_id" value="{{ $package->id }}">

                    <h2>Data Pemesan</h2>

                    <div class="form-grid">
                        <label>
                            Nama Lengkap <span style="color: #dc2626">*</span>
                            <input name="nama_pemesan" type="text" value="{{ old('nama_pemesan') }}"
                                placeholder="Nama sesuai identitas" required>
                            @error('nama_pemesan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label>
                            No. WhatsApp <span style="color: #dc2626">*</span>
                            <input name="no_hp_pemesan" type="text" value="{{ old('no_hp_pemesan') }}"
                                placeholder="08xxxxxxxxxx" required inputmode="numeric">
                            @error('no_hp_pemesan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label>
                            Email <span style="color: #dc2626">*</span>
                            <input name="email_pemesan" type="email" value="{{ old('email_pemesan') }}"
                                placeholder="nama@email.com" required>
                            @error('email_pemesan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label>
                            Jumlah Peserta <span style="color: #dc2626">*</span>
                            <input name="jumlah_peserta" type="number" value="{{ old('jumlah_peserta', 1) }}"
                                min="{{ $package->minimal_peserta ?: 1 }}" required
                                @if ($package->minimal_peserta)
                                    aria-describedby="hint-minimal-peserta"
                                @endif>
                            @if ($package->minimal_peserta)
                                <small id="hint-minimal-peserta" class="muted">
                                    Minimal {{ $package->minimal_peserta }} peserta untuk paket ini.
                                </small>
                            @endif
                            @error('jumlah_peserta')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </label>

                        {{-- Data peserta: nama + nomor kursi (opsional) --}}
                        <div class="full">
                            <strong>Data Peserta <span class="muted" style="font-weight: 400">(opsional)</span></strong>
                            <small class="muted" style="display: block; margin: 4px 0 10px">
                                Isi nama dan nomor kursi tiap peserta. Kosongkan kalau belum ditentukan.
                            </small>
                            <div id="pesertaRows" data-old="{{ json_encode(old('peserta', [])) }}"></div>
                            @error('peserta.*.nama')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Jadwal keberangkatan (hanya Paket Travel & Open Trip) --}}
                        @if (in_array($package->kategori, \App\Models\Schedule::KATEGORI_JADWAL, true))
                            <label class="full">
                                Jadwal Keberangkatan <span style="color: #dc2626">*</span>
                                <select name="schedule_id" required>
                                    <option value="">Pilih jadwal</option>
                                    @foreach ($schedules as $sched)
                                        <option value="{{ $sched->id }}"
                                            @selected(old('schedule_id', $schedule?->id) == $sched->id)
                                            {{ $sched->sisaKursi() <= 0 ? 'disabled' : '' }}>
                                            {{ $sched->tanggal_berangkat?->format('d M Y') }} –
                                            {{ $sched->tanggal_pulang?->format('d M Y') }}
                                            (Sisa {{ $sched->sisaKursi() }} kursi)
                                            @if ($sched->status === 'penuh') - Penuh @endif
                                            @if ($sched->status === 'dibatalkan') - Dibatalkan @endif
                                        </option>
                                    @endforeach
                                </select>
                                <small class="muted">
                                    Pilih jadwal yang masih memiliki ketersediaan kursi.
                                </small>
                                @error('schedule_id')
                                    <div class="form-error">{{ $message }}</div>
                                @enderror
                            </label>

                            {{-- Metode pembayaran (Full / DP 50%) --}}
                            <label class="full">
                                Metode Pembayaran <span style="color: #dc2626">*</span>
                                <div style="display: flex; gap: 10px; margin-top: 6px">
                                    <label style="flex: 1; display: flex; align-items: center; gap: 6px; border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; cursor: pointer;
                                        {{ old('payment_method', 'full') === 'full' ? 'border-color: var(--brand); background: var(--brand-soft)' : '' }}">
                                        <input type="radio" name="payment_method" value="full"
                                            @checked(old('payment_method', 'full') === 'full')
                                            style="width: auto">
                                        <span>Full (Lunas)</span>
                                    </label>
                                    <label style="flex: 1; display: flex; align-items: center; gap: 6px; border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; cursor: pointer;
                                        {{ old('payment_method') === 'dp' ? 'border-color: var(--brand); background: var(--brand-soft)' : '' }}">
                                        <input type="radio" name="payment_method" value="dp"
                                            @checked(old('payment_method') === 'dp')
                                            style="width: auto">
                                        <span>DP 50%</span>
                                    </label>
                                </div>
                                <small class="muted">
                                    Full = pembayaran lunas. DP 50% = pembayaran sebagian, pelunasan nanti.
                                </small>
                                @error('payment_method')
                                    <div class="form-error">{{ $message }}</div>
                                @enderror
                            </label>

                            {{-- Bukti transfer / Screenshot --}}
                            <label class="full">
                                Bukti Transfer / Screenshot <span style="color: #dc2626">*</span>
                                <input name="bukti_transfer" type="file" accept="image/jpg,image/jpeg,image/png,image/webp"
                                    required>
                                <small class="muted">Format JPG, PNG, atau WebP. Maksimal 4 MB.</small>
                                @error('bukti_transfer')
                                    <div class="form-error">{{ $message }}</div>
                                @enderror
                            </label>

                            {{-- Nominal pembayaran --}}
                            <label>
                                Nominal yang Dibayar (Rp) <span style="color: #dc2626">*</span>
                                <input name="nominal_bayar" type="number" value="{{ old('nominal_bayar') }}"
                                    min="0" step="1000" required>
                                <small class="muted">Harga total paket: Rp {{ number_format($package->harga_per_orang * old('jumlah_peserta', 1), 0, ',', '.') }}</small>
                                @error('nominal_bayar')
                                    <div class="form-error">{{ $message }}</div>
                                @enderror
                            </label>
                        @endif

                        {{-- Catatan tambahan --}}
                        <label class="full">
                            Catatan Tambahan
                            <textarea name="catatan_tambahan" rows="4" maxlength="500"
                                placeholder="Permintaan tambahan jika ada...">{{ old('catatan_tambahan') }}</textarea>
                            @error('catatan_tambahan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <div style="display: flex; gap: 10px; margin-top: 18px">
                        <button class="btn btn-primary" type="submit">
                            Kirim Pemesanan <i data-lucide="arrow-right"></i>
                        </button>
                        <a class="btn btn-outline" href="{{ route('packages.show', $package) }}">
                            Kembali ke Detail
                        </a>
                    </div>
                </form>

                {{-- Kolom kanan: Ringkasan --}}
                <aside class="summary">
                    <span class="badge orange">{{ ucfirst(str_replace('_', ' ', $package->kategori)) }}</span>
                    <h3>{{ $package->nama_paket }}</h3>

                    @if (in_array($package->kategori, \App\Models\Schedule::KATEGORI_JADWAL, true) && $schedule)
                        <p>
                            {{ $schedule->tanggal_berangkat?->format('d M Y') }} –
                            {{ $schedule->tanggal_pulang?->format('d M Y') }}
                        </p>
                    @elseif ($package->kategori === 'custom')
                        <p>Jadwal disesuaikan (Custom Travel)</p>
                    @endif

                    <div class="summary-row">
                        <span>Harga per Orang</span>
                        <strong>Rp {{ number_format($package->harga_per_orang, 0, ',', '.') }}</strong>
                    </div>

                    <div class="summary-row">
                        <span>Peserta</span>
                        <strong id="participantSummary">{{ old('jumlah_peserta', 1) }} orang</strong>
                    </div>

                    @if ($package->kategori === 'custom')
                        <div class="summary-total">
                            <span>Total</span>
                            <strong>Rp <span id="totalPrice">0</span></strong>
                            <small class="muted">Estimasi, akan dikonfirmasi tim kami</small>
                        </div>
                    @else
                        <div class="summary-total">
                            <span>Total</span>
                            <strong>Rp <span id="totalPrice">{{ number_format($package->harga_per_orang * old('jumlah_peserta', 1), 0, ',', '.') }}</span></strong>
                        </div>
                    @endif

                    {{-- Tunjukkan QRIS (dropdown) --}}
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
                                Scan QRIS di atas untuk membayar, lalu unggah bukti transfer pada form pemesanan.
                            </p>
                            <a class="btn btn-outline" href="{{ asset('assets/qris-bramjono.jpeg') }}"
                                download="qris-bramjono.jpeg" target="_blank" rel="noopener"
                                style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; padding: 8px 14px;">
                                <i data-lucide="download" style="width: 15px; height: 15px"></i>
                                Download QRIS
                            </a>
                        </div>
                    </div>

                    @if ($schedule && $schedule->sisaKursi() <= 0)
                        <div style="margin-top: 12px; padding: 10px; background: #fdeedd; border-radius: 8px; color: #b91c1c; font-size: 14px">
                            ⚠ Kursi penuh untuk jadwal ini. Silakan pilih jadwal lain.
                        </div>
                    @endif
                </aside>
            </div>
        </section>
    </main>

    <script>
        // Ringkasan total dihitung ulang saat jumlah peserta berubah.
        // Dibungkus IIFE supaya tidak bentrok dengan updateTotal() milik app.js.
        (function () {
            const participantInput = document.querySelector('input[name="jumlah_peserta"]');
            const unitPrice = {{ $package->harga_per_orang }};
            const totalPriceEl = document.getElementById('totalPrice');
            const participantSummaryEl = document.getElementById('participantSummary');

            function updateBookingTotal() {
                const qty = parseInt(participantInput.value) || 1;
                const total = unitPrice * qty;
                if (totalPriceEl) totalPriceEl.textContent = total.toLocaleString('id-ID');
                if (participantSummaryEl) participantSummaryEl.textContent = qty + ' orang';
            }

            if (participantInput) {
                participantInput.addEventListener('input', updateBookingTotal);
                updateBookingTotal();
            }
        })();
    </script>

    <script>
        // Dropdown "Tunjukkan QRIS"
        const qrisToggle = document.getElementById('qrisToggle');
        const qrisPanel = document.getElementById('qrisPanel');
        const qrisChevron = document.getElementById('qrisChevron');

        if (qrisToggle && qrisPanel) {
            qrisToggle.addEventListener('click', function () {
                const isOpen = !qrisPanel.hasAttribute('hidden');

                if (isOpen) {
                    qrisPanel.setAttribute('hidden', '');
                } else {
                    qrisPanel.removeAttribute('hidden');
                }

                qrisToggle.setAttribute('aria-expanded', String(!isOpen));
                if (qrisChevron) qrisChevron.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
            });
        }
    </script>

    <script>
        // Baris nama + nomor kursi peserta mengikuti input "Jumlah Peserta".
        (function () {
            const jumlahInput = document.querySelector('input[name="jumlah_peserta"]');
            const wrap = document.getElementById('pesertaRows');
            if (!jumlahInput || !wrap) return;

            let old = [];
            try {
                old = JSON.parse(wrap.dataset.old || '[]') || [];
            } catch (e) {
                old = [];
            }

            function buildRow(index, nama, kursi) {
                const row = document.createElement('div');
                row.className = 'peserta-row';
                row.style.cssText = 'display:grid;grid-template-columns:1fr 130px;gap:8px;margin-bottom:8px';

                const inputNama = document.createElement('input');
                inputNama.type = 'text';
                inputNama.name = 'peserta[' + index + '][nama]';
                inputNama.maxLength = 150;
                inputNama.placeholder = 'Nama peserta ' + (index + 1);
                inputNama.setAttribute('aria-label', 'Nama peserta ' + (index + 1));
                inputNama.value = nama || '';

                const inputKursi = document.createElement('input');
                inputKursi.type = 'text';
                inputKursi.name = 'peserta[' + index + '][nomor_kursi]';
                inputKursi.maxLength = 10;
                inputKursi.placeholder = 'No. kursi';
                inputKursi.setAttribute('aria-label', 'Nomor kursi peserta ' + (index + 1));
                inputKursi.value = kursi || '';

                row.append(inputNama, inputKursi);
                return row;
            }

            function render() {
                const qty = Math.max(0, parseInt(jumlahInput.value, 10) || 0);

                // Simpan isian yang sudah diketik supaya tidak hilang saat
                // jumlah peserta diubah.
                const terisi = Array.from(wrap.querySelectorAll('.peserta-row')).map(function (row) {
                    const inputs = row.querySelectorAll('input');
                    return {
                        nama: inputs[0] ? inputs[0].value : '',
                        nomor_kursi: inputs[1] ? inputs[1].value : '',
                    };
                });

                const data = terisi.length ? terisi : old;
                wrap.innerHTML = '';

                for (let i = 0; i < qty; i++) {
                    const baris = data[i] || {};
                    wrap.appendChild(buildRow(i, baris.nama, baris.nomor_kursi));
                }
            }

            jumlahInput.addEventListener('input', render);
            render();
        })();
    </script>

    <script>
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    </script>
@endsection