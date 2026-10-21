@extends('layouts.app')

@section('title', 'Lupa Password - Bramjono Transwisata')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-2xl border border-gray-100 bg-white p-8 shadow-sm">
            {{-- logo + judul --}}
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono"
                    class="h-20 w-20 rounded-full object-cover">
                <h1 class="mt-5 text-2xl font-bold">Lupa password?</h1>
                <p class="mt-1.5 text-sm text-gray-500">
                    Masukkan email akun kamu. Kami akan kirimkan tautan untuk mengganti password.
                </p>
            </div>

            {{-- pesan sukses (flash 'status') --}}
            @if (session('status') === 'reset_link_sent')
                <div class="mt-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">
                    Tautan reset password sudah dikirim ke email kamu. Cek inbox (atau folder spam).
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-4" data-loading-form>
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                        placeholder="nama@email.com" required autofocus
                        class="input @error('email') input-error @enderror">
                    @error('email')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-brand" data-loading-label="Mengirim...">Kirim Tautan Reset</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500">
                Ingat password lagi?
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Kembali ke login</a>
            </p>
        </div>
    </div>
@endsection
