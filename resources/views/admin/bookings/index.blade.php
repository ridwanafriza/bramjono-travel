@extends('layouts.admin')

@section('title', 'Pemesanan - Panel Admin Bramjono')
@section('heading', 'Pemesanan')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Daftar Pemesanan</h2>
            <p>Kelola dan verifikasi semua pemesanan dari customer.</p>
        </div>
    </div>

    {{-- Peringatan DP: booking mendekati batas H-2, hangus otomatis di H-1 --}}
    @if ($dpWarnings->isNotEmpty())
        <div style="margin-bottom: 18px; padding: 14px 16px; background: #fef2f2; border-radius: 10px;
            border: 1px solid #fecaca; border-left: 4px solid #dc2626">
            <strong style="color: #b91c1c">⚠ Peringatan Pelunasan DP</strong>
            <span style="font-size: 13px; color: #7f1d1d">
                — booking DP berikut mendekati batas (H-2). Yang belum lunas otomatis
                <strong>hangus di H-1</strong> (kursi dilepas, DP hangus).
            </span>

            <div class="table-wrap" style="margin-top: 10px; background: #fff">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Customer</th>
                            <th>Paket / Jadwal</th>
                            <th>Sisa Pelunasan</th>
                            <th>Status</th>
                            <th>Hitung Mundur</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dpWarnings as $warning)
                            @php
                                $hariLabel = match (true) {
                                    $warning->hari_menuju <= 0 => 'LEWAT — siap hangus',
                                    $warning->hari_menuju === 1 => 'H-1 — hangus hari ini',
                                    $warning->hari_menuju === 2 => 'H-2 — batas hari ini',
                                    default => 'H-' . $warning->hari_menuju,
                                };
                                $hariClass = $warning->hari_menuju <= 1 ? 'danger'
                                    : ($warning->hari_menuju === 2 ? 'pending' : 'success');
                            @endphp
                            <tr>
                                <td><strong>{{ $warning->kode() }}</strong></td>
                                <td>{{ $warning->nama_pemesan ?: ($warning->user->name ?? '-') }}</td>
                                <td>
                                    {{ $warning->schedule?->package?->nama_paket ?? '-' }}
                                    <br><small class="muted">
                                        {{ $warning->schedule?->tanggal_berangkat?->format('d M Y') ?? '-' }}
                                    </small>
                                </td>
                                <td><strong>Rp {{ number_format($warning->sisaPelunasan(), 0, ',', '.') }}</strong></td>
                                <td>
                                    @if ($warning->status_booking === 'menunggu_verifikasi')
                                        <span class="status pending">Belum diverifikasi</span>
                                    @else
                                        <span class="status success">Disetujui (DP)</span>
                                    @endif
                                </td>
                                <td><span class="status {{ $hariClass }}">{{ $hariLabel }}</span></td>
                                <td>
                                    <a class="btn btn-soft" style="font-size: 13px"
                                        href="{{ route('admin.bookings.detail', $warning) }}">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Toolbar standar (rata kanan): tombol Filter -> modal + kolom pencarian --}}
    <x-filter-toolbar
        :action="route('admin.bookings.index')"
        :search="$search"
        search-placeholder="Nama pemesan, email, atau no. HP..."
        search-label="Cari pemesanan"
        filter-title="Filter Pemesanan"
        :active-filter-count="$activeFilterCount"
        :reset-url="route('admin.bookings.index')">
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

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Customer</th>
                    <th>Paket</th>
                    <th>Jadwal</th>
                    <th>Peserta</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    @php
                        $kode = 'BRM-' . str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT);
                        $tanggal = $booking->schedule?->tanggal_berangkat?->format('d M Y') ?? '-';
                        $paket = $booking->schedule?->package?->nama_paket ?? '-';
                        $customer = $booking->nama_pemesan ?: ($booking->user->name ?? '-');
                    @endphp

                    <tr>
                        <td>
                            <strong>{{ $kode }}</strong>
                            <br><small class="muted">{{ $booking->created_at?->format('d M Y') ?? '-' }}</small>
                        </td>
                        <td>{{ $customer }}</td>
                        <td>{{ $paket }}</td>
                        <td>{{ $tanggal }}</td>
                        <td>{{ $booking->jumlah_peserta }} orang</td>
                        <td>Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</td>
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
                            @if ($booking->status_booking === 'disetujui')
                                <span class="status success">Disetujui</span>
                            @elseif ($booking->status_booking === 'ditolak')
                                <span class="status danger">Ditolak</span>
                            @elseif ($booking->status_booking === 'dibatalkan')
                                <span class="status pending">Dibatalkan</span>
                            @elseif ($booking->status_booking === 'selesai')
                                <span class="status success">Selesai</span>
                            @else
                                <span class="status pending">Menunggu Verifikasi</span>
                            @endif
                        </td>
                        <td>
                            {{-- Detail membuka modal milik baris ini (data dirender server-side) --}}
                            <button type="button" class="btn btn-soft"
                                data-modal-open="booking-detail-{{ $booking->id }}"
                                style="padding: 6px 10px; font-size: 12px">
                                Detail
                            </button>

                            {{-- Tolak juga membuka modal yang sama supaya admin melihat data dulu --}}
                            @if ($booking->status_booking === 'menunggu_verifikasi')
                                <button type="button" class="btn btn-danger"
                                    data-modal-open="booking-detail-{{ $booking->id }}"
                                    style="padding: 6px 10px; font-size: 12px; margin-left: 4px">
                                    Tolak
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 34px 16px" class="muted">
                            @if ($search !== '')
                                Pemesanan "{{ $search }}" tidak ditemukan.
                            @elseif ($activeFilterCount > 0)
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

    <x-pagination :paginator="$bookings" />

    {{--
        Satu modal per pemesanan, dirender langsung dari data database.
        Tidak ada JS pengisi data: public/js/modal.js hanya membuka/menutup.
        Ini menghindari error "modalDetail is null" dan memastikan data
        yang diinput customer selalu tampil.
    --}}
    @foreach ($bookings as $booking)
        @php
            $kode = 'BRM-' . str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT);
            $paket = $booking->schedule?->package?->nama_paket ?? '-';

            $berangkat = $booking->schedule?->tanggal_berangkat;
            $pulang = $booking->schedule?->tanggal_pulang;
            $jadwal = $berangkat
                ? $berangkat->format('d M Y') . ($pulang ? ' – ' . $pulang->format('d M Y') : '')
                : '-';

            $bayarLabel = match ($booking->status_pembayaran) {
                'lunas' => 'Lunas',
                'dp' => 'DP 50%',
                default => 'Belum Bayar',
            };
            $bayarClass = match ($booking->status_pembayaran) {
                'lunas' => 'success',
                'dp' => 'pending',
                default => 'danger',
            };

            $statusLabel = match ($booking->status_booking) {
                'disetujui' => 'Disetujui',
                'ditolak' => 'Ditolak',
                'dibatalkan' => 'Dibatalkan',
                'selesai' => 'Selesai',
                default => 'Menunggu Verifikasi',
            };
            $statusClass = match ($booking->status_booking) {
                'disetujui', 'selesai' => 'success',
                'ditolak' => 'danger',
                default => 'pending',
            };
        @endphp

        <x-modal id="booking-detail-{{ $booking->id }}" title="Detail Pemesanan {{ $kode }}" :wide="true">
            {{-- Ringkasan status --}}
            <div
                style="margin-bottom: 18px; padding: 12px 16px; background: #f8fafc; border-radius: 8px; border-left: 4px solid #cbd5e1">
                <strong>Status Booking:</strong>
                <span class="status {{ $statusClass }}">{{ $statusLabel }}</span>
                &nbsp;|&nbsp;
                <strong>Pembayaran:</strong>
                <span class="status {{ $bayarClass }}">{{ $bayarLabel }}</span>
            </div>

            <div class="form-grid">
                <div>
                    <strong>Kode Pesanan</strong>
                    <div style="margin-top: 6px">{{ $kode }}</div>
                </div>
                <div>
                    <strong>Tanggal Pemesanan</strong>
                    <div style="margin-top: 6px">
                        {{ $booking->created_at?->format('d M Y H:i') ?? '-' }}
                    </div>
                </div>
                <div class="full">
                    <strong>Nama Pemesan</strong>
                    <div style="margin-top: 6px">{{ $booking->nama_pemesan ?: '-' }}</div>
                </div>
                <div>
                    <strong>No. WhatsApp</strong>
                    <div style="margin-top: 6px">
                        @if ($booking->no_hp_pemesan)
                            <a href="https://wa.me/{{ preg_replace('/^0/', '62', $booking->no_hp_pemesan) }}"
                                target="_blank" rel="noopener">{{ $booking->no_hp_pemesan }}</a>
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div>
                    <strong>Email</strong>
                    <div style="margin-top: 6px">{{ $booking->email_pemesan ?: '-' }}</div>
                </div>
                <div>
                    <strong>Paket</strong>
                    <div style="margin-top: 6px">{{ $paket }}</div>
                </div>
                <div>
                    <strong>Jadwal</strong>
                    <div style="margin-top: 6px">{{ $jadwal }}</div>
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
                        @if ($booking->status_pembayaran === 'lunas')
                            Full (100%)
                        @elseif ($booking->status_pembayaran === 'dp')
                            DP 50%
                        @else
                            -
                        @endif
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
                <div class="full">
                    <strong>Bukti Transfer</strong>
                    <div style="margin-top: 6px">
                        @if ($booking->bukti_transfer)
                            <a href="{{ route('booking.proof', $booking) }}" target="_blank"
                                rel="noopener">
                                <img src="{{ route('booking.proof', $booking) }}" alt="Bukti transfer"
                                    style="max-width: 320px; max-height: 320px; border-radius: 8px; border: 1px solid var(--line)">
                            </a>
                            <br>
                            <a href="{{ route('booking.proof', $booking) }}" target="_blank"
                                rel="noopener" class="btn btn-soft" style="font-size: 13px; margin-top: 6px">
                                Buka bukti asli
                            </a>
                        @else
                            <div style="color: #b83f3f; font-size: 14px">Belum diunggah</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Aksi verifikasi / tolak: hanya untuk yang masih menunggu verifikasi --}}
            @if ($booking->status_booking === 'ditolak' && $booking->alasan_penolakan)
                <p style="white-space: pre-wrap"><strong>Alasan penolakan:</strong> {{ $booking->alasan_penolakan }}</p>
            @elseif ($booking->status_booking === 'dibatalkan' && $booking->alasan_penolakan)
                <p style="white-space: pre-wrap"><strong>Alasan pembatalan:</strong> {{ $booking->alasan_penolakan }}</p>
            @endif

            @if ($booking->status_booking === 'menunggu_verifikasi')
                {{-- Alasan penolakan dibuat lebar penuh di atas tombol agar rapi --}}
                <form id="reject-form-{{ $booking->id }}" data-loading-form method="POST"
                    action="{{ route('admin.bookings.reject', $booking) }}">
                    @csrf
                    @method('PUT')

                    <div class="form-grid" style="margin-top: 24px; margin-bottom: 0">
                        <label class="full" for="alasan-{{ $booking->id }}">
                            Alasan Penolakan
                            <textarea id="alasan-{{ $booking->id }}" name="alasan" rows="3" maxlength="500"
                                placeholder="Tulis alasan penolakan..." required></textarea>
                        </label>
                    </div>
                </form>

                {{-- Form pembatalan (revisi: hanya admin yang bisa batal) --}}
                <form id="cancel-form-{{ $booking->id }}" data-loading-form method="POST"
                    action="{{ route('admin.bookings.batal', $booking) }}">
                    @csrf
                    @method('PUT')

                    <div class="form-grid" style="margin-top: 16px; margin-bottom: 0">
                        <label class="full" for="alasan-batal-{{ $booking->id }}">
                            Alasan Pembatalan
                            <textarea id="alasan-batal-{{ $booking->id }}" name="alasan" rows="3" maxlength="500"
                                placeholder="Tulis alasan pembatalan..." required></textarea>
                        </label>
                    </div>
                </form>

                {{-- Peringatan kalau verifikasi tidak bisa dilakukan --}}
                @if ($booking->status_pembayaran === 'belum_dp')
                    <div
                        style="margin-top: 14px; padding: 10px 12px; background: #fff0f0; border-radius: 8px; color: #b83f3f; font-size: 14px">
                        ⚠ Tidak dapat diverifikasi — customer belum melakukan pembayaran.
                    </div>
                @elseif (! $booking->bukti_transfer)
                    <div
                        style="margin-top: 14px; padding: 10px 12px; background: #fff0f0; border-radius: 8px; color: #b83f3f; font-size: 14px">
                        ⚠ Tidak dapat diverifikasi — customer belum mengunggah bukti transfer.
                    </div>
                @endif

                {{-- Tombol Verifikasi & Tolak sejajar dalam satu baris --}}
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 16px">
                    @if ($booking->status_pembayaran !== 'belum_dp' && $booking->bukti_transfer)
                        <form method="POST" data-loading-form action="{{ route('admin.bookings.verify', $booking) }}">
                            @csrf
                            @method('PUT')
                            <button class="btn btn-primary" type="submit"
                                data-modal-open="modal-confirm"
                                data-confirm="Yakin memverifikasi pemesanan {{ $kode }}?"
                                data-confirm-label="Ya, Verifikasi">Verifikasi</button>
                        </form>
                    @endif

                    {{-- tombol Tolak men-submit form alasan di atas lewat atribut form --}}
                    <button class="btn btn-danger" type="submit" form="reject-form-{{ $booking->id }}"
                        data-modal-open="modal-confirm"
                        data-confirm="Yakin menolak pemesanan {{ $kode }}?"
                        data-confirm-label="Ya, Tolak">
                        Tolak
                    </button>

                    {{-- tombol Batalkan men-submit form alasan pembatalan di atas --}}
                    <button class="btn btn-danger" type="submit" form="cancel-form-{{ $booking->id }}"
                        data-modal-open="modal-confirm"
                        data-confirm="Yakin membatalkan pesanan {{ $kode }}? Kursi yang ditahan akan dikembalikan ke kuota."
                        data-confirm-label="Ya, Batalkan">
                        Batalkan
                    </button>
                </div>
            @elseif ($booking->status_booking === 'disetujui')
                {{-- Tandai Selesai manual oleh admin --}}
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 24px">
                    <form method="POST" data-loading-form action="{{ route('admin.bookings.selesai', $booking) }}">
                        @csrf
                        @method('PUT')
                        <button class="btn btn-primary" type="submit"
                            data-modal-open="modal-confirm"
                            data-confirm="Yakin menandai pesanan {{ $kode }} sebagai SELESAI? Tindakan ini tidak bisa dibatalkan."
                            data-confirm-label="Ya, Tandai Selesai">Tandai Selesai</button>
                    </form>
                    <span class="muted" style="font-size: 13px">
                        Otomatis selesai setelah tanggal pulang.
                    </span>
                </div>

                {{-- Batalkan oleh admin (revisi: customer tidak bisa batal sendiri) --}}
                <form id="cancel-form-{{ $booking->id }}" data-loading-form method="POST"
                    action="{{ route('admin.bookings.batal', $booking) }}">
                    @csrf
                    @method('PUT')

                    <div class="form-grid" style="margin-top: 16px; margin-bottom: 0">
                        <label class="full" for="alasan-batal-{{ $booking->id }}">
                            Alasan Pembatalan
                            <textarea id="alasan-batal-{{ $booking->id }}" name="alasan" rows="3" maxlength="500"
                                placeholder="Tulis alasan pembatalan..." required></textarea>
                        </label>
                    </div>
                </form>

                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 12px">
                    <button class="btn btn-danger" type="submit" form="cancel-form-{{ $booking->id }}"
                        data-modal-open="modal-confirm"
                        data-confirm="Yakin membatalkan pesanan {{ $kode }}? Kursi yang ditahan akan dikembalikan ke kuota."
                        data-confirm-label="Ya, Batalkan">
                        Batalkan
                    </button>
                    <span class="muted" style="font-size: 13px">
                        Kursi akan kembali ke kuota jadwal; customer dapat notifikasi.
                    </span>
                </div>
            @else
                <p class="muted" style="margin-top: 24px">
                    Pemesanan ini sudah diproses ({{ strtolower($statusLabel) }}), tidak ada aksi verifikasi.
                </p>
            @endif

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
            </div>
        </x-modal>
    @endforeach
@endsection
