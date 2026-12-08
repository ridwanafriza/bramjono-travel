@extends('layouts.admin')

@section('title', 'Verifikasi Dua Faktor - Panel Bramjono')
@section('heading', 'Verifikasi Dua Faktor')

{{--
    Halaman atur 2FA (admin & superadmin).

    Dua keadaan:
    - BELUM aktif: tampilkan QR + kode manual, lalu minta kode 6 digit untuk
      membuktikan autentikatornya benar-benar terbaca sebelum secret dikunci
      ke database (lihat TwoFactorController::store).
    - SUDAH aktif: tampilkan status + form penonaktifan (butuh password).

    $qrCode berupa SVG mentah dari pragmarx/google2fa-qrcode — aman dipakai
    dengan {!! !!} karena isinya path geometri QR, bukan teks bebas.
--}}
@section('content')
    <div class="admin-grid">
        <section class="form-card">
            <h2>Status</h2>

            @if ($enabled)
                <p class="muted">
                    Dua faktor <strong>aktif</strong> untuk akun ini. Setiap kali
                    kamu login dari perangkat baru, akan diminta kode 6 digit dari
                    aplikasi autentikator.
                </p>
            @else
                <p class="muted">
                    Dua faktor belum aktif. Aktifkan supaya akun tetap aman walau
                    password sudah diketahui orang lain.
                </p>
            @endif

            <p>
                @if ($enabled)
                    <span class="badge green">Aktif</span>
                @else
                    <span class="badge" style="background: #f3f4f6; color: #4b5563">Nonaktif</span>
                @endif
            </p>

            @if ($enabled)
                <hr style="border: 0; border-top: 1px solid #e5e7eb; margin: 18px 0">

                <h2>Matikan Dua Faktor</h2>
                <p class="muted">
                    Masukkan password untuk menonaktifkan. Setelah dimatikan,
                    kamu tidak akan diminta kode lagi saat login.
                </p>

                <form method="POST" action="{{ route('two-factor.destroy') }}" data-loading-form>
                    @csrf
                    @method('DELETE')

                    <div class="form-grid">
                        <label class="full">
                            Password
                            <span class="field-wrap">
                                <input name="password" type="password" autocomplete="current-password" required
                                    placeholder="Password kamu sekarang">
                                <button type="button" class="pw-toggle" data-pw-toggle
                                    aria-label="Tampilkan password" title="Tampilkan password">
                                    <i data-lucide="eye"></i>
                                </button>
                            </span>
                            @error('password')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </label>
                    </div>

                    <button type="submit" class="btn btn-outline"
                        data-modal-open="modal-confirm"
                        data-confirm="Matikan verifikasi dua faktor? Akun jadi hanya dilindungi password."
                        data-confirm-label="Ya, Matikan">
                        Matikan Dua Faktor
                    </button>
                </form>
            @endif
        </section>

        @unless ($enabled)
            <section class="form-card">
                <h2>1. Pindai QR Code</h2>
                <p class="muted">
                    Buka Google Authenticator, Authy, atau aplikasi autentikator
                    lainnya, lalu pindai gambar di bawah ini.
                </p>

                @if ($qrCode)
                    <div class="two-factor-qr">{!! $qrCode !!}</div>
                @else
                    {{-- generator QR bermasalah -> fallback kode manual tetap jalan --}}
                    <p class="muted">Gambar QR tidak dapat ditampilkan. Gunakan kode manual di bawah.</p>
                @endif

                <label>
                    Atau ketik kode manualnya
                    <input type="text" readonly value="{{ $manualKey }}"
                        onclick="this.select()"
                        style="font-family: monospace; letter-spacing: 1px; text-transform: uppercase">
                    <small class="field-hint">Simpan kode ini di tempat aman — dipakai kalau ponsel hilang.</small>
                </label>

                <h2 style="margin-top: 22px">2. Masukkan Kode</h2>
                <p class="muted">
                    Ketik kode 6 digit yang sedang tampil di aplikasi untuk
                    membuktikan scan-nya berhasil.
                </p>

                <form method="POST" action="{{ route('two-factor.store') }}" data-loading-form>
                    @csrf

                    <div class="form-grid">
                        <label class="full">
                            Kode Verifikasi
                            <input name="one_time_password" type="text" inputmode="numeric"
                                pattern="[0-9]{6}" maxlength="6" placeholder="000000" required
                                autocomplete="one-time-code"
                                class="@error('one_time_password') input-error @enderror">
                            <small class="field-hint">Kode berganti setiap 30 detik.</small>
                            @error('one_time_password')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary"
                        data-loading-label="Mengaktifkan...">Aktifkan Dua Faktor</button>
                </form>
            </section>
        @endunless
    </div>
@endsection
