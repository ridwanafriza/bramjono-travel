@extends('layouts.app')

@section('title', 'Dashboard - Bramjono Transwisata')

@section('content')
    <section class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono">
            </div>

            @guest
                {{-- status belum login — tujuan redirect setelah registrasi berhasil --}}
                <h1>Selamat datang!</h1>
                <p>Masuk untuk mengelola booking dan lihat riwayat perjalananmu.</p>

                <div style="display: flex; flex-direction: column; gap: 10px">
                    <a class="btn btn-primary" style="width: 100%" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-outline" style="width: 100%" href="{{ route('packages.index') }}">Lihat Katalog Paket</a>
                </div>

                <p class="auth-footer">
                    Belum punya akun?
                    <a href="{{ route('register') }}">Daftar sekarang</a>
                </p>
            @else
                <h1>Halo, {{ auth()->user()->name }}!</h1>
                <p>Kamu masuk sebagai {{ auth()->user()->roleLabel() }}.</p>

                <div style="display: flex; flex-direction: column; gap: 10px">
                    <a class="btn btn-primary" style="width: 100%" href="{{ route('profile') }}">Kelola Profil</a>
                    @if (auth()->user()->isSuperadmin() && Route::has('superadmin.dashboard'))
                        <a class="btn btn-outline" style="width: 100%" href="{{ route('superadmin.dashboard') }}">Buka Panel Superadmin</a>
                    @elseif (auth()->user()->isAdmin() && Route::has('admin.profile.show'))
                        <a class="btn btn-outline" style="width: 100%" href="{{ route('admin.profile.show') }}">Buka Panel Admin</a>
                    @endif
                    <a class="btn btn-outline" style="width: 100%" href="{{ route('packages.index') }}">Lihat Katalog Paket</a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-soft" style="width: 100%"
                            data-modal-open="modal-confirm"
                            data-confirm="Yakin ingin keluar dari akun kamu?"
                            data-confirm-label="Ya, Keluar">Keluar</button>
                    </form>
                </div>

                <p class="auth-footer">
                    Butuh bantuan? <a href="{{ route('home') }}#kontak">Hubungi kami</a>
                </p>
            @endguest
        </div>
    </section>
@endsection
