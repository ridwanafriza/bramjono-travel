@extends('layouts.app')

@section('title', 'Ganti Password - Bramjono Transwisata')

@section('content')
    <section class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono">
            </div>

            <h1>Ganti password</h1>
            <p>Masukkan password baru untuk akun kamu.</p>

            <form method="POST" action="{{ route('password.update') }}" data-loading-form>
                @csrf

                {{-- token dari tautan reset (tersembunyi) --}}
                <input type="hidden" name="token" value="{{ $token }}">

                <label for="email">
                    Email
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}"
                        placeholder="nama@email.com" required
                        class="@error('email') input-error @enderror">
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label for="password">
                    Password Baru
                    <input id="password" name="password" type="password" placeholder="Minimal 8 karakter"
                        required minlength="8"
                        class="@error('password') input-error @enderror">
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label for="password_confirmation">
                    Ulangi Password Baru
                    <input id="password_confirmation" name="password_confirmation" type="password"
                        placeholder="Ketik ulang password baru" required minlength="8"
                        class="@error('password_confirmation') input-error @enderror">
                    @error('password_confirmation')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <button type="submit" class="btn btn-primary" style="width: 100%" data-loading-label="Menyimpan...">Simpan Password Baru</button>
            </form>

            <p class="auth-footer">
                <a href="{{ route('login') }}">Kembali ke login</a>
            </p>
        </div>
    </section>
@endsection
