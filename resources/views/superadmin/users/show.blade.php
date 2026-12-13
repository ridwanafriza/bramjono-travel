@extends('layouts.admin')

@section('title', 'Detail Pengguna - Panel Superadmin Bramjono')
@section('heading', 'Detail Pengguna')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">{{ $user->name }}</h2>
            <p>
                <span class="status {{ $user->isSuperadmin() ? 'pending' : 'success' }}">{{ $user->roleLabel() }}</span>
                • terdaftar {{ $user->created_at?->format('d M Y') ?? '-' }}
            </p>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 8px">
            @if ($user->isManageable())
                <a class="btn btn-soft" href="{{ route('superadmin.users.edit', $user) }}">Edit</a>
            @endif
            <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">Kembali</a>
        </div>
    </div>

    <div class="form-card" style="max-width: 900px">
        <div class="form-grid">
            <div>
                <strong>Nama Lengkap</strong>
                <div>{{ $user->name }}</div>
            </div>
            <div>
                <strong>Email</strong>
                <div>{{ $user->email }}</div>
            </div>
            <div>
                <strong>No. WhatsApp</strong>
                <div>{{ $user->phone ?: '-' }}</div>
            </div>
            <div>
                <strong>Role</strong>
                <div><span class="status {{ $user->isSuperadmin() ? 'pending' : 'success' }}">{{ $user->roleLabel() }}</span></div>
            </div>
            <div>
                <strong>Terdaftar</strong>
                <div>{{ $user->created_at?->format('d M Y H:i') ?? '-' }}</div>
            </div>
            <div>
                <strong>Terakhir Diubah</strong>
                <div>{{ $user->updated_at?->format('d M Y H:i') ?? '-' }}</div>
            </div>
        </div>

        @if ($user->id === auth()->id())
            <p class="muted" style="margin-bottom: 0">
                Ini akun kamu sendiri — penghapusan akun sendiri tidak diizinkan.
            </p>
        @endif
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px">
        @if ($user->isManageable())
            <a class="btn btn-soft" href="{{ route('superadmin.users.edit', $user) }}">Ubah Data</a>
        @endif
        <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">Daftar Pengguna</a>
    </div>
@endsection
