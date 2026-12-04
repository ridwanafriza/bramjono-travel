@extends('layouts.admin')

@section('title', 'About - Bramjono Admin')
@section('heading', 'Konten About')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Halaman About</h2>
            <p>Kelola konten halaman /tentang yang tampil di website.</p>
        </div>
        @if (! $about)
            <a class="btn btn-primary" href="{{ route('admin.about.create') }}">+ Tambah Profil About</a>
        @endif
    </div>

    @if (! $about)
        <div class="table-wrap">
            <div style="padding: 34px 16px; text-align: center" class="muted">
                Belum ada profil About. Klik "Tambah Profil About" supaya halaman /tentang bisa tampil.
            </div>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Judul Hero</th>
                        <th>Judul Tentang</th>
                        <th>Diperbarui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            @if ($about->foto_hero_url)
                                <img src="{{ $about->foto_hero_url }}" alt="Foto hero"
                                    style="width: 84px; height: 56px; object-fit: cover; border-radius: 8px">
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td><strong>{{ $about->hero_judul }}</strong></td>
                        <td>{{ $about->tentang_judul ?: '-' }}</td>
                        <td>{{ $about->updated_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td>
                            <a class="btn btn-soft" href="{{ route('admin.about.edit', $about) }}">Edit</a>
                            <a class="btn btn-outline" href="{{ route('about') }}" target="_blank" rel="noopener">Lihat</a>
                            <form method="POST" action="{{ route('admin.about.destroy', $about) }}" style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger"
                                    data-modal-open="modal-confirm"
                                    data-confirm="Yakin hapus profil About? Halaman /tentang akan kosong.">Hapus</button>
                            </form>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
@endsection
