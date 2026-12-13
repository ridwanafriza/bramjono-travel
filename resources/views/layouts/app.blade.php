<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bramjono Transwisata')</title>
    {{-- favicon: ICO multi-ukuran (16/32/48/64) + PNG cadangan untuk layar HiDPI --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" sizes="64x64">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>

<body>

    {{--
        Navbar — markup & class mengikuti public/css/style.css. Bedanya cuma:
        data dari user login asli, dan logout pakai form POST.
    --}}
    <header class="navbar">
        <div class="container nav-inner">
            <a class="brand" href="{{ route('home') }}"><img src="{{ asset('assets/logo-bramjono.png') }}"
                    alt="Bramjono Transwisata" /><span>Bramjono<small>TRANSWISATA</small></span></a>
            {{--
                Tombol Masuk versi mobile: sengaja di LUAR .nav-links (burger)
                supaya kelihatan langsung tanpa buka menu — 1 tap login.
                Hanya untuk guest; saat sudah login ikut tersembunyi (hidden).
                "Daftar" tetap di dalam burger (ruang navbar terbatas).
                Di desktop elemen ini display:none, jadi tampilannya tidak
                berubah — tetap pakai .nav-actions di dalam .nav-links.
            --}}
            <div class="nav-tools">
                <a class="btn btn-primary nav-login" href="{{ route('login') }}" @auth hidden @endauth>Masuk</a>
                <button class="mobile-toggle" onclick="toggleMenu()" aria-label="Buka menu">
                    <i data-lucide="menu"></i>
                </button>
            </div>
            <nav class="nav-links">
                <a class="" href="{{ route('home') }}">Beranda</a>
                <div class="nav-dropdown">
                    <button type="button">Katalog Paket</button>
                    <div class="dropdown-menu">
                        <a href="{{ route('packages.paket-travel') }}">Paket Travel</a>
                        <a href="{{ route('packages.open-trip') }}">Open Trip</a>
                        <a href="{{ route('packages.custom-travel') }}">Custom Travel</a>
                    </div>
                </div>
                <a class="" href="{{ route('about') }}">About</a><a class="" href="{{ route('gallery') }}">Galeri</a><a class=""
                    href="{{ route('home') }}#kontak">Kontak</a>
                <div class="nav-actions" data-auth="out" @auth hidden @endauth>
                    <a class="btn btn-outline" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-primary" href="{{ route('register') }}">Daftar</a>
                </div>
                <div class="nav-user" data-auth="in" @guest hidden @endguest>
                    @auth
                        @if (auth()->user()->isSuperadmin())
                            <a class="nav-panel" data-panel href="{{ route('superadmin.dashboard') }}"><i data-lucide="layout-dashboard"></i>
                                Panel</a>
                        @elseif (auth()->user()->isAdmin())
                            <a class="nav-panel" data-panel href="{{ route('admin.profile.show') }}"><i
                                    data-lucide="layout-dashboard"></i> Panel</a>
                        @endif
                        <a class="nav-profile" href="{{ route('profile') }}">
                            <i data-lucide="circle-user-round"></i>
                            <span data-user="name">{{ auth()->user()->name }}</span>
                        </a>
                        {{-- bell notifikasi in-app (pengingat DP, status pesanan) --}}
                        @include('partials.notification-bell')
                        @if (!auth()->user()->isAdmin() && !auth()->user()->isSuperadmin())
                            <a class="nav-profile" href="{{ route('booking.history') }}">
                                <i data-lucide="clipboard-list"></i>
                                <span>Pesanan Saya</span>
                            </a>
                        @endif
                        {{-- logout pakai modal konfirmasi --}}
                        <form method="POST" action="{{ route('logout') }}" style="display:inline">
                            @csrf
                            <button class="nav-logout" type="submit" title="Keluar" aria-label="Keluar"
                                data-modal-open="modal-confirm"
                                data-confirm="Yakin ingin keluar dari akun kamu?"
                                data-confirm-label="Ya, Keluar">
                                <i data-lucide="log-out"></i>
                            </button>
                        </form>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    @include('partials.toast')

    {{-- modal konfirmasi global --}}
    @include('partials.confirm-modal')

    @php
        $waNomor = preg_replace('/\D+/', '', (string) config('transwisata.whatsapp_admin'));
        $waPesan = rawurlencode('Halo Bramjono Transwisata, saya ingin konsultasi tentang paket travel.');
    @endphp

    <footer class="footer">
      <div class="container footer-grid">
        <div>
          <img
            src="{{ asset('assets/logo-bramjono.png') }}"
            alt="Bramjono"
            style="
              width: 150px;
              height: auto;
              background: #fff;
              border-radius: 10px;
              padding: 7px;
              margin-bottom: 12px;
            "
          />
          <p>
            Teman perjalanan untuk Paket Travel, Open Trip, Custom Travel (Custom Trip & Carter), dan sewa kendaraan wisata.
          </p>
        </div>
        <div>
          <h4>Layanan</h4>
          <a href="{{ route('packages.index') }}">Katalog Paket</a>
          <a href="{{ route('packages.paket-travel') }}">Paket Travel</a>
          <a href="{{ route('packages.open-trip') }}">Open Trip</a>
          <a href="{{ route('packages.custom-travel') }}">Custom Travel</a>
        </div>
        <div>
          <h4>Informasi</h4>
          <a href="{{ route('about') }}">Tentang Kami</a>
          <a href="{{ route('gallery') }}">Galeri & Dokumentasi</a>
          <a href="{{ route('booking.history') }}">Pesanan Saya</a>
        </div>
        <div id="kontak">
          <h4>Kontak</h4>
          <a class="footer-icon-link" href="https://maps.app.goo.gl/9kyuavsUnLQJFdPbA" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7m0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5Z"/></svg>
            Desa Sumberejo Rt 17 Rw 4 Maospati Magetan
          </a>
          <a class="footer-icon-link" href="https://wa.me/{{ $waNomor }}?text={{ $waPesan }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
            +62 858-5036-9765
          </a>
          <a class="footer-icon-link" href="https://www.instagram.com/cvbramjonotranswisata/" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3Z"/></svg>
            @cvbramjonotranswisata
          </a>
          <a class="footer-icon-link" href="mailto:bramjono.transwisata@gmail.com">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2m0 4-8 5-8-5V6l8 5 8-5v2Z"/></svg>
            bramjono.transwisata@gmail.com
          </a>
        </div>
      </div>
      <div class="container footer-bottom">
        © {{ date('Y') }} Bramjono Transwisata. Travel & transportasi wisata.
      </div>
    </footer>

    {{-- Tombol konsultasi WhatsApp — tampil di semua halaman publik. --}}
    <a class="wa-fab" href="https://wa.me/{{ $waNomor }}?text={{ $waPesan }}" target="_blank" rel="noopener"
        aria-label="Konsultasi via WhatsApp">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path
                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
        </svg>
    </a>

    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/password-toggle.js') }}"></script>
    <script src="{{ asset('js/modal.js') }}"></script>
    <script>
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    </script>
</body>

</html>
