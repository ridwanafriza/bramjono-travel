@extends('layouts.admin')

@section('title', $package->nama_paket . ' - Panel Admin Bramjono')
@section('heading', 'Detail Paket')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">{{ $package->nama_paket }}</h2>
            <p>{{ $package->kategori_label }} • {{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</p>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 8px">
            {{-- Edit lewat modal di halaman index --}}
            <a class="btn btn-soft" href="{{ route('admin.packages.index', ['modal' => 'edit', 'package' => $package->id]) }}">Edit</a>
            <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Kembali</a>
        </div>
    </div>

    <div class="form-card" style="max-width: 900px">
        @if ($package->foto_destinasi_url)
            <div class="foto-preview" style="max-width: 100%; margin-bottom: 18px">
                <img src="{{ $package->foto_destinasi_url }}" alt="Foto destinasi {{ $package->nama_paket }}"
                    loading="lazy" decoding="async" data-shimmer style="height: 280px">
            </div>
        @endif

        <div class="form-grid">
            <div>
                <strong>Kategori</strong>
                <div>{{ $package->kategori_label }}</div>
            </div>
            <div>
                <strong>Harga per Orang</strong>
                <div>{{ $package->harga_label }}</div>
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
                <div>{{ $package->vehicle?->nama ?? '-' }} {{ $package->vehicle?->tipe ? '(' . $package->vehicle->tipe . ')' : '' }} {{ $package->vehicle?->kapasitas ? '• Kap. ' . $package->vehicle->kapasitas : '' }}</div>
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
        @if (in_array($package->kategori, \App\Models\Schedule::KATEGORI_JADWAL, true))
            {{-- langsung ke modal Tambah di halaman data jadwal, paket sudah terpilih --}}
            <a class="btn btn-primary"
                href="{{ route('admin.schedules.index', ['modal' => 'create', 'package_id' => $package->id]) }}">+ Tambah Jadwal</a>
        @endif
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
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schedules as $schedule)
                    <tr>
                        <td>{{ $schedule->tanggal_berangkat?->format('d M Y') }}</td>
                        <td>{{ $schedule->tanggal_pulang?->format('d M Y') }}</td>
                        <td>{{ $schedule->kuota_kursi }}</td>
                        <td>{{ $schedule->kursi_terisi ?? 0 }}</td>
                        <td><span class="status {{ $schedule->statusBadgeClass() }}">{{ $schedule->status_label }}</span></td>
                        <td>
                            {{-- Edit lewat modal di halaman data jadwal --}}
                            <a class="btn btn-soft"
                                href="{{ route('admin.schedules.index', ['modal' => 'edit', 'schedule' => $schedule->id]) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger"
                                    data-modal-open="modal-confirm"
                                    data-confirm="Yakin hapus jadwal tanggal {{ $schedule->tanggal_berangkat?->format('d M Y') }}?">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 24px" class="muted">Belum ada jadwal</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- navigasi halaman: maks 10 jadwal per halaman, tombol di bawah --}}
    <x-pagination :paginator="$schedules" />
@endsection
