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
            <a class="btn btn-primary" href="{{ route('admin.schedules.create') }}">+ Tambah Data</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.schedules.index') }}" class="filters">
        <div class="field">
            <label for="q">Pencarian</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama paket...">
        </div>
        <div class="field">
            <label for="kategori">Jenis Paket</label>
            <select id="kategori" name="kategori">
                <option value="">Semua</option>
                @foreach ($kategoriOptions as $value => $label)
                    <option value="{{ $value }}" @selected($kategori === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" style="display: flex; align-items: flex-end">
            <button class="btn btn-outline" type="submit">Filter</button>
        </div>
    </form>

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
                            <a class="btn btn-soft" href="{{ route('admin.schedules.edit', $schedule) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" style="display: inline" onsubmit="return confirm('Yakin hapus jadwal {{ $schedule->package->nama_paket ?? '' }} tanggal {{ $schedule->tanggal_berangkat?->format('d M Y') }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 34px 16px" class="muted">
                            Belum ada jadwal trip.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
