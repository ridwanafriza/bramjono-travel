{{--
    Sidebar panel admin (dipakai layouts.admin).

    - Link "Pengguna" hanya muncul untuk superadmin (aturan keputusan #4 di PROFIL.md).
    - Route profil menyesuaikan role: superadmin -> superadmin.profile.show,
      administrator -> admin.profile.show.
    - Menu operasional (paket, sewa, jadwal, kendaraan, pemesanan) masih menuju
      halaman statis di public/ sampai fitur CRUD Blade-nya dibuat.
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
        <a class="side-link {{ request()->is('admin.html') ? 'active' : '' }}" href="/admin.html">
            <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
        </a>
    @endif

    <div class="side-label">Operasional</div>
    @if (Route::has('admin.packages.index'))
        <a class="side-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}">
            <i data-lucide="map"></i><span>Paket Wisata</span>
        </a>
    @else
        <a class="side-link {{ request()->is('admin-packages.html') ? 'active' : '' }}" href="/admin-packages.html">
            <i data-lucide="map"></i><span>Paket Wisata</span>
        </a>
    @endif
    <a class="side-link {{ request()->is('admin-rentals.html') ? 'active' : '' }}" href="/admin-rentals.html">
        <i data-lucide="bus-front"></i><span>Sewa Travel</span>
    </a>
    <a class="side-link {{ request()->is('admin-schedules.html') ? 'active' : '' }}" href="/admin-schedules.html">
        <i data-lucide="calendar-days"></i><span>Jadwal</span>
    </a>
    <a class="side-link {{ request()->is('admin-vehicles.html') ? 'active' : '' }}" href="/admin-vehicles.html">
        <i data-lucide="car-front"></i><span>Kendaraan</span>
    </a>

    <div class="side-label">Transaksi</div>
    <a class="side-link {{ request()->is('admin-bookings.html') ? 'active' : '' }}" href="/admin-bookings.html">
        <i data-lucide="clipboard-list"></i><span>Pemesanan</span>
    </a>

    {{-- kelola pengguna: khusus superadmin (route baru muncul di fase 4) --}}
    @if ($me->isSuperadmin() && Route::has('superadmin.users.index'))
        <div class="side-label">Sistem</div>
        <a class="side-link {{ request()->routeIs('superadmin.users.*') ? 'active' : '' }}"
            href="{{ route('superadmin.users.index') }}">
            <i data-lucide="users"></i><span>Pengguna</span>
        </a>
    @endif

    <div class="side-label">Akses</div>
    <a class="side-link {{ request()->routeIs('superadmin.profile.*', 'admin.profile.*') ? 'active' : '' }}"
        href="{{ route($profileRoute) }}">
        <i data-lucide="user-cog"></i><span>Profil Saya</span>
    </a>
    <a class="side-link" href="/index.html">
        <i data-lucide="external-link"></i><span>Lihat Website</span>
    </a>
</aside>
