<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bramjono Transwisata')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">

    {{-- navbar --}}
    <header class="border-b border-gray-100 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="/index.html" class="flex items-center gap-2.5">
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono Transwisata"
                    class="h-10 w-10 rounded-full object-cover">
                <span class="leading-tight">
                    <span class="block text-lg font-bold">Bramjono</span>
                    <span class="block text-[10px] font-semibold tracking-widest text-brand-600">TRANSWISATA</span>
                </span>
            </a>

            {{-- hamburger, cuma muncul di layar kecil --}}
            <button type="button" data-nav-toggle class="rounded-md p-2 text-ink hover:bg-gray-100 md:hidden"
                aria-label="Buka menu">
                <i data-lucide="menu" class="h-6 w-6"></i>
            </button>

            <nav data-nav-menu class="hidden flex-col gap-5 text-sm font-medium md:flex md:flex-row md:items-center">
                <a href="/index.html" class="hover:text-brand-600">Beranda</a>

                {{-- dropdown layanan --}}
                <div class="group relative">
                    <button type="button" class="inline-flex items-center gap-1 hover:text-brand-600">
                        Layanan
                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                    </button>
                    <div
                        class="invisible absolute left-0 top-full z-10 mt-2 w-40 rounded-lg border border-gray-100 bg-white py-1 opacity-0 shadow-sm transition group-hover:visible group-hover:opacity-100">
                        <a href="/packages.html" class="block px-4 py-2 hover:bg-gray-50 hover:text-brand-600">Open Trip</a>
                        <a href="/custom.html" class="block px-4 py-2 hover:bg-gray-50 hover:text-brand-600">Custom Trip</a>
                        <a href="/rental.html" class="block px-4 py-2 hover:bg-gray-50 hover:text-brand-600">Sewa Travel</a>
                    </div>
                </div>

                <a href="/about.html" class="hover:text-brand-600">About</a>
                <a href="/gallery.html" class="hover:text-brand-600">Galeri</a>
                <a href="/index.html#kontak" class="hover:text-brand-600">Kontak</a>

                @auth
                    {{-- chip profil: icon + nama, klik ke halaman profil --}}
                    <a href="/profile.html"
                        class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5 hover:bg-gray-50">
                        <i data-lucide="circle-user-round" class="h-5 w-5 text-brand-500"></i>
                        <span class="max-w-[140px] truncate font-semibold">{{ auth()->user()->name }}</span>
                    </a>

                    {{-- logout: form POST biasa --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" aria-label="Keluar"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 bg-white text-red-500 hover:bg-red-50">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                        </button>
                    </form>
                @else
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('login') }}" class="btn-outline">Masuk</a>
                        <a href="{{ route('register') }}" class="btn-brand-nav">Daftar</a>
                    </div>
                @endauth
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
