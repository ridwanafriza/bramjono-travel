@extends('layouts.admin')

@section('title', 'Dashboard - Panel Superadmin Bramjono')
@section('heading', 'Dashboard Superadmin')

@section('content')
    {{-- ringkasan pengguna, tetap di paling atas seperti dashboard lama --}}
    <div class="stat-grid">
        <div class="stat">
            <small>Total Pengguna</small><strong>{{ $totalUsers }}</strong>
            <span class="badge orange">Terdaftar</span>
        </div>
        <div class="stat">
            <small>Customer</small><strong>{{ $totalCustomers }}</strong>
            <span class="badge green">Akun customer</span>
        </div>
        <div class="stat">
            <small>Administrator</small><strong>{{ $totalAdmins }}</strong>
            <span class="badge cyan">Akses panel</span>
        </div>
        <div class="stat">
            <small>Superadmin</small><strong>{{ $totalSuperadmins }}</strong>
            <span class="badge">Akses penuh</span>
        </div>
    </div>

    {{-- baris statistik + KPI + panel aksi — dipakai bersama dengan dashboard admin --}}
    @include('partials.dashboard-summary')

    {{-- ===== Baris 4: pengguna ===== --}}
    <div class="admin-grid" style="margin-top: 20px">
        <section class="form-card">
            <div class="section-head" style="margin-bottom: 15px">
                <div>
                    <h2 style="font-size: 22px">Pengguna terbaru</h2>
                    <p class="muted">Akun yang baru terdaftar di database (ms_users).</p>
                </div>
                <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">
                    Lihat semua <i data-lucide="arrow-right"></i>
                </a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Terdaftar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($latestUsers as $item)
                            <tr>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td>{{ $item->email }}</td>
                                <td><span class="status {{ $item->isSuperadmin() ? 'pending' : 'success' }}">{{ $item->roleLabel() }}</span></td>
                                <td>{{ $item->created_at?->format('d M Y') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="muted" style="text-align: center; padding: 30px">Belum ada pengguna.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="form-card">
            <h2 style="font-size: 22px">Manajemen pengguna</h2>
            <p class="muted">Kelola akun customer, administrator, dan superadmin lain.</p>

            <div class="quick-grid">
                <a class="quick" href="{{ route('superadmin.users.index') }}"><i data-lucide="users"></i> Kelola Pengguna</a>
                {{-- langsung ke modal Tambah di halaman Pengguna --}}
                <a class="quick" href="{{ route('superadmin.users.index', ['modal' => 'create']) }}"><i data-lucide="user-plus"></i> Tambah Akun</a>
                <a class="quick" href="{{ route('superadmin.profile.show') }}"><i data-lucide="user-cog"></i> Profil Saya</a>
                <a class="quick" href="{{ route('home') }}"><i data-lucide="external-link"></i> Lihat Website</a>
            </div>
        </section>
    </div>
@endsection
