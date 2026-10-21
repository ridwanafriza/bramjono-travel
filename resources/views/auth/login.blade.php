@extends('layouts.app')

@section('title', 'Masuk - Bramjono Transwisata')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-2xl border border-gray-100 bg-white p-8 shadow-sm">
            {{-- logo + judul --}}
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono" class="h-20 w-20 rounded-full object-cover">
                <h1 class="mt-5 text-2xl font-bold">Masuk ke akun</h1>
                <p class="mt-1.5 text-sm text-gray-500">Kelola booking dan lihat riwayat perjalananmu.</p>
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

                <button type="submit" class="btn-brand" data-loading-label="Masuk...">Masuk</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:underline">Daftar sekarang</a>
            </p>
        </div>
    </div>
@endsection
