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
                <label>
                    Nama
                    <input name="name" type="text" required value="{{ old('name') }}">
                    @error('name')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    No. WhatsApp
                    <input name="phone" type="text" inputmode="numeric" required placeholder="081200000000"
                        value="{{ old('phone') }}">
                    @error('phone')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Email
                    <input name="email" type="email" required placeholder="nama@email.com" value="{{ old('email') }}">
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Role
                    <select name="role" required>
                        {{-- opsi dari User::ROLE_LABELS — tambah role baru di sana --}}
                        @foreach (\App\Models\User::roleOptions() as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label>
                    Password
                    <span class="field-wrap">
                        <input name="password" type="password" autocomplete="new-password" required>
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
                    Ulangi Password
                    <span class="field-wrap">
                        <input name="password_confirmation" type="password" autocomplete="new-password" required>
                        <button type="button" class="pw-toggle" data-pw-toggle
                            aria-label="Tampilkan password" title="Tampilkan password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                </label>
            </div>

            <div style="display: flex; gap: 8px">
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
                <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
