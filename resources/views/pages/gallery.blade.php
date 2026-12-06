@extends('layouts.app')

@section('title', 'Galeri & Dokumentasi - Bramjono Transwisata')

@section('content')
    @php
        $heroStyle = $heroImage
            ? "background-image: url('{$heroImage}');"
            : 'background-image: linear-gradient(135deg, #0f766e, #134e4a);';
    @endphp

    <section class="page-head photo-head" style="{{ $heroStyle }}">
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
            {{-- filter kategori = link biasa, jadi tetap jalan tanpa JS --}}
            <div class="gallery-tabs">
                <a class="{{ $kategori === '' ? 'active' : '' }}"
                    href="{{ route('gallery') }}">Semua</a>
                @foreach ($kategoriOptions as $value => $label)
                    <a class="{{ $kategori === $value ? 'active' : '' }}"
                        href="{{ route('gallery', ['kategori' => $value]) }}">{{ $label }}</a>
                @endforeach
            </div>

            <div class="gallery-wall">
                @forelse ($items as $item)
                    <article>
                        <img src="{{ $item->foto_url }}" alt="{{ $item->judul }}"
                            loading="lazy" decoding="async" data-shimmer>
                        <div>
                            <span>{{ $item->kategori_label }}</span>
                            <h3>{{ $item->judul }}</h3>
                            @if ($item->deskripsi)
                                <p>{{ $item->deskripsi }}</p>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="muted" style="grid-column: 1 / -1; text-align: center; padding: 34px 16px">
                        @if ($kategori !== '')
                            Belum ada foto untuk kategori {{ $kategoriOptions[$kategori] }}.
                        @else
                            Belum ada foto galeri. Admin dapat menambahkannya melalui panel admin.
                        @endif
                    </p>
                @endforelse
            </div>

            <x-pagination :paginator="$items" />
        </div>
    </section>
@endsection
