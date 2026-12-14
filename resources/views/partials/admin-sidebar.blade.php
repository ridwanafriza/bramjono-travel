{{--
    Sidebar panel admin (dipakai layouts.admin).

    - Link "Pengguna" hanya muncul untuk superadmin (aturan keputusan #4 di PROFIL.md).
    - Route profil menyesuaikan role: superadmin -> superadmin.profile.show,
    administrator -> admin.profile.show.
    - Menu operasional (paket, jadwal, kendaraan) sudah route Blade dinamis;
    modul "Sewa Travel" (masih HTML statis di public/) sudah dihapus.
--}}
@php
    $me = auth()->user();
    $panelLabel = $me->isSuperadmin() ? 'SUPERADMIN' : 'ADMIN';
@endphp

<aside class="sidebar">
    <div class="side-brand">
        <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono">
        <div><strong>Bramjono</strong><small>{{ $panelLabel }}</small></div>
    </div>

    <div class="side-label">Utama</div>
    @if ($me->isSuperadmin() && Route::has('superadmin.dashboard'))
        <a class="side-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}"
            href="{{ route('superadmin.dashboard') }}">
            <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
        </a>
    @else
        {{-- dashboard administrator: ringkasan modul (route admin.dashboard) --}}
        <a class="side-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
            href="{{ route('admin.dashboard') }}">
            <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
        </a>
    @endif

    <div class="side-label">Operasional</div>
    <a class="side-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}"
        href="{{ route('admin.packages.index') }}">
        <i data-lucide="map"></i><span>Paket Wisata</span>
    </a>
    <a class="side-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}"
        href="{{ route('admin.schedules.index') }}">
        <i data-lucide="calendar-days"></i><span>Jadwal</span>
    </a>
    {{-- data kendaraan: tabel mandiri ms_vehicles (relasi vehicle_id) --}}
    <a class="side-link {{ request()->routeIs('admin.vehicles.*') ? 'active' : '' }}"
        href="{{ route('admin.vehicles.index') }}">
        <i data-lucide="car-front"></i><span>Kendaraan</span>
    </a>

    {{-- Konten website (About & Galeri) hanya untuk superadmin — route-nya
         juga memakai role:superadmin sehingga administrator mendapat 403. --}}
    @if ($me->isSuperadmin())
        <div class="side-label">Konten Website</div>
        <a class="side-link {{ request()->routeIs('admin.about.*') ? 'active' : '' }}"
            href="{{ route('admin.about.index') }}">
            <i data-lucide="info"></i><span>About</span>
        </a>
        <a class="side-link {{ request()->routeIs('admin.gallery.*') ? 'active' : '' }}"
            href="{{ route('admin.gallery.index') }}">
            <i data-lucide="images"></i><span>Galeri</span>
        </a>
    @endif

    <div class="side-label">Transaksi</div>
    <a class="side-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}" href="{{ route('admin.bookings.index') }}">
        <i data-lucide="clipboard-list"></i><span>Pemesanan</span>
    </a>

    {{-- Laporan NONAKTIF (client belum pakai) — buka komentar ini + 3 route
         admin.reports.* di routes/web.php untuk mengaktifkan kembali --}}
    {{--
    <a class="side-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"
        href="{{ route('admin.reports.index') }}">
        <i data-lucide="file-text"></i><span>Laporan</span>
    </a>
    --}}

    {{-- kelola pengguna: khusus superadmin (route baru muncul di fase 4) --}}
    @if ($me->isSuperadmin() && Route::has('superadmin.users.index'))
        <div class="side-label">Sistem</div>
        <a class="side-link {{ request()->routeIs('superadmin.users.*') ? 'active' : '' }}"
            href="{{ route('superadmin.users.index') }}">
            <i data-lucide="users"></i><span>Pengguna</span>
        </a>
    @endif

    <div class="side-label">Akses</div>
    {{-- 'two-factor.*' dicabut saat fitur 2FA dinonaktifkan (Des 2026) —
         kembalikan route name-nya di sini bila 2FA diaktifkan lagi. --}}
    <a class="side-link {{ request()->routeIs('superadmin.profile.*', 'admin.profile.*') ? 'active' : '' }}"
        href="{{ route($profileRoute) }}">
        <i data-lucide="user-cog"></i><span>Profil Saya</span>
    </a>
    <a class="side-link" href="{{ route('home') }}">
        <i data-lucide="external-link"></i><span>Lihat Website</span>
    </a>
</aside>