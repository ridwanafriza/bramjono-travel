@extends('layouts.app')

@section('title', 'Beranda - Bramjono Transwisata')

@section('content')
    <main>
      <section class="hero-photo">
        <img
          src="https://images.unsplash.com/photo-1788877667927-671cc0d34091?auto=format&fit=crop&fm=jpg&q=82&w=1800"
          alt="Gunung Bromo"
        />
        <div class="hero-overlay"></div>
        <div class="container hero-content">
          <span class="eyebrow light">Teman perjalananmu</span>
          <h1>
            Katalog Paket Travel, Open Trip &
            <span>Custom Travel</span>
          </h1>
          <p>
            Paket Travel & Open Trip dengan jadwal fix dan harga tetap. Custom Travel mencakup Custom Trip & Carter yang dapat disesuaikan. Bisa menambahkan opsi Include/Exclude makan.
          </p>
          <div class="hero-actions">
            <a class="btn btn-primary" href="{{ route('packages.index') }}">Lihat Katalog Paket <i data-lucide="arrow-right"></i></a>
            <a class="btn btn-white" href="{{ route('packages.custom-travel') }}">Custom Trip / Carter</a>
          </div>
        </div>
      </section>
      <section class="section">
        <div class="container">
          <div class="section-head">
            <div>
              <span class="eyebrow">Pilihan perjalanan</span>
              <h2>Layanan yang bisa kamu pilih</h2>
              <p>
                Sesuai kebutuhanmu: praktis dengan jadwal fix, atau fleksibel disesuaikan.
              </p>
            </div>
          </div>
          <div class="service-grid">
            <a class="service-card" href="{{ route('packages.paket-travel') }}">
              <img
                src="https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&fm=jpg&q=82&w=1800"
                alt="Paket Travel"
                loading="lazy" decoding="async" data-shimmer />
              <div>
                <span class="service-number">01</span>
                <h3>Paket Travel</h3>
                <p>
                  Jadwal fix, harga sudah tetap. Cocok buat yang ingin praktis dengan fasilitas jelas. Bisa menambahkan opsi Include/Exclude Makan.
                </p>
                <span class="text-link">Lihat paket <i data-lucide="arrow-right"></i></span>
              </div>
            </a>
            <a class="service-card" href="{{ route('packages.open-trip') }}">
              <img
                src="https://images.unsplash.com/photo-1788877667927-671cc0d34091?auto=format&fit=crop&fm=jpg&q=82&w=1800"
                alt="Open Trip"
                loading="lazy" decoding="async" data-shimmer />
              <div>
                <span class="service-number">02</span>
                <h3>Open Trip</h3>
                <p>
                  Jadwal fix, harga sudah tetap. Tinggal pilih paket dan berangkat. Bisa menambahkan opsi Include/Exclude Makan.
                </p>
                <span class="text-link">Lihat paket <i data-lucide="arrow-right"></i></span>
              </div>
            </a>
            <a class="service-card" href="{{ route('packages.custom-travel') }}">
              <img
                src="https://images.unsplash.com/photo-1691549426935-1fa2699f9575?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                alt="Custom Travel"
                loading="lazy" decoding="async" data-shimmer />
              <div>
                <span class="service-number">03</span>
                <h3>Custom Travel</h3>
                <p>
                  Mencakup Custom Trip dan Carter / Sewa Travel. Dapat disesuaikan dengan kebutuhan customer (rute, waktu, kendaraan, hotel, makan).
                </p>
                <span class="text-link">Atur perjalanan <i data-lucide="arrow-right"></i></span>
              </div>
            </a>
          </div>
        </div>
      </section>
      <section class="section section-soft">
        <div class="container">
          <div class="section-head">
            <div>
              <span class="eyebrow">Rekomendasi</span>
              <h2>Paket Terbaru</h2>
            </div>
            <a class="btn btn-outline" href="{{ route('packages.index') }}">Lihat Semua</a>
          </div>
          <div class="cards package-grid">
            @forelse ($packages as $package)
              <a class="card" href="{{ route('packages.show', $package) }}">
                <div class="card-img">
                  <img
                    src="{{ $package->foto_destinasi_url ?: 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1800&q=80' }}"
                    alt="{{ $package->nama_paket }}"
                    loading="lazy" decoding="async" data-shimmer
                  />
                </div>
                <div class="card-body">
                  <span class="badge orange">{{ $package->kategori_label }}</span>
                  <h3>{{ $package->nama_paket }}</h3>
                  <p>{{ $package->opsi_makan_label }} @if($package->minimal_peserta) · Min. {{ $package->minimal_peserta }} peserta @endif</p>
                  <strong>{{ $package->harga_label }} @if ($package->kategori !== 'custom')<small>/orang</small>@endif</strong>
                  <span class="btn btn-outline full-btn">Lihat Detail <i data-lucide="arrow-right"></i></span>
                </div>
              </a>
            @empty
              <p class="muted">Belum ada paket tersedia.</p>
            @endforelse
          </div>
        </div>
      </section>
    </main>
@endsection
