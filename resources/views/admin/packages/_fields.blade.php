{{--
    Field form paket travel — dipakai 4 tempat: modal Tambah & Edit di halaman
    Paket, plus halaman create & edit terpisah.

    Parameter:
      $editing          = paket yang diedit (null saat tambah)
      $useOld           = tampilkan old() + pesan error (nyalakan hanya untuk
                          form yang tadi gagal validasi)
      $kategoriOptions, $opsiMakanOptions, $vehicleOptions = pilihan dropdown

    Catatan foto: input file tidak bisa diisi dari old(), jadi preview selalu
    mulai dari foto lama / kosong. Opsi "hapus foto" pakai data-show-when supaya
    hanya tampil untuk baris yang fotonya ada.
--}}
@php
    $editing = $editing ?? null;
    $useOld = $useOld ?? true;
    $hasFoto = (bool) $editing?->foto_destinasi_url;

    // old() dulu (kalau form ini tadi gagal validasi), lalu data paket
    $val = fn ($key, $default = null) => $useOld ? old($key, $default) : $default;
@endphp

<label class="full">
    Nama Paket <span style="color: #dc2626">*</span>
    <input name="nama_paket" value="{{ $val('nama_paket', $editing?->nama_paket) }}" required>
    @if ($useOld)
        @error('nama_paket')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Kategori <span style="color: #dc2626">*</span>
    <select name="kategori" required>
        <option value="">Pilih kategori</option>
        @foreach ($kategoriOptions as $value => $label)
            <option value="{{ $value }}" @selected($val('kategori', $editing?->kategori) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($useOld)
        @error('kategori')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Harga per Orang / Harga Mulai Dari (Rp) <span style="color: #dc2626">*</span>
    <input type="number" name="harga_per_orang" value="{{ $val('harga_per_orang', $editing?->harga_per_orang) }}" min="0" step="1000" required>
    <small class="muted">Untuk Custom Travel, isi dengan harga mulai dari.</small>
    @if ($useOld)
        @error('harga_per_orang')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Estimasi Harga Maksimum (Rp)
    <input type="number" name="harga_estimasi_max" value="{{ $val('harga_estimasi_max', $editing?->harga_estimasi_max) }}" min="0" step="1000">
    <small class="muted">Khusus Custom Travel. Kosongkan jika hanya ada satu estimasi harga.</small>
    @if ($useOld)
        @error('harga_estimasi_max')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Opsi Makan
    <select name="opsi_makan">
        <option value="">Tidak ada</option>
        @foreach ($opsiMakanOptions as $value => $label)
            <option value="{{ $value }}" @selected($val('opsi_makan', $editing?->opsi_makan) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($useOld)
        @error('opsi_makan')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Minimal Peserta
    <input type="number" name="minimal_peserta" value="{{ $val('minimal_peserta', $editing?->minimal_peserta) }}" min="1">
    @if ($useOld)
        @error('minimal_peserta')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Tingkat Budget
    <input type="number" name="tingkat_budget" value="{{ $val('tingkat_budget', $editing?->tingkat_budget) }}" min="1">
    @if ($useOld)
        @error('tingkat_budget')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Kendaraan
    <select name="vehicle_id">
        <option value="">— Tanpa kendaraan —</option>
        @foreach ($vehicleOptions as $vehicle)
            <option value="{{ $vehicle->id }}" @selected((int) $val('vehicle_id', $editing?->vehicle_id) === $vehicle->id)>
                {{ $vehicle->nama }} ({{ $vehicle->tipe }}{{ $vehicle->kapasitas ? ' · ' . $vehicle->kapasitas . ' kursi' : '' }})
            </option>
        @endforeach
    </select>
    <small class="muted">Kendaraan dikelola di menu Kendaraan — belum ada? Tambah dulu di sana.</small>
    @if ($useOld)
        @error('vehicle_id')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Nama Hotel
    <input name="nama_hotel" value="{{ $val('nama_hotel', $editing?->nama_hotel) }}">
    @if ($useOld)
        @error('nama_hotel')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Kategori Hotel (Bintang)
    <input type="number" name="kategori_hotel" value="{{ $val('kategori_hotel', $editing?->kategori_hotel) }}" min="1" max="5">
    @if ($useOld)
        @error('kategori_hotel')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Foto Destinasi Wisata (JPG, PNG, WebP)
    <input type="file" name="foto_destinasi" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-foto-input>
    <small class="muted">
        @if ($editing)
            Format JPG, JPEG, PNG, atau WebP, maksimal 4 MB. Unggah file baru untuk mengganti foto lama.
        @else
            Format JPG, JPEG, PNG, atau WebP, maksimal 4 MB. Foto ini tampil di katalog customer.
        @endif
    </small>
    @if ($useOld)
        @error('foto_destinasi')<div class="form-error">{{ $message }}</div>@enderror
    @endif
    <div class="foto-preview" data-foto-preview @unless($hasFoto) hidden @endunless>
        <img @if ($hasFoto) src="{{ $editing->foto_destinasi_url }}" @endif
            alt="Foto destinasi {{ $editing?->nama_paket }}">
    </div>
</label>

{{-- opsi hapus foto — hanya tampil kalau paket punya foto
     (hidden dari server + data-show-when saat modal Edit dibuka) --}}
<div class="full" data-show-when="has_foto=1" @unless($hasFoto) hidden @endunless>
    <label style="flex-direction: row; align-items: center; gap: 10px; display: flex">
        <input type="checkbox" name="hapus_foto" value="1" @checked($val('hapus_foto')) style="width: auto">
        <span>Hapus foto destinasi saat ini</span>
    </label>
</div>

<label class="full">
    Deskripsi Paket
    <textarea name="deskripsi" rows="5">{{ $val('deskripsi', $editing?->deskripsi) }}</textarea>
    @if ($useOld)
        @error('deskripsi')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full" style="flex-direction: row; align-items: center; gap: 10px">
    <input type="checkbox" name="is_active" value="1" @checked($val('is_active', $editing?->is_active ?? true)) style="width: auto">
    <span>Aktifkan paket ini</span>
</label>
