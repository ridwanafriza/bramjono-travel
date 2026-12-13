@extends('layouts.admin')

@section('title', 'Tambah Jadwal - Panel Admin Bramjono')
@section('heading', 'Tambah Jadwal Trip')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Tambah Jadwal</h2>
            <p>Tentukan tanggal, kuota kursi, dan status jadwal trip.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        <form method="POST" action="{{ route('admin.schedules.store') }}">
            @csrf

            <div class="form-grid">
                @include('admin.schedules._fields', [
                    'editing' => null,
                    'packages' => $packages,
                    'selectedPackageId' => $selectedPackageId,
                ])

                <div class="full muted">
                    Kursi terisi otomatis 0 dan akan dihitung dari pemesanan yang masuk.
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection