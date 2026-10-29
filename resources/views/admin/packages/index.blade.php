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
            <a class="btn btn-primary" href="{{ route('admin.packages.create') }}">+ Tambah Data</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.packages.index') }}" class="filters">
        <div class="field">
            <label for="q">Pencarian</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama paket...">
        </div>
        <div class="field">
            <label for="kategori">Jenis</label>
            <select id="kategori" name="kategori">
                <option value="">Semua</option>
                <option value="paket_travel" @selected($kategori === 'paket_travel')>Paket Travel</option>
                <option value="open_trip" @selected($kategori === 'open_trip')>Open Trip</option>
                <option value="custom" @selected($kategori === 'custom')>Custom Travel</option>
            </select>
        </div>
        <div class="field">
            <label>Status</label>
            <select onchange="this.form.submit()" name="status">
                <option value="">Semua</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
    </form>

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
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px">
                                @if ($package->foto_destinasi_url)
                                    <img src="{{ $package->foto_destinasi_url }}" alt="Foto {{ $package->nama_paket }}"
                                        style="width: 52px; height: 52px; object-fit: cover; border-radius: 8px; flex-shrink: 0">
                                @endif
                                <strong>{{ $package->nama_paket }}</strong>
                            </div>
                        </td>
                        <td>{{ $package->kategori_label }}</td>
                        <td>{{ $package->opsi_makan_label }}</td>
                        <td>Rp{{ number_format($package->harga_per_orang, 0, ',', '.') }}</td>
                        <td><span class="status {{ $package->is_active ? 'success' : 'pending' }}">{{ $package->is_active_label }}</span></td>
                        <td>
                            <a class="btn btn-soft" href="{{ route('admin.packages.edit', $package) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" style="display: inline" onsubmit="return confirm('Yakin hapus paket {{ $package->nama_paket }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 34px 16px" class="muted">
                            Belum ada paket travel.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
