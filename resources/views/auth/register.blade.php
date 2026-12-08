@extends('layouts.app')

@section('title', 'Daftar - Bramjono Transwisata')

@section('content')
    <section class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono">
            </div>

            <h1>Buat akun</h1>
            <p>Daftar untuk memudahkan proses pemesanan.</p>

            {{-- form register, POST ke route register.store --}}
            <form method="POST" action="{{ route('register.store') }}" data-loading-form>
                @csrf

                {{-- name attr harus sama dengan yang di-validate di controller --}}
                <label for="name">
                    Nama lengkap
                    <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama lengkap"
                        required maxlength="150" autofocus
                        class="@error('name') input-error @enderror">
                    @error('name')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                {{-- email unique --}}
                <label for="email">
                    Email
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com"
                        required maxlength="150"
                        class="@error('email') input-error @enderror">
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                {{-- no HP: angka 9-15 digit, unique --}}
                <label for="phone">
                    No. WhatsApp
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx"
                        required inputmode="numeric" pattern="[0-9]{9,15}"
                        title="Hanya angka, 9-15 digit"
                        class="@error('phone') input-error @enderror">
                    @error('phone')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                {{-- min 8 karakter + wajib huruf & angka (App\Support\PasswordPolicy);
                     .field-wrap = wadah relative biar ikon mata bisa dipasang di kanan --}}
                <label for="password">
                    Password
                    <span class="field-wrap">
                        <input id="password" name="password" type="password"
                            placeholder="Min. 8 karakter, wajib huruf &amp; angka"
                            required minlength="8" autocomplete="new-password"
                            class="@error('password') input-error @enderror">
                        <button type="button" class="pw-toggle" data-pw-toggle
                            aria-label="Tampilkan password" title="Tampilkan password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                    <small class="field-hint">Minimal 8 karakter, memuat huruf dan angka. Hindari password yang pernah dipakai di situs lain.</small>
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                {{-- konfirmasi password: harus sama dengan password di atas --}}
                <label for="password_confirmation">
                    Ulangi Password
                    <span class="field-wrap">
                        <input id="password_confirmation" name="password_confirmation" type="password"
                            placeholder="Ketik ulang password" required minlength="8" autocomplete="new-password"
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

                <button type="submit" class="btn btn-primary" style="width: 100%" data-loading-label="Mendaftar...">Daftar</button>
            </form>

            <p class="auth-footer">
                Sudah punya akun?
                <a href="{{ route('login') }}">Masuk</a>
            </p>
        </div>
    </section>
@endsection
