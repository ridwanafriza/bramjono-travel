@extends('layouts.admin')

@section('title', 'Kendaraan - Panel Admin Bramjono')
@section('heading', 'Kendaraan')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Data Kendaraan</h2>
            <p>
                Kendaraan yang tercatat di dalam paket travel — dikelompokkan dari nama,
                tipe, dan kapasitas yang sama. Tambah atau ubah lewat halaman Paket Wisata.
            </p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.packages.index', ['modal' => 'create']) }}"
            title="Kendaraan disimpan di dalam data paket travel">
            + Tambah Kendaraan
        </a>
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
                    <tr>
                        <td><strong>{{ $vehicle['nama'] }}</strong></td>
                        <td><span class="badge orange">{{ $vehicle['tipe'] }}</span></td>
                        <td>{{ $vehicle['kapasitas'] ? $vehicle['kapasitas'] . ' kursi' : '-' }}</td>
                        <td>
                            {{-- tampilkan maksimal 3 paket, sisanya diringkas --}}
                            @foreach ($vehicle['packages']->take(3) as $package)
                                <a href="{{ route('admin.packages.show', $package) }}"
                                    style="display: block">{{ $package->nama_paket }}</a>
                            @endforeach

                            @if ($vehicle['jumlah_paket'] > 3)
                                <small class="muted">+{{ $vehicle['jumlah_paket'] - 3 }} paket lainnya</small>
                            @endif

                            <br><small class="muted">
                                {{ $vehicle['paket_aktif'] }} aktif dari {{ $vehicle['jumlah_paket'] }} paket
                            </small>
                        </td>
                        <td>
                            {{-- nama_kendaraan ikut dicari di halaman paket --}}
                            <a class="btn btn-soft"
                                href="{{ route('admin.packages.index', ['q' => $vehicle['nama']]) }}">
                                Kelola Paket
                            </a>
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
                                <a href="{{ route('admin.packages.index', ['modal' => 'create']) }}">Tambah lewat Paket Wisata</a>.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
