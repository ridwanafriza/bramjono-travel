@extends('layouts.admin')

@section('title', 'Detail Kendaraan - Panel Admin Bramjono')
@section('heading', 'Detail Kendaraan')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">{{ $vehicle->nama }}</h2>
            <p>
                <span class="badge orange">{{ $vehicle->tipe }}</span>
                • {{ $vehicle->kapasitas ? $vehicle->kapasitas . ' kursi' : 'kapasitas tidak diisi' }}
            </p>
        </div>
        <div style="display: flex; gap: 8px">
            {{-- Edit lewat modal di halaman data kendaraan --}}
            <a class="btn btn-soft"
                href="{{ route('admin.vehicles.index', ['modal' => 'edit', 'vehicle' => $vehicle->id]) }}">Edit</a>
            <a class="btn btn-outline" href="{{ route('admin.vehicles.index') }}">Kembali</a>
        </div>
    </div>

    <div class="form-card" style="max-width: 900px">
        <div class="form-grid">
            <div>
                <strong>Nama Kendaraan</strong>
                <div>{{ $vehicle->nama }}</div>
            </div>
            <div>
                <strong>Tipe</strong>
                <div><span class="badge orange">{{ $vehicle->tipe }}</span></div>
            </div>
            <div>
                <strong>Kapasitas</strong>
                <div>{{ $vehicle->kapasitas ? $vehicle->kapasitas . ' kursi' : '-' }}</div>
            </div>
            <div>
                <strong>Ditambahkan</strong>
                <div>{{ $vehicle->created_at?->format('d M Y') ?? '-' }}</div>
            </div>
            <div>
                <strong>Terakhir Diubah</strong>
                <div>{{ $vehicle->updated_at?->format('d M Y') ?? '-' }}</div>
            </div>
            <div>
                <strong>Jumlah Paket Pemakai</strong>
                <div>{{ $packages->total() }} paket</div>
            </div>
        </div>
    </div>

    <div class="section-head" style="margin-top: 26px">
        <div>
            <h2 style="font-size: 20px">Dipakai oleh Paket</h2>
            <p>Perubahan nama/tipe/kapasitas kendaraan langsung terlihat di paket-paket ini.</p>
        </div>
    </div>

    <div class="table-wrap">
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
                @forelse ($packages as $package)
                    <tr>
                        <td>
                            <a href="{{ route('admin.packages.show', $package) }}">
                                <strong>{{ $package->nama_paket }}</strong>
                            </a>
                        </td>
                        <td>{{ $package->kategori_label }}</td>
                        <td>Rp{{ number_format($package->harga_per_orang, 0, ',', '.') }}</td>
                        <td>{{ $package->schedules_count }} jadwal</td>
                        <td><span class="status {{ $package->is_active ? 'success' : 'pending' }}">{{ $package->is_active_label }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 34px 16px" class="muted">
                            Belum ada paket yang memakai kendaraan ini.
                            <a href="{{ route('admin.packages.index') }}">Buka Paket Wisata</a> lalu pilih
                            "{{ $vehicle->nama }}" di form paket.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- navigasi halaman: maks 10 paket per halaman, tombol di bawah --}}
    <x-pagination :paginator="$packages" />

    <div style="display: flex; gap: 10px; margin-top: 18px">
        <form method="POST" action="{{ route('admin.vehicles.destroy', $vehicle) }}" style="display: inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger"
                data-modal-open="modal-confirm"
                data-confirm="Yakin hapus kendaraan {{ $vehicle->nama }}? Paket yang memakainya tidak ikut terhapus.">Hapus Kendaraan</button>
        </form>
        <a class="btn btn-outline" href="{{ route('admin.vehicles.index') }}">Daftar Kendaraan</a>
    </div>
@endsection
