@extends('layouts.admin')

@section('title', 'Edit About - Panel Admin Bramjono')
@section('heading', 'Edit Konten About')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Edit Profil About</h2>
            <p>Perbarui konten halaman /tentang. Foto menerima JPG, JPEG, PNG, atau WebP.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.about.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        <form method="POST" data-loading-form action="{{ route('admin.about.update', $about) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid">
                @include('admin.about._fields', ['editing' => $about])
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                <a class="btn btn-outline" href="{{ route('admin.about.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
