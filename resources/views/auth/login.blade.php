@extends('layouts.app')

@section('title', 'Masuk - Bramjono Transwisata')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-2xl border border-gray-100 bg-white p-8 shadow-sm">
            {{-- bagian atas: logo + judul --}}
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono" class="h-20 w-20 rounded-full object-cover">
                <h1 class="mt-5 text-2xl font-bold">Masuk ke akun</h1>
                <p class="mt-1.5 text-sm text-gray-500">Kelola booking dan lihat riwayat perjalananmu.</p>
            </div>

            {{-- action diarahkan ke route login.store (POST), bukan login biasa --}}
            <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-4">
                @csrf {{-- token CSRF, wajib ada di semua form POST --}}

                {{-- field email/no WA. name="login" sama dengan yang dicari di AuthController --}}
                <div>
                    <label for="login" class="mb-1.5 block text-sm font-semibold">Email / No. WhatsApp</label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        value="{{ old('login') }}" {{-- old() biar input ga kosong lagi kalau validasi gagal --}}
                        placeholder="nama@email.com"
                        autofocus
                        class="input @error('login') input-error @enderror"
                    >
                    {{-- tampilkan pesan error kalau field ini gagal validasi --}}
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
                        class="input @error('password') input-error @enderror"
                    >
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- baris checkbox remember + link lupa password --}}
                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2">
                        {{-- name="remember" dicek di controller pakai $request->boolean('remember') --}}
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                        Ingat saya
                    </label>
                    {{-- TODO: fitur lupa password belum ada --}}
                    <a href="#" class="font-medium text-brand-600 hover:underline">Lupa password?</a>
                </div>

                <button type="submit" class="btn-brand">Masuk</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:underline">Daftar sekarang</a>
            </p>
        </div>
    </div>
@endsection
