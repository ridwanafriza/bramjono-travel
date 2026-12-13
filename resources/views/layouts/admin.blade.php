{{--
    Kerangka halaman panel admin (superadmin & admin) — pengganti kerangka halaman statis.
    Dipakai bersama oleh semua view panel (resources/views/admin & superadmin).

    Tampilan pakai public/css/style.css (class .admin-shell, .sidebar, dll)
    supaya identik dengan halaman statis — tidak perlu npm run build.
    Data di topbar & sidebar diambil dari user yang sedang login asli.
--}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel Admin - Bramjono Transwisata')</title>
    {{-- favicon: ICO multi-ukuran (16/32/48/64) + PNG cadangan untuk layar HiDPI --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" sizes="64x64">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @php
        // route halaman profil menyesuaikan role (dipakai topbar & sidebar)
        $profileRoute = auth()->user()->isSuperadmin() ? 'superadmin.profile.show' : 'admin.profile.show';
    @endphp

    <div class="admin-shell">
        @include('partials.admin-sidebar')

        {{-- overlay gelap di belakang sidebar off-canvas (hanya tampil <=980px);
             klik untuk menutup sidebar — lihat toggleSidebar() di bawah --}}
        <div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>

        <main class="admin-main">
            <header class="admin-top">
                <div style="display: flex; align-items: center; gap: 12px">
                    <button type="button" class="btn btn-outline admin-menu-btn" style="padding: 8px 10px"
                        onclick="toggleSidebar()" aria-label="Buka menu">
                        <i data-lucide="menu"></i>
                    </button>
                    <h1>@yield('heading', 'Panel Admin')</h1>
                </div>
                <div class="admin-top-right">
                    {{-- bell notifikasi in-app (pengingat DP, booking hangus) --}}
                    @include('partials.notification-bell')

                    {{-- jam + tanggal hari ini, disegarkan tiap detik oleh js/clock.js --}}
                    <div class="admin-clock" aria-label="Tanggal dan jam sekarang">
                        <i data-lucide="calendar-days"></i>
                        <span data-clock-date>{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
                        <span class="clock-divider" aria-hidden="true"></span>
                        <i data-lucide="clock"></i>
                        <span class="clock-time" data-clock-time>{{ now()->format('H:i:s') }}</span>
                    </div>

                    <div class="admin-user">
                        <a href="{{ route($profileRoute) }}"
                            title="Halaman profil saya">{{ auth()->user()->name }}</a>
                        <a href="{{ route($profileRoute) }}" class="admin-avatar"
                            title="Halaman profil saya">{{ auth()->user()->initials() }}</a>

                        {{-- logout: form POST biasa, konfirmasi lewat modal global --}}
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" title="Keluar" aria-label="Keluar"
                                class="btn btn-outline" style="padding: 8px 12px"
                                data-modal-open="modal-confirm"
                                data-confirm="Yakin ingin keluar dari akun kamu?"
                                data-confirm-label="Ya, Keluar">
                                <i data-lucide="log-out"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <div class="admin-content">
                @include('partials.toast')

                @yield('content')
            </div>
        </main>
    </div>

    {{-- modal konfirmasi global (hapus, logout) --}}
    @include('partials.confirm-modal')

    {{-- lucide lokal (sama dengan halaman statis); toggleSidebar kecil di bawah
         menggantikan public/js/app.js yang isinya banyak script halaman statis --}}
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script src="{{ asset('js/password-toggle.js') }}"></script>
    <script src="{{ asset('js/modal.js') }}"></script>
    <script src="{{ asset('js/foto-preview.js') }}"></script>
    <script src="{{ asset('js/clock.js') }}"></script>
    <script>
        function toggleSidebar() {
            var side = document.querySelector('.sidebar');
            if (!side) return;
            var open = side.classList.toggle('open');
            // overlay gelap di belakang sidebar (mobile) ikut disetel;
            // hanya tampil lewat media query <=980px, jadi aman di desktop
            var overlay = document.querySelector('.sidebar-overlay');
            if (overlay) overlay.classList.toggle('show', open);
        }
        lucide.createIcons();
    </script>
</body>

</html>
