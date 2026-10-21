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

        // loading state: disable tombol submit saat form dikirim (cegah double-click)
        document.querySelectorAll('form[data-loading-form]').forEach(function (form) {
            form.addEventListener('submit', function () {
                var button = form.querySelector('button[type="submit"]');
                if (button && !button.disabled) {
                    button.disabled = true;
                    button.dataset.label = button.textContent;
                    button.textContent = button.dataset.loadingLabel || 'Memproses...';
                }
            });
        });
    </script>
</body>

</html>
