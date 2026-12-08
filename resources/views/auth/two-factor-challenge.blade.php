@extends('layouts.app')

@section('title', 'Verifikasi Dua Faktor - Bramjono Transwisata')

@section('content')
    <section class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono">
            </div>

            <h1>Masukkan kode verifikasi</h1>
            <p>
                Akun ini dilindungi dua faktor. Buka aplikasi autentikator
                (Google Authenticator, Authy, dll) lalu ketik kode 6 digitnya.
            </p>

            {{-- Error dari middleware RequireTwoFactor (kunci "message"),
                 plus error validasi biasa kalau field-nya kosong/non-angka --}}
            @if ($errors->any())
                <div class="form-error" style="margin-bottom: 14px">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.authenticate') }}" data-loading-form>
                @csrf

                <label for="one_time_password">
                    Kode Verifikasi
                    <input
                        id="one_time_password"
                        name="one_time_password"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="000000"
                        required
                        autofocus
                        autocomplete="one-time-code"
                        class="@error('one_time_password') input-error @enderror"
                    >
                    <small class="field-hint">Kode berganti setiap 30 detik.</small>
                    @error('one_time_password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <button type="submit" class="btn btn-primary" style="width: 100%"
                    data-loading-label="Memeriksa...">Verifikasi</button>
            </form>

            {{-- Tombol keluar sudah tersedia di navbar (layouts.app), jadi user
                 yang kehilangan akses autentikator tetap bisa logout dan
                 meminta superadmin menyetel ulang 2FA-nya. --}}
            <p class="auth-footer">
                Kode tidak muncul atau ponsel hilang? Keluar dulu, lalu minta
                superadmin menyetel ulang dua faktor akunmu.
            </p>
        </div>
    </section>
@endsection
