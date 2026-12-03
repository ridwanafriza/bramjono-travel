@extends('layouts.app')

@section('title', 'Tentang Kami - Bramjono Transwisata')

@section('content')
    <section class="page-head photo-head"
        style="background-image: url('https://images.unsplash.com/photo-1780771633861-a41281bf53fc?auto=format&fit=crop&fm=jpg&q=82&w=1600');">
        <div class="container">
            <span class="eyebrow light">Tentang Bramjono</span>
            <h1>Perjalanan yang dimulai dari keinginan untuk bikin liburan lebih sederhana.</h1>
            <p>
                Bramjono Transwisata hadir sebagai usaha perjalanan dan transportasi
                yang melayani open trip, perjalanan custom, dan sewa kendaraan.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container about-grid">
            <div>
                <span class="eyebrow">Tentang perusahaan</span>
                <h2>Siapa Bramjono Transwisata?</h2>
                <p>
                    Bramjono Transwisata bergerak di bidang perjalanan wisata dan
                    transportasi. Informasi perusahaan, layanan, dan legalitas
                    ditempatkan dalam satu halaman agar calon pelanggan bisa mengenal
                    usaha ini sebelum melakukan pemesanan.
                </p>
                <p>
                    Informasi seperti tahun berdiri, jenis usaha, area layanan, alamat
                    operasional, dan dokumen legalitas dapat dilihat dengan mudah di
                    halaman ini.
                </p>
            </div>
            <div class="facts">
                <div>
                    <small>Didirikan</small><strong>2020</strong><span>Tahun berdiri</span>
                </div>
                <div>
                    <small>Jenis Usaha</small><strong>Travel</strong><span>Wisata &amp; transportasi</span>
                </div>
                <div>
                    <small>Area Layanan</small><strong>Jawa</strong><span>Area layanan</span>
                </div>
                <div>
                    <small>Status</small><strong>Aktif</strong><span>Status usaha</span>
                </div>
            </div>
        </div>
    </section>

    <section class="section section-soft">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Legalitas</span>
                    <h2>Izin usaha &amp; informasi resmi</h2>
                    <p>
                        Bagian ini sengaja dibuat jelas supaya calon pelanggan tahu
                        dengan siapa mereka melakukan transaksi.
                    </p>
                </div>
            </div>
            <div class="legal-grid">
                <div class="legal-card">
                    <span>01</span>
                    <h3>NIB</h3>
                    <p>
                        Nomor Induk Berusaha dapat dicantumkan di sini beserta nama
                        badan/usaha yang terdaftar.
                    </p>
                </div>
                <div class="legal-card">
                    <span>02</span>
                    <h3>Perizinan Pariwisata</h3>
                    <p>
                        Informasi izin atau sertifikasi terkait kegiatan perjalanan
                        wisata dapat ditampilkan di sini.
                    </p>
                </div>
                <div class="legal-card">
                    <span>03</span>
                    <h3>Alamat Operasional</h3>
                    <p>
                        Alamat kantor, jam operasional, dan kontak resmi perusahaan
                        dapat ditampilkan secara terbuka.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="story-row">
                <img src="https://images.unsplash.com/photo-1709435673482-9eb334d5a2ae?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                    alt="Perjalanan">
                <div>
                    <span class="eyebrow">Nilai kami</span>
                    <h2>Informasi yang jelas, perjalanan yang nyaman.</h2>
                    <p>
                        Kami ingin website ini terasa seperti website usaha travel
                        sungguhan: nggak terlalu ramai, tapi informasi penting tetap
                        mudah dicari.
                    </p>
                    <ul class="check-list">
                        <li>Harga dan detail layanan mudah ditemukan</li>
                        <li>Customer bisa melihat dokumentasi perjalanan</li>
                        <li>Kontak perusahaan tersedia tanpa harus mencari-cari</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
@endsection
