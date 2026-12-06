@extends('layouts.app')

@section('title', $package->nama_paket . ' - Bramjono Transwisata')

@section('content')
    <main>
      <section class="page-head">
        <div class="container">
          <span class="eyebrow">Detail Paket</span>
          <h1>{{ $package->nama_paket }}</h1>
          <p>{{ $package->kategori_label }}</p>
        </div>
      </section>
      <section class="section">
        <div class="container" style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px">
          <div>
            <div class="card">
              <div class="card-img">
                <img
                  src="{{ $package->foto_destinasi_url ?: 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=1800&q=80' }}"
                  alt="{{ $package->nama_paket }}"
                  loading="lazy" decoding="async" data-shimmer
                />
              </div>
              <div class="card-body">
                <h2>Deskripsi</h2>
                <p style="white-space: pre-wrap">{{ $package->deskripsi ?: 'Deskripsi paket akan diinformasikan oleh tim kami.' }}</p>

                <h2 style="margin-top: 24px">Fasilitas & Informasi</h2>
                <ul>
                  <li>Kategori: {{ $package->kategori_label }} @if($package->kategori === 'paket_travel' || $package->kategori === 'open_trip') (Jadwal Fix & Harga Tetap) @elseif($package->kategori === 'custom') (Mencakup Custom Trip & Carter - Dapat disesuaikan) @endif</li>
                  <li>{{ $package->kategori === 'custom' ? 'Harga' : 'Harga per Orang' }}: {{ $package->harga_label }}</li>
                  <li>Opsi Makan: {{ $package->opsi_makan_label }} (bisa menambahkan opsi Include/Exclude Makan)</li>
                  @if($package->minimal_peserta)<li>Minimal Peserta: {{ $package->minimal_peserta }} orang</li>@endif
                  @if($package->vehicle)<li>Kendaraan: {{ $package->vehicle->nama }} ({{ $package->vehicle->tipe }}){{ $package->vehicle->kapasitas ? ' - Kapasitas ' . $package->vehicle->kapasitas : '' }}</li>@endif
                  @if($package->nama_hotel)<li>Hotel: {{ $package->nama_hotel }} {{ $package->kategori_hotel ? '- ' . $package->kategori_hotel . ' Bintang' : '' }}</li>@endif
                </ul>

                @if($package->schedules && $package->schedules->count())
                  <h2 style="margin-top: 24px">Jadwal Tersedia</h2>
                  <div class="table-wrap">
                    <table class="table">
                      <thead>
                        <tr>
                          <th>Berangkat</th>
                          <th>Pulang</th>
                          <th>Kuota</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($package->schedules as $schedule)
                          <tr>
                            <td>{{ $schedule->tanggal_berangkat }}</td>
                            <td>{{ $schedule->tanggal_pulang }}</td>
                            <td>{{ $schedule->kuota_kursi }} (terisi {{ $schedule->kursi_terisi ?? 0 }})</td>
                            <td>{{ $schedule->status ?? '-' }}</td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                @endif
              </div>
            </div>
          </div>
          <div>
            <div class="form-card">
              <h3>Pesan Paket Ini</h3>
              <p class="muted">Untuk pemesanan, silakan hubungi kami atau login untuk melanjutkan booking.</p>
              <div style="display:flex; flex-direction:column; gap:10px; margin-top:16px">
                @auth
                  <a class="btn btn-primary" href="{{ route('booking.create', $package) }}">Pesan Sekarang</a>
                @else
                  <a class="btn btn-primary" href="{{ route('login') }}">Login untuk Pemesanan</a>
                @endauth
                <a class="btn btn-outline" href="https://wa.me/{{ config('transwisata.whatsapp_admin') }}" target="_blank" rel="noopener">Konsultasi via WhatsApp</a>
                <a class="btn btn-outline" href="{{ route('packages.index') }}">Kembali ke Katalog</a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
@endsection
