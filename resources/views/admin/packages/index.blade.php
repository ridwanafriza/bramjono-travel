@extends('layouts.admin')

@section('title', 'Paket Wisata - Bramjono Admin')
@section('heading', 'Paket Wisata')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Paket Wisata</h2>
            <p>Kelola Paket Travel, Open Trip, dan Custom Travel (Custom Trip & Carter).</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap">
            {{-- input lewat modal --}}
            <button type="button" class="btn btn-primary" data-modal-open="modal-create">+ Tambah Data</button>
        </div>
    </div>

    {{-- Toolbar standar (rata kanan): tombol Filter -> modal + kolom pencarian --}}
    <x-filter-toolbar
        :action="route('admin.packages.index')"
        :search="$search"
        search-placeholder="Nama paket, destinasi, atau kendaraan..."
        search-label="Cari paket"
        filter-title="Filter Paket Wisata"
        :active-filter-count="$activeFilterCount"
        :reset-url="route('admin.packages.index')">
        <div class="form-grid">
            <div class="field">
                <label for="kategori">Jenis</label>
                <select id="kategori" name="kategori">
                    <option value="">Semua jenis</option>
                    @foreach ($kategoriOptions as $value => $label)
                        <option value="{{ $value }}" @selected($kategori === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
        </div>
    </x-filter-toolbar>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Paket</th>
                    <th>Jenis</th>
                    <th>Opsi Makan</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($packages as $package)
                    @php
                        // data baris untuk form modal Edit, diisi JS
                        // dari atribut data-form
                        $formData = [
                            'nama_paket' => $package->nama_paket,
                            'kategori' => $package->kategori,
                            'harga_per_orang' => $package->harga_per_orang,
                            'harga_estimasi_max' => $package->harga_estimasi_max,
                            'opsi_makan' => $package->opsi_makan,
                            'minimal_peserta' => $package->minimal_peserta,
                            'tingkat_budget' => $package->tingkat_budget,
                            'vehicle_id' => $package->vehicle_id,
                            'nama_hotel' => $package->nama_hotel,
                            'kategori_hotel' => $package->kategori_hotel,
                            'deskripsi' => $package->deskripsi,
                            'is_active' => (bool) $package->is_active,
                            // penanda paket punya foto atau tidak
                            'has_foto' => $package->foto_destinasi_url ? 1 : 0,
                            'foto_url' => $package->foto_destinasi_url,
                            'hapus_foto' => false,
                        ];
                    @endphp
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px">
                                @if ($package->foto_destinasi_url)
                                    <img src="{{ $package->foto_destinasi_url }}" alt="Foto {{ $package->nama_paket }}"
                                        loading="lazy" decoding="async"
                                        style="width: 52px; height: 52px; object-fit: cover; border-radius: 8px; flex-shrink: 0">
                                @endif
                                <strong>{{ $package->nama_paket }}</strong>
                            </div>
                        </td>
                        <td>{{ $package->kategori_label }}</td>
                        <td>{{ $package->opsi_makan_label }}</td>
                        <td>{{ $package->harga_label }}</td>
                        <td><span class="status {{ $package->is_active ? 'success' : 'pending' }}">{{ $package->is_active_label }}</span></td>
                        <td>
                            {{-- Lihat membuka modal detail milik baris ini (render server-side) --}}
                            <button type="button" class="btn btn-outline"
                                data-modal-open="package-detail-{{ $package->id }}">Lihat</button>
                            <button type="button" class="btn btn-soft" data-modal-open="modal-edit"
                                data-action="{{ route('admin.packages.update', $package) }}"
                                data-form="{{ json_encode($formData) }}">Edit</button>
                            {{-- hapus: form POST biasa, konfirmasi lewat modal global --}}
                            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger"
                                    data-modal-open="modal-confirm"
                                    data-confirm="Yakin hapus paket {{ $package->nama_paket }}?">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 34px 16px" class="muted">
                            @if ($search !== '')
                                Paket "{{ $search }}" tidak ditemukan.
                            @elseif ($activeFilterCount > 0)
                                Tidak ada paket yang cocok dengan filter.
                            @else
                                Belum ada paket travel.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$packages" />

    {{--
        Satu modal detail per paket, dirender langsung dari data halaman
        (pola sama dengan modal Detail Pemesanan) — tidak ada JS pengisi data.
        Modal mandiri: semua informasi tampil di sini, tanpa link ke halaman lain.
    --}}
    @foreach ($packages as $package)
        <x-modal id="package-detail-{{ $package->id }}" title="Detail Paket {{ $package->nama_paket }}" :wide="true">
            <div style="display: flex; gap: 14px; align-items: flex-start; margin-bottom: 16px">
                @if ($package->foto_destinasi_url)
                    <img src="{{ $package->foto_destinasi_url }}" alt="Foto {{ $package->nama_paket }}"
                        loading="lazy" decoding="async"
                        style="width: 92px; height: 92px; object-fit: cover; border-radius: 8px; flex-shrink: 0">
                @endif
                <div>
                    <strong style="font-size: 17px">{{ $package->nama_paket }}</strong>
                    <div style="margin-top: 6px">
                        <span class="status {{ $package->is_active ? 'success' : 'pending' }}">{{ $package->is_active_label }}</span>
                        <span class="badge orange">{{ $package->kategori_label }}</span>
                    </div>
                </div>
            </div>

            <div class="form-grid">
                <div>
                    <strong>Harga / Orang</strong>
                    <div style="margin-top: 6px">{{ $package->harga_label }}</div>
                </div>
                <div>
                    <strong>Opsi Makan</strong>
                    <div style="margin-top: 6px">{{ $package->opsi_makan_label }}</div>
                </div>
                <div>
                    <strong>Minimal Peserta</strong>
                    <div style="margin-top: 6px">{{ $package->minimal_peserta ?? '-' }}</div>
                </div>
                <div>
                    <strong>Tingkat Budget</strong>
                    <div style="margin-top: 6px">{{ $package->tingkat_budget ?? '-' }}</div>
                </div>
                <div>
                    <strong>Kendaraan</strong>
                    <div style="margin-top: 6px">
                        @if ($package->vehicle)
                            {{ $package->vehicle->nama }} ({{ $package->vehicle->tipe }})
                            {{ $package->vehicle->kapasitas ? '• Kap. ' . $package->vehicle->kapasitas : '' }}
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div>
                    <strong>Hotel</strong>
                    <div style="margin-top: 6px">
                        {{ $package->nama_hotel ?: '-' }}
                        {{ $package->kategori_hotel ? '• ' . $package->kategori_hotel . ' Bintang' : '' }}
                    </div>
                </div>
                <div class="full">
                    <strong>Deskripsi</strong>
                    <div style="white-space: pre-wrap; margin-top: 6px">{{ $package->deskripsi ?: '-' }}</div>
                </div>
            </div>

            {{-- Daftar jadwal keberangkatan (maksimal 5, sisanya diringkas) --}}
            <div style="margin-top: 18px">
                <strong>Jadwal ({{ $package->schedules_count }})</strong>
                @if ($package->schedules->isEmpty())
                    <p class="muted" style="margin: 8px 0 0">Belum ada jadwal untuk paket ini.</p>
                @else
                    <div class="table-wrap" style="margin-top: 8px">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Berangkat</th>
                                    <th>Pulang</th>
                                    <th>Kuota</th>
                                    <th>Terisi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($package->schedules->take(5) as $schedule)
                                    <tr>
                                        <td>{{ $schedule->tanggal_berangkat?->format('d M Y') ?? '-' }}</td>
                                        <td>{{ $schedule->tanggal_pulang?->format('d M Y') ?? '-' }}</td>
                                        <td>{{ $schedule->kuota_kursi }}</td>
                                        <td>{{ $schedule->kursi_terisi ?? 0 }}</td>
                                        <td><span class="status {{ $schedule->statusBadgeClass() }}">{{ $schedule->status_label }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($package->schedules->count() > 5)
                        <small class="muted">+{{ $package->schedules->count() - 5 }} jadwal lainnya</small>
                    @endif
                @endif
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-primary" data-modal-close>Tutup</button>
            </div>
        </x-modal>
    @endforeach

    {{-- ===== Modal Tambah ===== --}}
    <x-modal id="modal-create" title="Tambah Paket" :wide="true"
        :auto-open="request('modal') === 'create'">
        <form method="POST" data-loading-form action="{{ route('admin.packages.store') }}" enctype="multipart/form-data">
            @csrf
            {{-- penanda asal submit: kalau gagal validasi, redirect balik ke
                 ?modal=create supaya modal ini tampil lagi --}}
            <input type="hidden" name="modal" value="create">

            <p class="muted" style="margin-top: 0">Isi data paket travel, open trip, atau custom travel.</p>

            <div class="form-grid">
                @include('admin.packages._fields', [
                    'editing' => null,
                    'useOld' => request('modal') === 'create',
                ])
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </x-modal>

    {{-- ===== Modal Edit ===== --}}
    <x-modal id="modal-edit" title="Edit Paket" :wide="true"
        :auto-open="request('modal') === 'edit' && $editing !== null">
        {{-- action diisi JS saat tombol Edit diklik; setelah gagal validasi
             action diisi server dari $editing --}}
        <form method="POST" data-loading-form action="{{ $editing ? route('admin.packages.update', $editing) : '' }}"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="modal" value="edit">

            <p class="muted" style="margin-top: 0">
                Perbarui data {{ $editing?->nama_paket ?? 'paket' }}. Foto hanya diganti kalau file baru dipilih.
            </p>

            <div class="form-grid">
                @include('admin.packages._fields', [
                    'editing' => $editing,
                    'useOld' => request('modal') === 'edit',
                ])
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>
@endsection
