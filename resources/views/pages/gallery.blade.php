@extends('layouts.app')

@section('title', 'Galeri & Dokumentasi - Bramjono Transwisata')

@section('content')
    <section class="page-head photo-head"
        style="background-image: url('https://images.unsplash.com/photo-1709548189190-714eabf3411f?auto=format&fit=crop&fm=jpg&q=82&w=1600');">
        <div class="container">
            <span class="eyebrow light">Galeri / Dokumentasi</span>
            <h1>Perjalanan yang pernah kami ceritakan.</h1>
            <p>
                Foto perjalanan, suasana destinasi, kendaraan, dan testimoni
                pelanggan bisa dikumpulkan di sini.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="gallery-tabs">
                <button class="active" data-gallery-filter="all">Semua</button>
                <button data-gallery-filter="trip">Open Trip</button>
                <button data-gallery-filter="custom">Custom Trip</button>
                <button data-gallery-filter="rental">Sewa Travel</button>
                <button data-gallery-filter="review">Testimoni</button>
            </div>

            <div class="gallery-wall">
                <article data-gallery="trip">
                    <img src="https://images.unsplash.com/photo-1788877667927-671cc0d34091?auto=format&fit=crop&fm=jpg&q=82&w=1800"
                        alt="Bromo">
                    <div>
                        <span>Open Trip</span>
                        <h3>Sunrise Bromo</h3>
                        <p>Perjalanan pagi menuju Bromo bersama rombongan.</p>
                    </div>
                </article>
                <article data-gallery="trip">
                    <img src="https://images.unsplash.com/photo-1780771633861-a41281bf53fc?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                        alt="Borobudur">
                    <div>
                        <span>Open Trip</span>
                        <h3>Jogja – Borobudur</h3>
                        <p>Menikmati wisata budaya dan suasana pagi di Magelang.</p>
                    </div>
                </article>
                <article data-gallery="custom">
                    <img src="https://images.unsplash.com/photo-1691549426935-1fa2699f9575?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                        alt="Rombongan">
                    <div>
                        <span>Custom Trip</span>
                        <h3>Perjalanan bareng teman</h3>
                        <p>Rute dan waktu disesuaikan dengan kebutuhan rombongan.</p>
                    </div>
                </article>
                <article data-gallery="rental">
                    <img src="https://images.unsplash.com/photo-1618155748006-d00808fa9adb?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                        alt="Kendaraan">
                    <div>
                        <span>Sewa Travel</span>
                        <h3>Kendaraan siap jalan</h3>
                        <p>Armada untuk perjalanan keluarga maupun acara.</p>
                    </div>
                </article>
                <article data-gallery="trip">
                    <img src="https://images.unsplash.com/photo-1668698508146-c5be6c952852?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                        alt="Bali">
                    <div>
                        <span>Open Trip</span>
                        <h3>Bali</h3>
                        <p>Dokumentasi destinasi dan suasana perjalanan.</p>
                    </div>
                </article>
                <article data-gallery="rental">
                    <img src="https://images.unsplash.com/photo-1605678141352-ccd8c79848d9?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                        alt="Van">
                    <div>
                        <span>Sewa Travel</span>
                        <h3>Perjalanan tetap nyaman</h3>
                        <p>Contoh dokumentasi kendaraan saat perjalanan.</p>
                    </div>
                </article>
                <article data-gallery="custom">
                    <img src="https://images.unsplash.com/photo-1773122694239-63110f0c3541?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                        alt="Malioboro">
                    <div>
                        <span>Custom Trip</span>
                        <h3>Jogja malam hari</h3>
                        <p>Rute wisata kota untuk rombongan yang ingin santai.</p>
                    </div>
                </article>
                <article data-gallery="review">
                    <img src="https://images.unsplash.com/photo-1691549426935-1fa2699f9575?auto=format&fit=crop&fm=jpg&q=82&w=1600"
                        alt="Pelanggan">
                    <div>
                        <span>Testimoni</span>
                        <h3>“Adminnya enak diajak komunikasi.”</h3>
                        <p>— Siti Aisyah, Custom Trip</p>
                    </div>
                </article>
            </div>
        </div>
    </section>
@endsection
