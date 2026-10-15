<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- @yield('title') = ambil judul dari halaman anak (@section('title', ...)) --}}
    <title>@yield('title', 'Bramjono Transwisata')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

{{-- bg-paper & text-ink = warna dari @theme di app.css --}}
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">

    {{-- ==================== NAVBAR ==================== --}}
    <header class="border-b border-gray-100 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            {{-- brand: logo + nama, link ke beranda --}}
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono Transwisata"
                    class="h-10 w-10 rounded-full object-cover">
                <span class="leading-tight">
                    <span class="block text-lg font-bold">Bramjono</span>
                    <span class="block text-[10px] font-semibold tracking-widest text-brand-600">TRANSWISATA</span>
                </span>
            </a>

            {{-- tombol hamburger, cuma muncul di layar kecil (md:hidden) --}}
            {{-- diklik → app.js toggle class 'hidden' di nav menu --}}
            <button type="button" data-nav-toggle class="rounded-md p-2 text-ink hover:bg-gray-100 md:hidden"
                aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            <nav data-nav-menu class="hidden flex-col gap-5 text-sm font-medium md:flex md:flex-row md:items-center">
                <a href="{{ url('/') }}" class="hover:text-brand-600">Beranda</a>

                {{-- dropdown Layanan: muncul pas di-hover (group-hover di Tailwind) --}}
                <div class="group relative">
                    <button type="button" class="inline-flex items-center gap-1 hover:text-brand-600">
                        Layanan
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>
                    <div
                        class="invisible absolute left-0 top-full z-10 mt-2 w-40 rounded-lg border border-gray-100 bg-white py-1 opacity-0 shadow-sm transition group-hover:visible group-hover:opacity-100">
                        {{-- TODO: halaman ini belum ada, href masih '#' --}}
                        <a href="#" class="block px-4 py-2 hover:bg-gray-50 hover:text-brand-600">Open Trip</a>
                        <a href="#" class="block px-4 py-2 hover:bg-gray-50 hover:text-brand-600">Custom Trip</a>
                        <a href="#" class="block px-4 py-2 hover:bg-gray-50 hover:text-brand-600">Sewa Travel</a>
                    </div>
                </div>

                {{-- TODO: halaman About/Galeri/Kontak belum dibuat --}}
                <a href="#" class="hover:text-brand-600">About</a>
                <a href="#" class="hover:text-brand-600">Galeri</a>
                <a href="#" class="hover:text-brand-600">Kontak</a>

                {{-- @auth = kalau user sudah login, tampilin Dashboard. @else = tampilin Masuk/Daftar --}}
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-outline">Dashboard</a>
                @else
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('login') }}" class="btn-outline">Masuk</a>
                        <a href="{{ route('register') }}" class="btn-brand-nav">Daftar</a>
                    </div>
                @endauth
            </nav>
        </div>
    </header>

    {{-- ==================== KONTEN HALAMAN ==================== --}}
    {{-- @yield('content') = slot yang diisi sama halaman anak (@section('content')) --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- ==================== FOOTER ==================== --}}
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
                    <a href="#" class="hover:text-brand-600">Open Trip</a>
                    <a href="#" class="hover:text-brand-600">Custom Trip</a>
                    <a href="#" class="hover:text-brand-600">Sewa Travel</a>
                </div>
            </div>
            <div>
                <h4 class="text-sm font-semibold">Informasi</h4>
                <div class="mt-3 flex flex-col gap-2 text-sm text-gray-500">
                    <a href="#" class="hover:text-brand-600">Tentang Kami</a>
                    <a href="#" class="hover:text-brand-600">Galeri & Dokumentasi</a>
                    <a href="#" class="hover:text-brand-600">Pesanan Saya</a>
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
        {{-- date('Y') = otomatis ambil tahun sekarang --}}
        <div class="border-t border-gray-100 py-5 text-center text-sm text-gray-500">
            &copy; {{ date('Y') }} Bramjono Transwisata. Travel & transportasi wisata.
        </div>
    </footer>
</body>

</html>