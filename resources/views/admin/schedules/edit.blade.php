@extends('layouts.admin')

@section('title', 'Edit Jadwal - Panel Admin Bramjono')
@section('heading', 'Edit Jadwal Trip')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Edit Jadwal</h2>
            <p>Perbarui jadwal {{ $schedule->package->nama_paket ?? '' }}
                ({{ $schedule->tanggal_berangkat?->format('d M Y') }}).</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                @include('admin.schedules._fields', [
                    'editing' => $schedule,
                    'packages' => $packages,
                ])

                <div class="full muted">
                    Kursi terisi saat ini: <strong>{{ $schedule->kursi_terisi }}</strong> dari {{ $schedule->kuota_kursi }}
                    (sisa {{ $schedule->sisaKursi() }}). Kuota tidak boleh kurang dari yang sudah terisi.
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection