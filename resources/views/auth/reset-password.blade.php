@extends('layouts.app')

@section('title', 'Ganti Password - Bramjono Transwisata')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-2xl border border-gray-100 bg-white p-8 shadow-sm">
            {{-- logo + judul --}}
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono"
                    class="h-20 w-20 rounded-full object-cover">
                <h1 class="mt-5 text-2xl font-bold">Ganti password</h1>
                <p class="mt-1.5 text-sm text-gray-500">
                    Masukkan password baru untuk akun kamu.
                </p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-4" data-loading-form>
                @csrf

                {{-- token dari tautan reset (tersembunyi) --}}
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}"
                        placeholder="nama@email.com" required
                        class="input @error('email') input-error @enderror">
                    @error('email')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold">Password Baru</label>
                    <input id="password" name="password" type="password" placeholder="Minimal 8 karakter"
                        required minlength="8"
                        class="input @error('password') input-error @enderror">
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold">Ulangi Password Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                        placeholder="Ketik ulang password baru" required minlength="8"
                        class="input @error('password_confirmation') input-error @enderror">
                    @error('password_confirmation')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-brand" data-loading-label="Menyimpan...">Simpan Password Baru</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500">
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Kembali ke login</a>
            </p>
        </div>
    </div>
@endsection
