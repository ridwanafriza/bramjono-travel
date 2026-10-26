@extends('layouts.app')

@section('title', 'Masuk - Bramjono Transwisata')

@section('content')
    <section class="section">
        <div class="container">
            <div class="form-layout" style="justify-content: center">
                <div class="form-card" style="width: min(440px, 100%); margin: 0 auto">
            {{-- logo + judul --}}
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono" class="h-16 w-auto">
                <h1 class="mt-4" style="font-size: 28px">Masuk ke akun</h1>
                <p class="muted">Kelola booking dan lihat riwayat perjalananmu.</p>
            </div>

            {{-- form login, POST ke route login.store --}}
            <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-4" data-loading-form>
                @csrf

                {{-- name="login" dicari di AuthController (email atau no WA) --}}
                <div>
                    <label for="login" class="mb-1.5 block text-sm font-semibold">Email / No. WhatsApp</label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        value="{{ old('login') }}" {{-- biar input tidak kosong kalau error --}}
                        placeholder="nama@email.com"
                        required
                        autofocus
                        class="input @error('login') input-error @enderror"
                    >
                    @error('login')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="••••••••"
                        required
                        class="input @error('password') input-error @enderror"
                    >
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- remember + lupa password --}}
                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                        Ingat saya
                    </label>
                    <a href="{{ route('password.request') }}" class="font-medium text-brand-600 hover:underline">Lupa password?</a>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%" data-loading-label="Masuk...">Masuk</button>
            </form>

            <p class="mt-6 text-center muted">
                Belum punya akun?
                <a href="{{ route('register') }}">Daftar sekarang</a>
            </p>
                </div>
            </div>
        </div>
    </section>
@endsection
