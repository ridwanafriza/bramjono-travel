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
@endsection
