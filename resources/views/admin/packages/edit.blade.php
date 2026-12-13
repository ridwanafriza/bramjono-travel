@extends('layouts.admin')

@section('title', 'Edit Paket Travel - Panel Admin Bramjono')
@section('heading', 'Edit Paket Travel')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Edit Paket</h2>
            <p>Perbarui data {{ $package->nama_paket }}.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        {{-- field sama dengan modal Edit di halaman index --}}
        <form method="POST" data-loading-form action="{{ route('admin.packages.update', $package) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid">
                @include('admin.packages._fields', ['editing' => $package])
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
