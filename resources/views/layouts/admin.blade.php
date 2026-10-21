{{--
    Kerangka halaman panel admin (superadmin & admin) — pengganti kerangka
    statis di public/superadmin.html & public/admin.html.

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
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @php
        // route halaman profil menyesuaikan role (dipakai topbar & sidebar)
        $profileRoute = auth()->user()->isSuperadmin() ? 'superadmin.profile.show' : 'admin.profile.show';
    @endphp

    <div class="admin-shell">
        @include('partials.admin-sidebar')

        <main class="admin-main">
            <header class="admin-top">
                <div style="display: flex; align-items: center; gap: 12px">
                    <button type="button" class="btn btn-outline admin-menu-btn" style="padding: 8px 10px"
                        onclick="toggleSidebar()" aria-label="Buka menu">
                        <i data-lucide="menu"></i>
                    </button>
                    <h1>@yield('heading', 'Panel Admin')</h1>
                </div>
                <div class="admin-user">
                    <a href="{{ route($profileRoute) }}" class="hover:opacity-80"
                        title="Halaman profil saya">{{ auth()->user()->name }}</a>
                    <a href="{{ route($profileRoute) }}" class="admin-avatar"
                        title="Halaman profil saya">{{ auth()->user()->initials() }}</a>

                    {{-- logout: form POST biasa (bukan JS fetch) --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" aria-label="Keluar"
                            class="btn btn-outline" style="padding: 8px 12px">
                            <i data-lucide="log-out"></i>
                        </button>
                    </form>
                </div>
            </header>

            <div class="admin-content">
                {{-- pesan flash dari controller (->with('success', ...) / ->with('error', ...)) --}}
                @if (session('success'))
                    <div class="alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="form-error">{{ session('error') }}</div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    {{-- lucide lokal (sama dengan halaman statis); toggleSidebar kecil di bawah
         menggantikan public/js/app.js yang isinya banyak script halaman statis --}}
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script>
        function toggleSidebar() {
            var side = document.querySelector('.sidebar');
            if (side) side.classList.toggle('open');
        }
        lucide.createIcons();
    </script>
</body>

</html>
