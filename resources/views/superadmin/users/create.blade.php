@extends('layouts.admin')

@section('title', 'Tambah Pengguna - Panel Superadmin Bramjono')
@section('heading', 'Tambah Pengguna')

@section('content')
    <section class="form-card">
        <h2>Tambah Pengguna Baru</h2>
        <p class="muted">Isi data akun, lalu simpan. Password minimal 8 karakter.</p>

        <form method="POST" action="{{ route('superadmin.users.store') }}">
            @csrf

            <div class="form-grid">
                @include('superadmin.users._fields', ['editing' => null])
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 8px">
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
                <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
