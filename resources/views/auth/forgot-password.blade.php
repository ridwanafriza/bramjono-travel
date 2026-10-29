@extends('layouts.app')

@section('title', 'Lupa Password - Bramjono Transwisata')

@section('content')
    <section class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono">
            </div>

            <h1>Lupa password?</h1>
            <p>Masukkan email akun kamu. Kami akan kirimkan tautan untuk mengganti password.</p>

            <form method="POST" action="{{ route('password.email') }}" data-loading-form>
                @csrf

                <label for="email">
                    Email
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                        placeholder="nama@email.com" required autofocus
                        class="@error('email') input-error @enderror">
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <button type="submit" class="btn btn-primary" style="width: 100%" data-loading-label="Mengirim...">Kirim Tautan Reset</button>
            </form>

            <p class="auth-footer">
                Ingat password lagi?
                <a href="{{ route('login') }}">Kembali ke login</a>
            </p>
        </div>
    </section>
@endsection
