@extends('layouts.app')

@section('title', 'Open Trip - Bramjono Transwisata')

@section('content')
    <main>
      <section class="page-head">
        <div class="container">
          <span class="eyebrow">Layanan</span>
          <h1>Open Trip</h1>
          <p>
            Pilih perjalanan yang sudah punya jadwal. Jadwal fix dan harga sudah tetap. Bisa menambahkan opsi Include/Exclude Makan ketika perjalanan.
          </p>
        </div>
      </section>
      <section class="section">
        <div class="container">
          <div class="cards package-grid">
            @forelse ($packages as $package)
              <a class="card" href="{{ route('packages.show', $package) }}">
                <div class="card-img">
                  <img
                    src="{{ $package->foto_destinasi_url ?: 'https://images.unsplash.com/photo-1788877667927-671cc0d34091?auto=format&fit=crop&w=1800&q=80' }}"
                    alt="{{ $package->nama_paket }}"
                    loading="lazy" decoding="async" data-shimmer
                  />
                </div>
                <div class="card-body">
                  <span class="badge orange">Open Trip</span>
                  <h3>{{ $package->nama_paket }}</h3>
                  <p>Jadwal Fix · Harga Tetap · {{ $package->opsi_makan_label }} @if($package->minimal_peserta) · Min. {{ $package->minimal_peserta }} peserta @endif</p>
                  <strong>{{ $package->harga_label }} @if ($package->kategori !== 'custom')<small>/orang</small>@endif</strong>
                  <span class="btn btn-outline full-btn">Lihat Detail <i data-lucide="arrow-right"></i></span>
                </div>
              </a>
            @empty
              <p class="muted">Belum ada paket Open Trip tersedia.</p>
            @endforelse
          </div>
          <x-pagination :paginator="$packages" />
        </div>
      </section>
    </main>
@endsection
