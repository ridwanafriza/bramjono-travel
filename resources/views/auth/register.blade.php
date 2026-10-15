@extends('layouts.app')

@section('title', 'Daftar - Bramjono Transwisata')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-2xl border border-gray-100 bg-white p-8 shadow-sm">
            {{-- bagian atas: logo + judul --}}
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono"
                    class="h-20 w-20 rounded-full object-cover">
                <h1 class="mt-5 text-2xl font-bold">Buat akun</h1>
                <p class="mt-1.5 text-sm text-gray-500">Daftar untuk memudahkan proses pemesanan.</p>
            </div>

            {{-- POST ke route register.store, nanti diproses AuthController@register --}}
            <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-4">
                @csrf {{-- wajib, kalau lupa bakal error 419 --}}

                {{-- name attr harus sama dengan yang di-validate di controller (name, email, phone, password) --}}
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama lengkap" autofocus
                        class="input @error('name') input-error @enderror">
                    @error('name')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- email harus unique, kalau udah terdaftar bakal muncul error di sini --}}
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com"
                        class="input @error('email') input-error @enderror">
                    @error('email')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- no HP: angka saja 9-15 digit, juga unique (ga boleh sama orang lain) --}}
                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-semibold">No. WhatsApp</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx"
                        class="input @error('phone') input-error @enderror">
                    @error('phone')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- min 8 karakter, hash-nya otomatis di model User --}}
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold">Password</label>
                    <input id="password" name="password" type="password" placeholder="Minimal 8 karakter"
                        class="input @error('password') input-error @enderror">
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-brand">Daftar</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Masuk</a>
            </p>
        </div>
    </div>
@endsection
