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
                <a class="" href="{{ route('packages.index') }}">Layanan</a>
                <div class="nav-dropdown">
                    <button type="button">Kategori Paket</button>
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
                        <form method="POST" action="{{ route('logout') }}" style="display:inline">
                            @csrf
                            <button class="nav-logout" type="submit" title="Keluar" aria-label="Keluar">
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

    {{-- toast notifikasi sukses (login/register/logout) dari query ?status=... --}}
    @php
        $toastMap = [
            'login_success' => ['type' => 'success', 'message' => 'Berhasil masuk! Selamat datang kembali.'],
            'register_success' => ['type' => 'success', 'message' => 'Pendaftaran berhasil! Kamu sudah otomatis masuk.'],
            'logout_success' => ['type' => 'info', 'message' => 'Kamu sudah keluar. Sampai jumpa!'],
            'reset_success' => ['type' => 'success', 'message' => 'Password berhasil diganti! Silakan masuk dengan password baru.'],
        ];
        $toast = $toastMap[request()->query('status')] ?? null;
    @endphp
    @if ($toast)
        <div id="app-toast"
            class="fixed right-4 top-4 z-50 flex max-w-sm items-start gap-3 rounded-xl border border-gray-100 bg-white px-4 py-3 shadow-lg"
            data-type="{{ $toast['type'] }}">
            <span
                class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $toast['type'] === 'success' ? 'bg-green-100 text-green-600' : 'bg-blue-100 text-blue-600' }}">
                <svg viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5">
                    @if ($toast['type'] === 'success')
                        <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.3 3.3 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd" />
                    @else
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v.5a.75.75 0 001.5 0v-.5zM10 9a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 9z" clip-rule="evenodd" />
                    @endif
                </svg>
            </span>
            <p class="text-sm font-medium text-ink">{{ $toast['message'] }}</p>
            <button type="button" onclick="document.getElementById('app-toast').remove()" class="text-gray-400 hover:text-gray-600" aria-label="Tutup">
                <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" /></svg>
            </button>
        </div>
        <script>
            (function () {
                var toast = document.getElementById('app-toast');
                setTimeout(function () { if (toast) toast.remove(); }, 4000);
                // bersihkan query status biar refresh tidak menampilkan toast lagi
                var url = new URL(window.location);
                url.searchParams.delete('status');
                window.history.replaceState({}, '', url);
            })();
        </script>
    @endif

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
          <a href="/history.html">Pesanan Saya</a>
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
    <script>
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    </script>
</body>

</html>
