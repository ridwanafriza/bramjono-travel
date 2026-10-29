@extends('layouts.admin')

@section('title', 'Tambah Paket Travel - Panel Admin Bramjono')
@section('heading', 'Tambah Paket Travel')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Tambah Paket</h2>
            <p>Isi data paket travel, open trip, atau custom travel.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        <form method="POST" action="{{ route('admin.packages.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-grid">
                <label class="full">
                    Nama Paket <span style="color: #dc2626">*</span>
                    <input name="nama_paket" value="{{ old('nama_paket') }}" required>
                    @error('nama_paket')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kategori <span style="color: #dc2626">*</span>
                    <select name="kategori" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($kategoriOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('kategori') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kategori')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Harga per Orang (Rp) <span style="color: #dc2626">*</span>
                    <input type="number" name="harga_per_orang" value="{{ old('harga_per_orang') }}" min="0" step="1000" required>
                    @error('harga_per_orang')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Opsi Makan
                    <select name="opsi_makan">
                        <option value="">Tidak ada</option>
                        @foreach ($opsiMakanOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('opsi_makan') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('opsi_makan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Minimal Peserta
                    <input type="number" name="minimal_peserta" value="{{ old('minimal_peserta') }}" min="1">
                    @error('minimal_peserta')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tingkat Budget
                    <input type="number" name="tingkat_budget" value="{{ old('tingkat_budget') }}" min="1">
                    @error('tingkat_budget')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Nama Kendaraan
                    <input name="nama_kendaraan" value="{{ old('nama_kendaraan') }}">
                    @error('nama_kendaraan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tipe Kendaraan
                    <select name="tipe_kendaraan">
                        <option value="">Pilih tipe</option>
                        @foreach ($tipeKendaraanOptions as $tipe)
                            <option value="{{ $tipe }}" @selected(old('tipe_kendaraan') === $tipe)>{{ $tipe }}</option>
                        @endforeach
                    </select>
                    @error('tipe_kendaraan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kapasitas Kendaraan
                    <input type="number" name="kapasitas_kendaraan" value="{{ old('kapasitas_kendaraan') }}" min="1">
                    @error('kapasitas_kendaraan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Nama Hotel
                    <input name="nama_hotel" value="{{ old('nama_hotel') }}">
                    @error('nama_hotel')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kategori Hotel (Bintang)
                    <input type="number" name="kategori_hotel" value="{{ old('kategori_hotel') }}" min="1" max="5">
                    @error('kategori_hotel')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label class="full">
                    Foto Destinasi Wisata (WebP)
                    <input type="file" name="foto_destinasi" accept="image/webp,.webp" data-foto-input>
                    <small class="muted">Hanya file WebP, ukuran maksimal 4 MB. Foto ini tampil di katalog customer.</small>
                    @error('foto_destinasi')<div class="form-error">{{ $message }}</div>@enderror
                    <div class="foto-preview" data-foto-preview hidden>
                        <img alt="Pratinjau foto destinasi">
                    </div>
                </label>

                <label class="full">
                    Deskripsi Paket
                    <textarea name="deskripsi" rows="5">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label class="full" style="flex-direction: row; align-items: center; gap: 10px">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) style="width: auto">
                    <span>Aktifkan paket ini</span>
                </label>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Batal</a>
            </div>
        </form>
    </div>

    <script>
        document.querySelectorAll('[data-foto-input]').forEach(function (input) {
            input.addEventListener('change', function () {
                var preview = input.parentElement.querySelector('[data-foto-preview]');
                var img = preview ? preview.querySelector('img') : null;
                var file = input.files && input.files[0];

                if (!preview || !img || !file) {
                    if (preview) preview.hidden = true;
                    return;
                }

                img.src = URL.createObjectURL(file);
                preview.hidden = false;
            });
        });
    </script>
@endsection
