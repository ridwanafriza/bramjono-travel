@extends('layouts.admin')

@section('title', 'Edit Paket Travel - Panel Admin Bramjono')
@section('heading', 'Edit Paket Travel')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Edit Paket</h2>
            <p>Perbarui data {{ $package->nama_paket }}.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.packages.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        <form method="POST" action="{{ route('admin.packages.update', $package) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <label class="full">
                    Nama Paket <span style="color: #dc2626">*</span>
                    <input name="nama_paket" value="{{ old('nama_paket', $package->nama_paket) }}" required>
                    @error('nama_paket')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kategori <span style="color: #dc2626">*</span>
                    <select name="kategori" required>
                        @foreach ($kategoriOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('kategori', $package->kategori) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kategori')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Harga per Orang (Rp) <span style="color: #dc2626">*</span>
                    <input type="number" name="harga_per_orang" value="{{ old('harga_per_orang', $package->harga_per_orang) }}" min="0" step="1000" required>
                    @error('harga_per_orang')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Opsi Makan
                    <select name="opsi_makan">
                        <option value="">Tidak ada</option>
                        @foreach ($opsiMakanOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('opsi_makan', $package->opsi_makan) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('opsi_makan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Minimal Peserta
                    <input type="number" name="minimal_peserta" value="{{ old('minimal_peserta', $package->minimal_peserta) }}" min="1">
                    @error('minimal_peserta')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tingkat Budget
                    <input type="number" name="tingkat_budget" value="{{ old('tingkat_budget', $package->tingkat_budget) }}" min="1">
                    @error('tingkat_budget')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Nama Kendaraan
                    <input name="nama_kendaraan" value="{{ old('nama_kendaraan', $package->nama_kendaraan) }}">
                    @error('nama_kendaraan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tipe Kendaraan
                    <select name="tipe_kendaraan">
                        <option value="">Pilih tipe</option>
                        @foreach ($tipeKendaraanOptions as $tipe)
                            <option value="{{ $tipe }}" @selected(old('tipe_kendaraan', $package->tipe_kendaraan) === $tipe)>{{ $tipe }}</option>
                        @endforeach
                    </select>
                    @error('tipe_kendaraan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kapasitas Kendaraan
                    <input type="number" name="kapasitas_kendaraan" value="{{ old('kapasitas_kendaraan', $package->kapasitas_kendaraan) }}" min="1">
                    @error('kapasitas_kendaraan')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Nama Hotel
                    <input name="nama_hotel" value="{{ old('nama_hotel', $package->nama_hotel) }}">
                    @error('nama_hotel')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kategori Hotel (Bintang)
                    <input type="number" name="kategori_hotel" value="{{ old('kategori_hotel', $package->kategori_hotel) }}" min="1" max="5">
                    @error('kategori_hotel')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label class="full">
                    Foto Destinasi Wisata (WebP)
                    <input type="file" name="foto_destinasi" accept="image/webp,.webp" data-foto-input>
                    <small class="muted">Hanya file WebP, ukuran maksimal 4 MB. Unggah file baru untuk mengganti foto lama.</small>
                    @error('foto_destinasi')<div class="form-error">{{ $message }}</div>@enderror
                    <div class="foto-preview" data-foto-preview @if (! $package->foto_destinasi_url) hidden @endif>
                        <img @if ($package->foto_destinasi_url) src="{{ $package->foto_destinasi_url }}" @endif alt="Foto destinasi {{ $package->nama_paket }}">
                    </div>
                </label>

                @if ($package->foto_destinasi_url)
                    <label class="full" style="flex-direction: row; align-items: center; gap: 10px">
                        <input type="checkbox" name="hapus_foto" value="1" @checked(old('hapus_foto')) style="width: auto">
                        <span>Hapus foto destinasi saat ini</span>
                    </label>
                @endif

                <label class="full">
                    Deskripsi Paket
                    <textarea name="deskripsi" rows="5">{{ old('deskripsi', $package->deskripsi) }}</textarea>
                    @error('deskripsi')<div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label class="full" style="flex-direction: row; align-items: center; gap: 10px">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active)) style="width: auto">
                    <span>Aktif</span>
                </label>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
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
                    return;
                }

                img.src = URL.createObjectURL(file);
                preview.hidden = false;
            });
        });
    </script>
@endsection
