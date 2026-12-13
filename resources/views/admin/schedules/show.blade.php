@extends('layouts.admin')

@section('title', 'Detail Jadwal - Panel Admin Bramjono')
@section('heading', 'Detail Jadwal Trip')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">{{ $schedule->package->nama_paket ?? 'Jadwal' }}</h2>
            <p>
                {{ $schedule->tanggal_berangkat?->format('d M Y') }} — {{ $schedule->tanggal_pulang?->format('d M Y') }}
                • <span class="status {{ $schedule->statusBadgeClass() }}">{{ $schedule->status_label }}</span>
            </p>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 8px">
            {{-- Edit lewat modal di halaman data jadwal --}}
            <a class="btn btn-soft"
                href="{{ route('admin.schedules.index', ['modal' => 'edit', 'schedule' => $schedule->id]) }}">Edit</a>
            <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Kembali</a>
        </div>
    </div>

    <div class="form-card" style="max-width: 900px">
        <div class="form-grid">
            <div>
                <strong>Paket</strong>
                <div>
                    @if ($schedule->package)
                        <a
                            href="{{ route('admin.packages.show', $schedule->package) }}">{{ $schedule->package->nama_paket }}</a>
                        <br><small class="muted">{{ $schedule->package->kategori_label }}</small>
                    @else
                        -
                    @endif
                </div>
            </div>
            <div>
                <strong>Status</strong>
                <div><span class="status {{ $schedule->statusBadgeClass() }}">{{ $schedule->status_label }}</span></div>
            </div>
            <div>
                <strong>Tanggal Berangkat</strong>
                <div>{{ $schedule->tanggal_berangkat?->format('d M Y') }}</div>
            </div>
            <div>
                <strong>Tanggal Pulang</strong>
                <div>{{ $schedule->tanggal_pulang?->format('d M Y') }}</div>
            </div>
            <div>
                <strong>Kuota Kursi</strong>
                <div>{{ $schedule->kuota_kursi }}</div>
            </div>
            <div>
                <strong>Kursi Terisi</strong>
                <div>{{ $schedule->kursi_terisi }}</div>
            </div>
            <div>
                <strong>Sisa Kursi</strong>
                <div>{{ $schedule->sisaKursi() }}</div>
            </div>
            <div>
                <strong>Jumlah Pemesanan</strong>
                <div>{{ $schedule->bookings()->count() }}</div>
            </div>
        </div>
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px">
        <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger"
                data-modal-open="modal-confirm"
                data-confirm="Yakin hapus jadwal ini?">Hapus Jadwal</button>
        </form>
        <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Daftar Jadwal</a>
    </div>
@endsection