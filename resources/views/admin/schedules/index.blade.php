@extends('layouts.admin')

@section('title', 'Jadwal Trip - Panel Admin Bramjono')
@section('heading', 'Jadwal Trip')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Jadwal Perjalanan</h2>
            <p>Atur tanggal berangkat, kuota kursi, dan status jadwal Open Trip / Paket Travel.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap">
            {{-- input lewat modal --}}
            <button type="button" class="btn btn-primary" data-modal-open="modal-create">+ Tambah Data</button>
        </div>
    </div>

    {{-- Toolbar standar (rata kanan): tombol Filter -> modal + kolom pencarian --}}
    <x-filter-toolbar
        :action="route('admin.schedules.index')"
        :search="$search"
        search-placeholder="Nama paket..."
        search-label="Cari jadwal"
        filter-title="Filter Jadwal Trip"
        :active-filter-count="$activeFilterCount"
        :reset-url="route('admin.schedules.index')">
        <div class="form-grid">
            <div class="field">
                <label for="kategori">Jenis Paket</label>
                <select id="kategori" name="kategori">
                    <option value="">Semua jenis</option>
                    @foreach ($kategoriOptions as $value => $label)
                        <option value="{{ $value }}" @selected($kategori === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status Jadwal</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="berangkat_from">Berangkat dari</label>
                <input id="berangkat_from" name="berangkat_from" type="date" value="{{ $berangkatFrom }}">
            </div>
            <div class="field">
                <label for="berangkat_to">Berangkat sampai</label>
                <input id="berangkat_to" name="berangkat_to" type="date" value="{{ $berangkatTo }}">
            </div>
        </div>
    </x-filter-toolbar>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Paket</th>
                    <th>Berangkat</th>
                    <th>Pulang</th>
                    <th>Kuota</th>
                    <th>Terisi</th>
                    <th>Sisa</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schedules as $schedule)
                    @php
                        // data baris untuk form modal Edit, diisi JS
                        // dari atribut data-form
                        $formData = [
                            'package_id' => $schedule->package_id,
                            'tanggal_berangkat' => $schedule->tanggal_berangkat?->format('Y-m-d'),
                            'tanggal_pulang' => $schedule->tanggal_pulang?->format('Y-m-d'),
                            'kuota_kursi' => $schedule->kuota_kursi,
                            'status' => $schedule->status,
                        ];
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $schedule->package->nama_paket ?? '-' }}</strong>
                            <br><small class="muted">{{ $schedule->package->kategori_label ?? '' }}</small>
                        </td>
                        <td>{{ $schedule->tanggal_berangkat?->format('d M Y') }}</td>
                        <td>{{ $schedule->tanggal_pulang?->format('d M Y') }}</td>
                        <td>{{ $schedule->kuota_kursi }}</td>
                        <td>{{ $schedule->kursi_terisi }}</td>
                        <td>{{ $schedule->sisaKursi() }}</td>
                        <td><span class="status {{ $schedule->statusBadgeClass() }}">{{ $schedule->status_label }}</span></td>
                        <td>
                            {{-- Lihat membuka modal detail milik baris ini (render server-side) --}}
                            <button type="button" class="btn btn-outline"
                                data-modal-open="schedule-detail-{{ $schedule->id }}">Lihat</button>
                            <button type="button" class="btn btn-soft" data-modal-open="modal-edit"
                                data-action="{{ route('admin.schedules.update', $schedule) }}"
                                data-form="{{ json_encode($formData) }}">Edit</button>
                            <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger"
                                    data-modal-open="modal-confirm"
                                    data-confirm="Yakin hapus jadwal {{ $schedule->package->nama_paket ?? '' }} tanggal {{ $schedule->tanggal_berangkat?->format('d M Y') }}?">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 34px 16px" class="muted">
                            @if ($search !== '')
                                Jadwal "{{ $search }}" tidak ditemukan.
                            @elseif ($activeFilterCount > 0)
                                Tidak ada jadwal yang cocok dengan filter.
                            @else
                                Belum ada jadwal trip.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$schedules" />

    {{--
        Satu modal detail per jadwal, dirender langsung dari data halaman
        (pola sama dengan modal Detail Pemesanan) — tidak ada JS pengisi data.
    --}}
    @foreach ($schedules as $schedule)
        <x-modal id="schedule-detail-{{ $schedule->id }}" title="Detail Jadwal Trip">
            <div class="form-grid">
                <div class="full">
                    <strong>Paket</strong>
                    <div style="margin-top: 6px">
                        @if ($schedule->package)
                            <a href="{{ route('admin.packages.show', $schedule->package) }}">{{ $schedule->package->nama_paket }}</a>
                            <br><small class="muted">{{ $schedule->package->kategori_label }}</small>
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div>
                    <strong>Status</strong>
                    <div style="margin-top: 6px">
                        <span class="status {{ $schedule->statusBadgeClass() }}">{{ $schedule->status_label }}</span>
                    </div>
                </div>
                <div>
                    <strong>Berangkat</strong>
                    <div style="margin-top: 6px">{{ $schedule->tanggal_berangkat?->format('d M Y') ?? '-' }}</div>
                </div>
                <div>
                    <strong>Pulang</strong>
                    <div style="margin-top: 6px">{{ $schedule->tanggal_pulang?->format('d M Y') ?? '-' }}</div>
                </div>
                <div>
                    <strong>Kuota Kursi</strong>
                    <div style="margin-top: 6px">{{ $schedule->kuota_kursi }}</div>
                </div>
                <div>
                    <strong>Kursi Terisi</strong>
                    <div style="margin-top: 6px">{{ $schedule->kursi_terisi }}</div>
                </div>
                <div>
                    <strong>Sisa Kursi</strong>
                    <div style="margin-top: 6px">{{ $schedule->sisaKursi() }}</div>
                </div>
                <div>
                    <strong>Jumlah Pemesanan</strong>
                    <div style="margin-top: 6px">{{ $schedule->bookings_count }}</div>
                </div>
            </div>

            <div class="modal-actions">
                <a class="btn btn-outline" href="{{ route('admin.schedules.show', $schedule) }}">Halaman Lengkap</a>
                <button type="button" class="btn btn-primary" data-modal-close>Tutup</button>
            </div>
        </x-modal>
    @endforeach

    {{-- ===== Permintaan Custom Trip / Carter ===== --}}
    <div class="section-head" style="margin-top: 34px">
        <div>
            <h2 style="font-size: 22px">Permintaan Custom Trip</h2>
            <p>Pengajuan Custom Trip &amp; Carter dari customer — ditampilkan semua di sini.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Pengirim</th>
                    <th>Paket Acuan</th>
                    <th>Jenis</th>
                    <th>Rute / Destinasi</th>
                    <th>Berangkat</th>
                    <th>Peserta</th>
                    <th>Detail</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customRequests as $customRequest)
                    @php
                        // data baris untuk modal Ubah Status, diisi JS dari data-form
                        $customFormData = [
                            'status' => $customRequest->status,
                            'alasan' => $customRequest->alasan_penolakan ?? '',
                        ];
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $customRequest->nama }}</strong>
                            <br><small class="muted">{{ $customRequest->no_hp }}</small>
                            <br><small class="muted">{{ $customRequest->user->name ?? '-' }}</small>
                        </td>
                        <td>{{ $customRequest->package->nama_paket ?? '-' }}</td>
                        <td>{{ $customRequest->jenis_permintaan_label }}</td>
                        <td>{{ $customRequest->destinasi_rute }}</td>
                        <td>{{ $customRequest->tanggal_berangkat?->format('d M Y') }}</td>
                        <td>{{ $customRequest->jumlah_peserta }} orang</td>
                        <td style="max-width: 300px">
                            <small class="muted">
                                Durasi: {{ $customRequest->durasi ?: '-' }}<br>
                                Makan: {{ $customRequest->opsi_makan_label }}<br>
                                {{ $customRequest->detail_kebutuhan ?: 'Tidak ada catatan tambahan.' }}
                                @if ($customRequest->status === 'ditolak' && $customRequest->alasan_penolakan)
                                    <br><span style="color: #b83f3f">Alasan: {{ $customRequest->alasan_penolakan }}</span>
                                @endif
                            </small>
                        </td>
                        <td>
                            <span class="status {{ $customRequest->statusBadgeClass() }}">{{ $customRequest->status_label }}</span>
                            @if ($customRequest->handler)
                                <br><small class="muted">oleh {{ $customRequest->handler->name }}</small>
                            @endif
                        </td>
                        <td>
                            <button type="button" class="btn btn-soft" data-modal-open="modal-custom"
                                data-action="{{ route('admin.custom-requests.status', $customRequest) }}"
                                data-form="{{ json_encode($customFormData) }}">Ubah Status</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 34px 16px" class="muted">
                            Belum ada permintaan custom trip masuk.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$customRequests" />

    {{-- ===== Modal Tambah ===== --}}
    <x-modal id="modal-create" title="Tambah Jadwal Trip" :wide="true"
        :auto-open="request('modal') === 'create'">
        <form method="POST" action="{{ route('admin.schedules.store') }}">
            @csrf
            {{-- penanda asal submit: kalau gagal validasi, redirect balik ke
                 ?modal=create supaya modal ini tampil lagi --}}
            <input type="hidden" name="modal" value="create">

            <div class="form-grid">
                @include('admin.schedules._fields', [
                    'editing' => null,
                    'useOld' => request('modal') === 'create',
                    'packages' => $packages,
                    'selectedPackageId' => $selectedPackageId,
                ])
                <div class="full muted">
                    Kursi terisi tidak perlu diisi — dihitung otomatis dari jumlah
                    peserta pada pemesanan yang masuk.
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </x-modal>

    {{-- ===== Modal Edit ===== --}}
    <x-modal id="modal-edit" title="Edit Jadwal Trip" :wide="true"
        :auto-open="request('modal') === 'edit' && $editing !== null">
        {{-- action diisi JS saat tombol Edit diklik; setelah gagal validasi
             action diisi server dari $editing --}}
        <form method="POST" action="{{ $editing ? route('admin.schedules.update', $editing) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="modal" value="edit">

            <div class="form-grid">
                @include('admin.schedules._fields', [
                    'editing' => $editing,
                    'useOld' => request('modal') === 'edit',
                    'packages' => $editPackages,
                    'selectedPackageId' => null,
                ])
                <div class="full muted">
                    Kursi terisi dihitung otomatis dari pemesanan yang masuk —
                    kuota tidak boleh kurang dari jumlah kursi yang sudah terisi.
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>

    {{-- ===== Modal Ubah Status Permintaan Custom Trip ===== --}}
    <x-modal id="modal-custom" title="Ubah Status Permintaan" :auto-open="request('modal') === 'custom' && $editingCustom !== null">
        {{-- action diisi JS saat tombol "Ubah Status" diklik; setelah gagal validasi
             action diisi server dari $editingCustom --}}
        <form method="POST" action="{{ $editingCustom ? route('admin.custom-requests.status', $editingCustom) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="modal" value="custom">

            <div style="margin-bottom: 14px">
                <strong>{{ $editingCustom?->nama ?? '-' }}</strong>
                <span class="muted"> · {{ $editingCustom?->jenis_permintaan_label ?? '' }}
                    · {{ $editingCustom?->destinasi_rute ?? '' }}</span>
            </div>

            <label class="full">
                Status Permintaan <span style="color: #dc2626">*</span>
                <select name="status" id="customStatus" required>
                    @foreach ($customStatusOptions as $value => $label)
                        <option value="{{ $value }}"
                            @selected(old('status', $editingCustom?->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </label>

            {{-- Alasan penolakan: hanya tampil & wajib diisi saat status Ditolak,
                 biar customer bisa melihatnya di riwayat pesanannya --}}
            <label class="full" id="customAlasanWrap"
                @unless (old('status', $editingCustom?->status) === 'ditolak') hidden @endif>
                Alasan Penolakan <span style="color: #dc2626">*</span>
                <textarea name="alasan" id="customAlasan" rows="3" maxlength="500"
                    placeholder="Tulis alasan penolakan..."
                    @if (old('status', $editingCustom?->status) === 'ditolak') required @endif>{{ old('alasan', $editingCustom?->alasan_penolakan) }}</textarea>
                @error('alasan')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </label>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>

    <script>
        (function () {
            var statusSelect = document.getElementById('customStatus');
            var wrap = document.getElementById('customAlasanWrap');
            var field = document.getElementById('customAlasan');
            if (!statusSelect || !wrap || !field) return;

            // alasan wajib hanya saat status = ditolak; selain itu disembunyikan
            // dan nilainya dikosongkan supaya tidak ikut tersimpan.
            function syncAlasan() {
                var wajib = statusSelect.value === 'ditolak';
                wrap.hidden = !wajib;
                field.required = wajib;
                if (!wajib) field.value = '';
            }

            statusSelect.addEventListener('change', syncAlasan);

            // modal.js mengisi select dari data-form saat tombol diklik —
            // tunggu satu tick supaya sinkronisasi jalan SETELAH pengisian.
            document.addEventListener('click', function (event) {
                var target = event.target;
                if (target && target.closest && target.closest('[data-modal-open="modal-custom"]')) {
                    setTimeout(syncAlasan, 0);
                }
            });

            // kasus modal terbuka otomatis (?modal=custom setelah validasi gagal)
            document.addEventListener('DOMContentLoaded', syncAlasan);
        })();
    </script>
@endsection
