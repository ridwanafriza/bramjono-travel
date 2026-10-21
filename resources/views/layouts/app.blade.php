<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bramjono Transwisata')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">

    {{--
        Navbar — markup & class SAMA PERSIS dengan halaman beranda
        (public/index.html + public/css/style.css). Bedanya cuma:
        data dari user login asli, dan logout pakai form POST.
    --}}
    <header class="navbar">
        <div class="container nav-inner">
            <a class="brand" href="/index.html"><img src="{{ asset('assets/logo-bramjono.png') }}"
                    alt="Bramjono Transwisata" /><span>Bramjono<small>TRANSWISATA</small></span></a>
            <button class="mobile-toggle" onclick="toggleMenu()" aria-label="Buka menu">
                <i data-lucide="menu"></i>
            </button>
            <nav class="nav-links">
                <a class="" href="/index.html">Beranda</a>
                <div class="nav-dropdown">
                    <button type="button">Layanan</button>
                    <div class="dropdown-menu">
                        <a href="/packages.html">Open Trip</a><a href="/custom.html">Custom Trip</a><a
                            href="/rental.html">Sewa Travel</a>
                    </div>
                </div>
                <a class="" href="/about.html">About</a><a class="" href="/gallery.html">Galeri</a><a class=""
                    href="/index.html#kontak">Kontak</a>
                <div class="nav-actions" data-auth="out" @auth hidden @endauth>
                    <a class="btn btn-outline" href="{{ route('login') }}">Masuk</a><a class="btn btn-primary"
                        href="{{ route('register') }}">Daftar</a>
                </div>
                <div class="nav-user" data-auth="in" @guest hidden @endguest>
                    @auth
                        @if (auth()->user()->isSuperadmin())
                            <a class="nav-panel" data-panel href="/superadmin"><i data-lucide="layout-dashboard"></i>
                                Panel</a>
                        @elseif (auth()->user()->isAdmin())
                            <a class="nav-panel" data-panel href="/administrator/profile"><i
                                    data-lucide="layout-dashboard"></i> Panel</a>
                        @endif
                        <a class="nav-profile" href="{{ route('profile') }}">
                            <i data-lucide="circle-user-round"></i>
                            <span data-user="name">{{ auth()->user()->name }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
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

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-gray-100 bg-white">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono Transwisata"
                    class="h-14 w-14 rounded-lg object-cover">
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-gray-500">
                    Teman perjalanan untuk open trip, custom trip, dan sewa kendaraan wisata.
                </p>
            </div>
            <div>
                <h4 class="text-sm font-semibold">Layanan</h4>
                <div class="mt-3 flex flex-col gap-2 text-sm text-gray-500">
                    <a href="/packages.html" class="hover:text-brand-600">Open Trip</a>
                    <a href="/custom.html" class="hover:text-brand-600">Custom Trip</a>
                    <a href="/rental.html" class="hover:text-brand-600">Sewa Travel</a>
                </div>
            </div>
            <div>
                <h4 class="text-sm font-semibold">Informasi</h4>
                <div class="mt-3 flex flex-col gap-2 text-sm text-gray-500">
                    <a href="/about.html" class="hover:text-brand-600">Tentang Kami</a>
                    <a href="/gallery.html" class="hover:text-brand-600">Galeri & Dokumentasi</a>
                    <a href="/history.html" class="hover:text-brand-600">Pesanan Saya</a>
                </div>
            </div>
            <div>
                <h4 class="text-sm font-semibold">Kontak</h4>
                <div class="mt-3 flex flex-col gap-2 text-sm text-gray-500">
                    <span>Jl. Raya Magetan No. 123</span>
                    <a href="tel:082112345678" class="hover:text-brand-600">0821 1234 5678</a>
                    <a href="mailto:bramjono.transwisata@gmail.com"
                        class="hover:text-brand-600">bramjono.transwisata@gmail.com</a>
                </div>
            </div>
        </div>
        <div class="border-t border-gray-100 py-5 text-center text-sm text-gray-500">
            &copy; {{ date('Y') }} Bramjono Transwisata. Travel & transportasi wisata.
        </div>
    </footer>

    {{-- lucide lokal (hasil npm install lucide), sama dengan halaman statis --}}
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script>
        lucide.createIcons();
    </script>
</body>

</html>
