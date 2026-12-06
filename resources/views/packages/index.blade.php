@extends('layouts.app')

@section('title', 'Katalog Paket Travel - Bramjono Transwisata')

@section('content')
    <main>
      <section class="page-head">
        <div class="container">
          <span class="eyebrow">Katalog</span>
          <h1>Katalog Paket Travel</h1>
          <p>
            Pilih paket perjalanan sesuai kebutuhanmu: Paket Travel (jadwal fix & harga tetap), Open Trip (jadwal fix & harga tetap), atau Custom Travel yang mencakup Custom Trip dan Carter (dapat disesuaikan). Bisa menambahkan opsi Include/Exclude makan.
          </p>
        </div>
      </section>
      <section class="section">
        <div class="container">
          <form method="GET" action="{{ route('packages.index') }}" class="filter-bar">
            <input
              id="searchPackage"
              name="q"
              value="{{ request('q') }}"
              placeholder="Cari paket atau destinasi..."
            />
            <select id="typeFilter" name="kategori">
              <option value="">Semua layanan</option>
              <option value="paket_travel" @selected(request('kategori') === 'paket_travel')>Paket Travel</option>
              <option value="open_trip" @selected(request('kategori') === 'open_trip')>Open Trip</option>
              <option value="custom" @selected(request('kategori') === 'custom')>Custom Travel</option>
            </select>
            <button class="btn btn-primary" type="submit">
              Cari
            </button>
          </form>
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
                  <span class="badge orange">{{ $package->kategori_label }}</span>
                  <h3>{{ $package->nama_paket }}</h3>
                  <p>
                    @if($package->kategori === 'custom') Custom Trip / Carter · Dapat disesuaikan
                    @elseif($package->kategori === 'open_trip') Open Trip · Jadwal Fix · Harga Tetap
                    @else Paket Travel · Jadwal Fix · Harga Tetap @endif
                    @if($package->minimal_peserta) · Min. {{ $package->minimal_peserta }} peserta @endif
                    @if($package->opsi_makan) · {{ $package->opsi_makan_label }} @endif
                  </p>
                  <strong>{{ $package->harga_label }} @if ($package->kategori !== 'custom')<small>/orang</small>@endif</strong>
                  <span class="btn btn-outline full-btn">
                    Lihat Detail <i data-lucide="arrow-right"></i>
                  </span>
                </div>
              </a>
            @empty
              <p class="muted">Belum ada paket tersedia.</p>
            @endforelse
          </div>
          <x-pagination :paginator="$packages" />
        </div>
      </section>
    </main>
@endsection
