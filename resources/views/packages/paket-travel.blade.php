@extends('layouts.app')

@section('title', 'Paket Travel - Bramjono Transwisata')

@section('content')
    <main>
      <section class="page-head">
        <div class="container">
          <span class="eyebrow">Layanan</span>
          <h1>Paket Travel</h1>
          <p>
            Paket Travel dengan jadwal fix dan harga sudah tetap. Bisa menambahkan opsi Include/Exclude Makan ketika perjalanan.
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
                    src="{{ $package->foto_destinasi_url ?: 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=1800&q=80' }}"
                    alt="{{ $package->nama_paket }}"
                    loading="lazy" decoding="async" data-shimmer
                  />
                </div>
                <div class="card-body">
                  <span class="badge orange">Paket Travel</span>
                  <h3>{{ $package->nama_paket }}</h3>
                  <p>Jadwal Fix · Harga Tetap · {{ $package->opsi_makan_label }} @if($package->minimal_peserta) · Min. {{ $package->minimal_peserta }} peserta @endif</p>
                  <strong>{{ $package->harga_label }} @if ($package->kategori !== 'custom')<small>/orang</small>@endif</strong>
                  <span class="btn btn-outline full-btn">Lihat Detail <i data-lucide="arrow-right"></i></span>
                </div>
              </a>
            @empty
              <p class="muted">Belum ada Paket Travel tersedia.</p>
            @endforelse
          </div>
          <x-pagination :paginator="$packages" />
        </div>
      </section>
    </main>
@endsection
