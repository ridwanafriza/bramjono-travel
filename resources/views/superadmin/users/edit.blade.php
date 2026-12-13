@extends('layouts.admin')

@section('title', 'Ubah Pengguna - Panel Superadmin Bramjono')
@section('heading', 'Ubah Pengguna')

@section('content')
    <section class="form-card">
        <h2>Ubah Data: {{ $user->name }}</h2>
        <p class="muted">Kosongkan password kalau tidak ingin mengganti password akun ini.</p>

        <form method="POST" action="{{ route('superadmin.users.update', $user) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                @include('superadmin.users._fields', ['editing' => $user])
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 8px">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
