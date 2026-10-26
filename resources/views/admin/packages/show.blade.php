@extends('layouts.admin')

@section('title', $package->nama_paket . ' - Panel Admin Bramjono')
@section('heading', 'Detail Paket')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">{{ $package->nama_paket }}</h2>
            <p>{{ $package->kategori_label }} • {{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</p>
        </div>
        <div style="display: flex; gap: 8px">
            <a class="btn btn-soft" href="{{ route('admin.packages.edit', $package) }}">Edit</a>
            <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Kembali</a>
        </div>
    </div>

    <div class="form-card" style="max-width: 900px">
        <div class="form-grid">
            <div>
                <strong>Kategori</strong>
                <div>{{ $package->kategori_label }}</div>
            </div>
            <div>
                <strong>Harga per Orang</strong>
                <div>Rp{{ number_format($package->harga_per_orang, 0, ',', '.') }}</div>
            </div>
            <div>
                <strong>Opsi Makan</strong>
                <div>{{ $package->opsi_makan_label }}</div>
            </div>
            <div>
                <strong>Minimal Peserta</strong>
                <div>{{ $package->minimal_peserta ?? '-' }}</div>
            </div>
            <div>
                <strong>Tingkat Budget</strong>
                <div>{{ $package->tingkat_budget ?? '-' }}</div>
            </div>
            <div>
                <strong>Kendaraan</strong>
                <div>{{ $package->nama_kendaraan ?? '-' }} {{ $package->tipe_kendaraan ? '(' . $package->tipe_kendaraan . ')' : '' }} {{ $package->kapasitas_kendaraan ? '• Kap. ' . $package->kapasitas_kendaraan : '' }}</div>
            </div>
            <div>
                <strong>Hotel</strong>
                <div>{{ $package->nama_hotel ?? '-' }} {{ $package->kategori_hotel ? '• ' . $package->kategori_hotel . ' Bintang' : '' }}</div>
            </div>
            <div class="full">
                <strong>Deskripsi</strong>
                <div style="white-space: pre-wrap; margin-top: 6px">{{ $package->deskripsi ?: '-' }}</div>
            </div>
        </div>
    </div>

    <div class="section-head" style="margin-top: 26px">
        <div>
            <h2 style="font-size: 22px">Jadwal</h2>
            <p>Daftar jadwal keberangkatan untuk paket ini.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal Berangkat</th>
                    <th>Tanggal Pulang</th>
                    <th>Kuota Kursi</th>
                    <th>Kursi Terisi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($package->schedules as $schedule)
                    <tr>
                        <td>{{ $schedule->tanggal_berangkat }}</td>
                        <td>{{ $schedule->tanggal_pulang }}</td>
                        <td>{{ $schedule->kuota_kursi }}</td>
                        <td>{{ $schedule->kursi_terisi ?? 0 }}</td>
                        <td>{{ $schedule->status ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 24px" class="muted">Belum ada jadwal</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
