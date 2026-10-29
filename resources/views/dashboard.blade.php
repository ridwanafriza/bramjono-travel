@extends('layouts.app')

@section('title', 'Dashboard - Bramjono Transwisata')

@section('content')
    <section class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ asset('assets/logo-bramjono.png') }}" alt="Bramjono">
            </div>

            <h1>Halo, {{ auth()->user()->name }}!</h1>
            <p>Kamu masuk sebagai {{ auth()->user()->roleLabel() }}.</p>

            <div style="display: flex; flex-direction: column; gap: 10px">
                <a class="btn btn-primary" style="width: 100%" href="{{ route('profile') }}">Kelola Profil</a>
                @auth
                    @if (auth()->user()->isSuperadmin() && Route::has('superadmin.dashboard'))
                        <a class="btn btn-outline" style="width: 100%" href="{{ route('superadmin.dashboard') }}">Buka Panel Superadmin</a>
                    @elseif (auth()->user()->isAdmin() && Route::has('admin.profile.show'))
                        <a class="btn btn-outline" style="width: 100%" href="{{ route('admin.profile.show') }}">Buka Panel Admin</a>
                    @endif
                @endauth
                <a class="btn btn-outline" style="width: 100%" href="{{ route('packages.index') }}">Lihat Katalog Paket</a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-soft" style="width: 100%">Keluar</button>
                </form>
            </div>

            <p class="auth-footer">
                Butuh bantuan? <a href="{{ route('home') }}#kontak">Hubungi kami</a>
            </p>
        </div>
    </section>
@endsection
