@extends('layouts.admin')

@section('title', 'Kendaraan - Panel Admin Bramjono')
@section('heading', 'Kendaraan')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Data Kendaraan</h2>
            <p>
                Data kendaraan travel — dipakai oleh paket lewat relasi kendaraan.
            </p>
        </div>
        <button type="button" class="btn btn-primary" data-modal-open="modal-create">
            + Tambah Kendaraan
        </button>
    </div>

    {{-- Toolbar standar (rata kanan): tombol Filter -> modal + kolom pencarian --}}
    <x-filter-toolbar
        :action="route('admin.vehicles.index')"
        :search="$search"
        search-placeholder="Nama kendaraan atau paket..."
        search-label="Cari kendaraan"
        filter-title="Filter Kendaraan"
        :active-filter-count="$activeFilterCount"
        :reset-url="route('admin.vehicles.index')">
        <div class="form-grid">
            <div class="field">
                <label for="tipe">Tipe</label>
                <select id="tipe" name="tipe">
                    <option value="">Semua tipe</option>
                    @foreach ($tipeOptions as $opsi)
                        <option value="{{ $opsi }}" @selected($tipe === $opsi)>{{ $opsi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="kapasitas">Kapasitas minimal (kursi)</label>
                <input id="kapasitas" name="kapasitas" type="number" min="1"
                    value="{{ $kapasitas ?: '' }}" placeholder="Contoh: 14">
            </div>
        </div>
    </x-filter-toolbar>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kendaraan</th>
                    <th>Tipe</th>
                    <th>Kapasitas</th>
                    <th>Dipakai oleh</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vehicles as $vehicle)
                    @php
                        // data baris untuk form modal Edit, diisi JS dari data-form
                        $formData = [
                            'nama' => $vehicle->nama,
                            'tipe' => $vehicle->tipe,
                            'kapasitas' => $vehicle->kapasitas,
                        ];
                    @endphp
                    <tr>
                        <td><strong>{{ $vehicle->nama }}</strong></td>
                        <td><span class="badge orange">{{ $vehicle->tipe }}</span></td>
                        <td>{{ $vehicle->kapasitas ? $vehicle->kapasitas . ' kursi' : '-' }}</td>
                        <td>
                            @if ($vehicle->packages->isEmpty())
                                <span class="muted">Belum dipakai paket</span>
                            @else
                                {{-- tampilkan maksimal 3 paket, sisanya diringkas --}}
                                @foreach ($vehicle->packages->take(3) as $package)
                                    <a href="{{ route('admin.packages.show', $package) }}"
                                        style="display: block">{{ $package->nama_paket }}</a>
                                @endforeach

                                @if ($vehicle->packages->count() > 3)
                                    <small class="muted">+{{ $vehicle->packages->count() - 3 }} paket lainnya</small>
                                @endif

                                <br><small class="muted">
                                    {{ $vehicle->packages->where('is_active', true)->count() }} aktif dari {{ $vehicle->packages->count() }} paket
                                </small>
                            @endif
                        </td>
                        <td>
                            {{-- Lihat membuka modal detail milik baris ini (render server-side) --}}
                            <button type="button" class="btn btn-outline"
                                data-modal-open="vehicle-detail-{{ $vehicle->id }}">Lihat</button>
                            <button type="button" class="btn btn-soft" data-modal-open="modal-edit"
                                data-action="{{ route('admin.vehicles.update', $vehicle) }}"
                                data-form="{{ json_encode($formData) }}">Edit</button>
                            {{-- hapus: form POST biasa, konfirmasi lewat modal global --}}
                            <form method="POST" action="{{ route('admin.vehicles.destroy', $vehicle) }}" style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger"
                                    data-modal-open="modal-confirm"
                                    data-confirm="Yakin hapus kendaraan {{ $vehicle->nama }}? Paket yang memakainya tidak ikut terhapus.">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 34px 16px" class="muted">
                            @if ($search !== '')
                                Kendaraan "{{ $search }}" tidak ditemukan.
                            @elseif ($activeFilterCount > 0)
                                Tidak ada kendaraan yang cocok dengan filter.
                            @else
                                Belum ada kendaraan.
                                <a href="#" data-modal-open="modal-create">Tambah kendaraan</a>.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$vehicles" />

    {{--
        Satu modal detail per kendaraan, dirender langsung dari data halaman
        (pola sama dengan modal Detail Pemesanan) — tidak ada JS pengisi data.
    --}}
    @foreach ($vehicles as $vehicle)
        <x-modal id="vehicle-detail-{{ $vehicle->id }}" title="Detail Kendaraan {{ $vehicle->nama }}" :wide="true">
            <div class="form-grid">
                <div>
                    <strong>Nama Kendaraan</strong>
                    <div style="margin-top: 6px">{{ $vehicle->nama }}</div>
                </div>
                <div>
                    <strong>Tipe</strong>
                    <div style="margin-top: 6px"><span class="badge orange">{{ $vehicle->tipe }}</span></div>
                </div>
                <div>
                    <strong>Kapasitas</strong>
                    <div style="margin-top: 6px">{{ $vehicle->kapasitas ? $vehicle->kapasitas . ' kursi' : '-' }}</div>
                </div>
                <div>
                    <strong>Ditambahkan</strong>
                    <div style="margin-top: 6px">{{ $vehicle->created_at?->format('d M Y') ?? '-' }}</div>
                </div>
                <div>
                    <strong>Terakhir Diubah</strong>
                    <div style="margin-top: 6px">{{ $vehicle->updated_at?->format('d M Y') ?? '-' }}</div>
                </div>
                <div>
                    <strong>Jumlah Paket Pemakai</strong>
                    <div style="margin-top: 6px">{{ $vehicle->packages->count() }} paket</div>
                </div>
            </div>

            <div style="margin-top: 18px">
                <strong>Dipakai oleh Paket</strong>
                @if ($vehicle->packages->isEmpty())
                    <p class="muted" style="margin: 8px 0 0">
                        Belum ada paket yang memakai kendaraan ini.
                    </p>
                @else
                    <div class="table-wrap" style="margin-top: 8px">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Paket</th>
                                    <th>Kategori</th>
                                    <th>Harga / Orang</th>
                                    <th>Jadwal</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($vehicle->packages as $package)
                                    <tr>
                                        <td><strong>{{ $package->nama_paket }}</strong></td>
                                        <td>{{ $package->kategori_label }}</td>
                                        <td>{{ $package->harga_label }}</td>
                                        <td>{{ $package->schedules_count }} jadwal</td>
                                        <td><span class="status {{ $package->is_active ? 'success' : 'pending' }}">{{ $package->is_active_label }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-primary" data-modal-close>Tutup</button>
            </div>
        </x-modal>
    @endforeach

    {{-- ===== Modal Tambah ===== --}}
    <x-modal id="modal-create" title="Tambah Kendaraan"
        :auto-open="request('modal') === 'create'">
        <form method="POST" action="{{ route('admin.vehicles.store') }}">
            @csrf
            {{-- penanda asal submit: kalau gagal validasi, redirect balik ke
                 ?modal=create supaya modal ini tampil lagi --}}
            <input type="hidden" name="modal" value="create">

            <p class="muted" style="margin-top: 0">
                Isi data kendaraan, lalu pilih kendaraan ini di form Paket Wisata.
            </p>

            <div class="form-grid">
                <label class="full">
                    Nama Kendaraan <span style="color: #dc2626">*</span>
                    <input name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Hiace Commuter">
                    @error('nama')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tipe <span style="color: #dc2626">*</span>
                    <select name="tipe" required>
                        <option value="">Pilih tipe</option>
                        @foreach ($tipeOptions as $opsi)
                            <option value="{{ $opsi }}" @selected(old('tipe') === $opsi)>{{ $opsi }}</option>
                        @endforeach
                    </select>
                    @error('tipe')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kapasitas (kursi)
                    <input type="number" name="kapasitas" value="{{ old('kapasitas') }}" min="1" placeholder="Contoh: 14">
                    @error('kapasitas')<div class="form-error">{{ $message }}</div>@enderror
                </label>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kendaraan</button>
            </div>
        </form>
    </x-modal>

    {{-- ===== Modal Edit ===== --}}
    <x-modal id="modal-edit" title="Edit Kendaraan"
        :auto-open="request('modal') === 'edit' && $editing !== null">
        {{-- action diisi JS saat tombol Edit diklik; setelah gagal validasi
             action diisi server dari $editing --}}
        <form method="POST" action="{{ $editing ? route('admin.vehicles.update', $editing) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="modal" value="edit">

            <p class="muted" style="margin-top: 0">
                Perubahan berlaku untuk semua paket yang memakai kendaraan ini.
            </p>

            <div class="form-grid">
                <label class="full">
                    Nama Kendaraan <span style="color: #dc2626">*</span>
                    <input name="nama" value="{{ old('nama', $editing?->nama) }}" required>
                    @error('nama')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tipe <span style="color: #dc2626">*</span>
                    <select name="tipe" required>
                        <option value="">Pilih tipe</option>
                        @foreach ($tipeOptions as $opsi)
                            <option value="{{ $opsi }}" @selected(old('tipe', $editing?->tipe) === $opsi)>{{ $opsi }}</option>
                        @endforeach
                    </select>
                    @error('tipe')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kapasitas (kursi)
                    <input type="number" name="kapasitas" value="{{ old('kapasitas', $editing?->kapasitas) }}" min="1">
                    @error('kapasitas')<div class="form-error">{{ $message }}</div>@enderror
                </label>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>
@endsection
