@extends('layouts.app')

@section('title', 'Dashboard - Bramjono Transwisata')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center shadow-sm">
            <img src="{{ asset('assets/logo-bramjono.jpg') }}" alt="Bramjono" class="mx-auto h-16 w-16 rounded-full object-cover">
            {{-- auth()->user() = data user yang sedang login, aman dipanggil karena route pakai middleware('auth') --}}
            <h1 class="mt-5 text-2xl font-bold">Halo, {{ auth()->user()->name }}!</h1>
            <p class="mt-1.5 text-sm text-gray-500">
                Kamu masuk sebagai {{ auth()->user()->role }}.
            </p>

            {{-- form POST logout (bukan GET, karena logout harus lewat POST biar aman) --}}
            <form method="POST" action="{{ route('logout') }}" class="mt-8">
                @csrf
                <button type="submit" class="btn-outline w-full">Keluar</button>
            </form>
        </div>
    </div>
@endsection


