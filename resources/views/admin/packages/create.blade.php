@extends('layouts.admin')

@section('title', 'Tambah Paket Travel - Panel Admin Bramjono')
@section('heading', 'Tambah Paket Travel')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Tambah Paket</h2>
            <p>Isi data paket travel, open trip, atau custom travel.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        {{-- field sama dengan modal Tambah di halaman index --}}
        <form method="POST" data-loading-form action="{{ route('admin.packages.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-grid">
                @include('admin.packages._fields', ['editing' => null])
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
