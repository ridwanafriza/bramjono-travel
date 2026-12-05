@extends('layouts.app')

@section('title', 'Masuk - Bramjono Transwisata')

@section('content')
    <section class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono">
            </div>

            <h1>Masuk ke akun</h1>
            <p>Kelola booking dan lihat riwayat perjalananmu.</p>

            {{-- form login, POST ke route login.store --}}
            <form method="POST" action="{{ route('login.store') }}" data-loading-form>
                @csrf

                {{-- name="login" dicari di AuthController (email atau no WA) --}}
                <label for="login">
                    Email / No. WhatsApp
                    <input
                        id="login"
                        name="login"
                        type="text"
                        value="{{ old('login') }}" {{-- biar input tidak kosong kalau error --}}
                        placeholder="nama@email.com"
                        required
                        autofocus
                        class="@error('login') input-error @enderror"
                    >
                    @error('login')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label for="password">
                    Password
                    <span class="field-wrap">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                            class="@error('password') input-error @enderror"
                        >
                        <button type="button" class="pw-toggle" data-pw-toggle
                            aria-label="Tampilkan password" title="Tampilkan password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                {{-- remember + lupa password --}}
                <div class="form-row-between">
                    <label class="check">
                        <input type="checkbox" name="remember" value="1"> Ingat saya
                    </label>
                    {{-- LUPA PASSWORD NONAKTIF (audit keamanan Des 2026) — tautan reset
                         masih masuk log karena MAIL_MAILER=log; reset lewat superadmin.
                         Aktifkan lagi bersama 4 route password.* di routes/web.php. --}}
                    {{--
                    <a href="{{ route('password.request') }}">Lupa password?</a>
                    --}}
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%" data-loading-label="Masuk...">Masuk</button>
            </form>

            <p class="auth-footer">
                Belum punya akun?
                <a href="{{ route('register') }}">Daftar sekarang</a>
            </p>
        </div>
    </section>
@endsection
