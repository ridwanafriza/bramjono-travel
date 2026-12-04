@extends('layouts.app')

@section('title', 'Tentang Kami - Bramjono Transwisata')

@section('content')
    @php
        $heroStyle = $about?->foto_hero_url
            ? "background-image: url('{$about->foto_hero_url}');"
            : 'background-image: linear-gradient(135deg, #0f766e, #134e4a);';
        $poinList = $about?->nilai_poin_list ?? [];
    @endphp

    <section class="page-head photo-head" style="{{ $heroStyle }}">
        <div class="container">
            <span class="eyebrow light">Tentang Bramjono</span>
            <h1>{{ $about?->hero_judul ?? 'Perjalanan yang dimulai dari keinginan untuk bikin liburan lebih sederhana.' }}</h1>
            <p>
                {{ $about?->hero_deskripsi ?? 'Bramjono Transwisata hadir sebagai usaha perjalanan dan transportasi yang melayani open trip, perjalanan custom, dan sewa kendaraan.' }}
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container about-grid">
            <div>
                <span class="eyebrow">Tentang perusahaan</span>
                <h2>{{ $about?->tentang_judul ?? 'Siapa Bramjono Transwisata?' }}</h2>
                <p>{!! nl2br(e($about?->tentang_deskripsi ?? 'Bramjono Transwisata bergerak di bidang perjalanan wisata dan transportasi.')) !!}</p>
            </div>
            <div class="facts">
                <div>
                    <small>Didirikan</small>
                    <strong>{{ $about?->tahun_berdiri ?? '2020' }}</strong>
                    <span>Tahun berdiri</span>
                </div>
                <div>
                    <small>Jenis Usaha</small>
                    <strong>{{ $about?->jenis_usaha ?? 'Travel' }}</strong>
                    <span>Wisata &amp; transportasi</span>
                </div>
                <div>
                    <small>Area Layanan</small>
                    <strong>{{ $about?->area_layanan ?? 'Jawa' }}</strong>
                    <span>Area layanan</span>
                </div>
                <div>
                    <small>Status</small>
                    <strong>{{ $about?->status_usaha ?? 'Aktif' }}</strong>
                    <span>Status usaha</span>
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
                    <p>{{ $about?->legalitas_nib ?: 'Nomor Induk Berusaha dapat dicantumkan di sini beserta nama badan/usaha yang terdaftar.' }}</p>
                </div>
                <div class="legal-card">
                    <span>02</span>
                    <h3>Perizinan Pariwisata</h3>
                    <p>{{ $about?->legalitas_izin ?: 'Informasi izin atau sertifikasi terkait kegiatan perjalanan wisata dapat ditampilkan di sini.' }}</p>
                </div>
                <div class="legal-card">
                    <span>03</span>
                    <h3>Alamat Operasional</h3>
                    <p>{{ $about?->legalitas_alamat ?: 'Alamat kantor, jam operasional, dan kontak resmi perusahaan dapat ditampilkan secara terbuka.' }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="story-row">
                @if ($about?->foto_story_url)
                    <img src="{{ $about->foto_story_url }}" alt="Perjalanan">
                @endif
                <div>
                    <span class="eyebrow">Nilai kami</span>
                    <h2>{{ $about?->nilai_judul ?? 'Informasi yang jelas, perjalanan yang nyaman.' }}</h2>
                    <p>{!! nl2br(e($about?->nilai_deskripsi ?? 'Kami ingin website ini terasa seperti website usaha travel sungguhan: nggak terlalu ramai, tapi informasi penting tetap mudah dicari.')) !!}</p>
                    @if (! empty($poinList))
                        <ul class="check-list">
                            @foreach ($poinList as $poin)
                                <li>{{ $poin }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
