@extends('layouts.app')

@section('title', 'Profil Saya - Bramjono Transwisata')

@section('content')
    {{-- judul halaman, pakai .page-head seperti katalog --}}
    <section class="page-head">
        <div class="container">
            <span class="eyebrow">Akun</span>
            <h1>Profil Saya</h1>
            <p>Kelola data yang digunakan saat melakukan pemesanan.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="profile-grid">
                {{-- kartu samping: avatar + ringkasan akun --}}
                <aside class="form-card profile-side">
                    <div class="avatar">{{ $user->initials() }}</div>
                    <h2 style="margin: 0 0 4px">{{ $user->name }}</h2>
                    <p class="muted" style="margin: 0">{{ $user->email }}</p>
                    <span class="status {{ $user->isSuperadmin() ? 'pending' : 'success' }}">{{ $user->roleLabel() }}</span>
                    {{-- TODO: ubah foto profil (belum ada kolom avatar di ms_users) --}}
                    {{-- <button type="button" class="btn btn-outline" style="width: 100%; margin-top: 16px" disabled
                        title="Fitur ubah foto belum tersedia">
                        Ubah Foto
                    </button> --}}
                </aside>

                <div style="display: flex; flex-direction: column; gap: 20px">
                    {{-- form data diri --}}
                    <form method="POST" action="{{ route('profile.update') }}" class="form-card">
                        @csrf
                        @method('PUT')

                        <h2>Informasi Akun</h2>
                        <p class="muted">Nama, no. WhatsApp, dan email dipakai saat booking.</p>

                        <div class="form-grid">
                            <label>
                                Nama
                                <input id="name" name="name" type="text" required
                                    value="{{ old('name', $user->name) }}"
                                    class="@error('name') input-error @enderror">
                                @error('name')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </label>

                            <label>
                                No. WhatsApp
                                <input id="phone" name="phone" type="text" inputmode="numeric" required
                                    value="{{ old('phone', $user->phone) }}" placeholder="082112345678"
                                    class="@error('phone') input-error @enderror">
                                @error('phone')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </label>

                            <label class="full">
                                Email
                                <input id="email" name="email" type="email" required
                                    value="{{ old('email', $user->email) }}" placeholder="nama@email.com"
                                    class="@error('email') input-error @enderror">
                                @error('email')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </form>

                    {{-- form ganti password --}}
                    <form method="POST" action="{{ route('profile.password') }}" class="form-card">
                        @csrf
                        @method('PUT')

                        <h2>Ganti Password</h2>
                        <p class="muted">Kosongkan semua kolom kalau tidak ingin mengganti password.</p>

                        <div class="form-grid">
                            <label>
                                Password Lama
                                <span class="field-wrap">
                                    <input id="current_password" name="current_password" type="password"
                                        autocomplete="current-password"
                                        class="@error('current_password') input-error @enderror">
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
                                    <input id="password" name="password" type="password" autocomplete="new-password"
                                        placeholder="Min. 8 karakter, huruf &amp; angka"
                                        class="@error('password') input-error @enderror">
                                    <button type="button" class="pw-toggle" data-pw-toggle
                                        aria-label="Tampilkan password" title="Tampilkan password">
                                        <i data-lucide="eye"></i>
                                    </button>
                                </span>
                                <small class="field-hint">Minimal 8 karakter, memuat huruf dan angka.</small>
                                @error('password')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </label>

                            <label class="full">
                                Ulangi Password Baru
                                <span class="field-wrap">
                                    <input id="password_confirmation" name="password_confirmation" type="password"
                                        autocomplete="new-password"
                                        class="@error('password_confirmation') input-error @enderror">
                                    <button type="button" class="pw-toggle" data-pw-toggle
                                        aria-label="Tampilkan password" title="Tampilkan password">
                                        <i data-lucide="eye"></i>
                                    </button>
                                </span>
                                @error('password_confirmation')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </label>
                        </div>

                        <button type="submit" class="btn btn-outline">Ganti Password</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
