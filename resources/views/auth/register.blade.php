@extends('layouts.app')

@section('title', 'Daftar - Bramjono Transwisata')

@section('content')
    <section class="section">
        <div class="container">
            <div class="form-layout" style="justify-content: center">
                <div class="form-card" style="width: min(460px, 100%); margin: 0 auto">
            {{-- logo + judul --}}
            <div class="flex flex-col items-center text-center">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono"
                    class="h-16 w-auto">
                <h1 class="mt-4" style="font-size: 28px">Buat akun</h1>
                <p class="muted">Daftar untuk memudahkan proses pemesanan.</p>
            </div>

            {{-- form register, POST ke route register.store --}}
            <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-4" data-loading-form>
                @csrf

                {{-- name attr harus sama dengan yang di-validate di controller --}}
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama lengkap"
                        required maxlength="150" autofocus
                        class="input @error('name') input-error @enderror">
                    @error('name')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- email unique --}}
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com"
                        required maxlength="150"
                        class="input @error('email') input-error @enderror">
                    @error('email')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- no HP: angka 9-15 digit, unique --}}
                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-semibold">No. WhatsApp</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx"
                        required inputmode="numeric" pattern="[0-9]{9,15}"
                        title="Hanya angka, 9-15 digit"
                        class="input @error('phone') input-error @enderror">
                    @error('phone')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- min 8 karakter --}}
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold">Password</label>
                    <input id="password" name="password" type="password" placeholder="Minimal 8 karakter"
                        required minlength="8"
                        class="input @error('password') input-error @enderror">
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- konfirmasi password: harus sama dengan password di atas --}}
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold">Ulangi Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                        placeholder="Ketik ulang password" required minlength="8"
                        class="input @error('password_confirmation') input-error @enderror">
                    @error('password_confirmation')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%" data-loading-label="Mendaftar...">Daftar</button>
            </form>

            <p class="mt-6 text-center muted">
                Sudah punya akun?
                <a href="{{ route('login') }}">Masuk</a>
            </p>
                </div>
            </div>
        </div>
    </section>
@endsection
