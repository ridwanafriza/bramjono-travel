<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bramjono Transwisata')</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>

<body>

    {{--
        Navbar — markup & class SAMA PERSIS dengan halaman beranda
        (public/index.html + public/css/style.css). Bedanya cuma:
        data dari user login asli, dan logout pakai form POST.
    --}}
    <header class="navbar">
        <div class="container nav-inner">
            <a class="brand" href="{{ route('home') }}"><img src="{{ asset('assets/logo-bramjono.png') }}"
                    alt="Bramjono Transwisata" /><span>Bramjono<small>TRANSWISATA</small></span></a>
            <button class="mobile-toggle" onclick="toggleMenu()" aria-label="Buka menu">
                <i data-lucide="menu"></i>
            </button>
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
                <a class="" href="/about.html">About</a><a class="" href="/gallery.html">Galeri</a><a class=""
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
          <a href="/about.html">Tentang Kami</a>
          <a href="/gallery.html">Galeri & Dokumentasi</a>
          <a href="{{ route('booking.history') }}">Pesanan Saya</a>
        </div>
        <div id="kontak">
          <h4>Kontak</h4>
          <a href="#">Jl. Raya Magetan No. 123</a>
          <a href="tel:082112345678">0821 1234 5678</a>
          <a href="mailto:bramjono.transwisata@gmail.com">bramjono.transwisata@gmail.com</a>
        </div>
      </div>
      <div class="container footer-bottom">
        © {{ date('Y') }} Bramjono Transwisata. Travel & transportasi wisata.
      </div>
    </footer>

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
