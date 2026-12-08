{{--
    Kartu "Verifikasi Dua Faktor" di halaman profil admin & superadmin.

    Sengaja cuma menampilkan status + tautan: aktivasi/pemindaian QR dan
    penonaktifan ada di halaman sendiri (route two-factor.show) supaya
    secret tidak pernah lewat halaman profil yang isinya banyak form lain.
--}}
<section class="form-card">
    <h2>Verifikasi Dua Faktor</h2>
    <p class="muted">
        Lapisan kedua saat login: selain password, kamu perlu kode 6 digit dari
        aplikasi autentikator di ponsel.
    </p>

    <p>
        @if (auth()->user()->hasTwoFactorEnabled())
            <span class="badge green">Aktif</span>
        @else
            <span class="badge" style="background: #f3f4f6; color: #4b5563">Nonaktif</span>
        @endif
    </p>

    <p class="muted" style="font-size: 13.5px">
        @if (auth()->user()->hasTwoFactorEnabled())
            Akun ini sudah dilindungi dua faktor.
        @else
            Akun ini belum dilindungi dua faktor.
        @endif
    </p>

    <a class="btn btn-outline" href="{{ route('two-factor.show') }}">
        {{ auth()->user()->hasTwoFactorEnabled() ? 'Kelola Dua Faktor' : 'Aktifkan Dua Faktor' }}
    </a>
</section>
