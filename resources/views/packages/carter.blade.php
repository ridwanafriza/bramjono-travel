@extends('layouts.app')

@section('title', 'Carter - Sewa Kendaraan - Bramjono Transwisata')

@section('content')
    <main>
      <section class="page-head">
        <div class="container">
          <span class="eyebrow">Custom Travel</span>
          <h1>Carter (Sewa Kendaraan)</h1>
          <p>
            Sewa kendaraan dengan supir untuk perjalanan custom. Cocok untuk wisata keluarga, grup, atau kebutuhan khusus. Dapat disesuaikan dengan rute dan durasi.
          </p>
        </div>
      </section>
      <section class="section">
        <div class="container">
          <div class="cards package-grid">
            <div class="card">
              <div class="card-img">
                <img
                  src="https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=1800&q=80"
                  alt="Hiace"
                  loading="lazy" decoding="async" data-shimmer
                />
              </div>
              <div class="card-body">
                <span class="badge orange">Carter</span>
                <h3>Hiace</h3>
                <p>Kapasitas 14-16 orang · Dengan Sopir · Bisa Custom Rute</p>
                <strong>Harga Sesuai Rute <small>/hari</small></strong>
              </div>
            </div>
            <div class="card">
              <div class="card-img">
                <img
                  src="https://images.unsplash.com/photo-1616789916106-d5d90c134a6b?auto=format&fit=crop&w=1800&q=80"
                  alt="Elf"
                  loading="lazy" decoding="async" data-shimmer
                />
              </div>
              <div class="card-body">
                <span class="badge orange">Carter</span>
                <h3>Elf</h3>
                <p>Kapasitas 11-19 orang · Dengan Sopir · Bisa Custom Rute</p>
                <strong>Harga Sesuai Rute <small>/hari</small></strong>
              </div>
            </div>
            <div class="card">
              <div class="card-img">
                <img
                  src="https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1800&q=80"
                  alt="Bus/Minibus"
                  loading="lazy" decoding="async" data-shimmer
                />
              </div>
              <div class="card-body">
                <span class="badge orange">Carter</span>
                <h3>Minibus / Bus Besar</h3>
                <p>Kapasitas besar · Cocok untuk rombongan · Bisa Custom Rute</p>
                <strong>Harga Sesuai Rute <small>/hari</small></strong>
              </div>
            </div>
          </div>
          <div style="margin-top: 30px">
            <a class="btn btn-primary" href="{{ route('packages.custom-travel') }}#form-custom">Ajukan Carter Sekarang</a>
          </div>
        </div>
      </section>
    </main>
@endsection
