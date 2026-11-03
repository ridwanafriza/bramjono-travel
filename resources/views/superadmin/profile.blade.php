@extends('layouts.admin')

@section('title', 'Profil Saya - Panel Superadmin Bramjono')
@section('heading', 'Profil Saya')

@section('content')
    {{-- kartu samping: avatar + ringkasan akun (mirip profil customer) --}}
    <div class="admin-grid">
        <section class="form-card">
            <h2>Informasi Akun</h2>
            <p class="muted">Nama, no. WhatsApp, dan email dipakai untuk login panel.</p>

            <form method="POST" action="{{ route('superadmin.profile.update') }}">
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
                        <input name="phone" type="text" inputmode="numeric" required placeholder="081200000001"
                            value="{{ old('phone', $user->phone) }}">
                        @error('phone')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="full">
                        Email
                        <input name="email" type="email" required placeholder="nama@email.com"
                            value="{{ old('email', $user->email) }}">
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </section>

        <section class="form-card">
            <h2>Ganti Password</h2>
            <p class="muted">Wajib isi password lama sebelum mengganti password.</p>

            <form method="POST" action="{{ route('superadmin.profile.password') }}">
                @csrf
                @method('PUT')

                <div class="form-grid">
                    <label class="full">
                        Password Lama
                        <span class="field-wrap">
                            <input name="current_password" type="password" autocomplete="current-password" required>
                            <button type="button" class="pw-toggle" data-pw-toggle
                                aria-label="Tampilkan password" title="Tampilkan password">
                                <i data-lucide="eye"></i>
                            </button>
                        </span>
                        @error('current_password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label>
                        Password Baru
                        <span class="field-wrap">
                            <input name="password" type="password" autocomplete="new-password">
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

                <button type="submit" class="btn btn-outline">Ganti Password</button>
            </form>
        </section>
    </div>

    {{-- ringkas pengguna (akses cepat ke kelola pengguna, khusus superadmin) --}}
    @if (Route::has('superadmin.users.index'))
        <section class="form-card">
            <div class="section-head">
                <div>
                    <h2>Kelola Pengguna</h2>
                    <p class="muted">Tambah, ubah, atau hapus akun customer / administrator / superadmin.</p>
                </div>
                <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">
                    Buka Kelola Pengguna <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </section>
    @endif
@endsection
