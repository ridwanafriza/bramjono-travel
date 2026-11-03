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
                <label>
                    Nama
                    <input name="name" type="text" required value="{{ old('name', $user->name) }}">
                    @error('name')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    No. WhatsApp
                    <input name="phone" type="text" inputmode="numeric" required placeholder="081200000000"
                        value="{{ old('phone', $user->phone) }}">
                    @error('phone')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Email
                    <input name="email" type="email" required placeholder="nama@email.com"
                        value="{{ old('email', $user->email) }}">
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Role
                    <select name="role" required>
                        {{-- opsi dari User::ROLE_LABELS — tambah role baru di sana --}}
                        @foreach (\App\Models\User::roleOptions() as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Password Baru (opsional)
                    <span class="field-wrap">
                        <input name="password" type="password" autocomplete="new-password"
                            placeholder="Biarkan kosong kalau tidak diganti">
                        <button type="button" class="pw-toggle" data-pw-toggle
                            aria-label="Tampilkan password" title="Tampilkan password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Ulangi Password Baru
                    <span class="field-wrap">
                        <input name="password_confirmation" type="password" autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-pw-toggle
                            aria-label="Tampilkan password" title="Tampilkan password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                </label>
            </div>

            <div style="display: flex; gap: 8px">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
