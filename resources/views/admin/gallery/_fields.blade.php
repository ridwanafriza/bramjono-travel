{{--
    Field form Galeri — dipakai modal Tambah & Edit di halaman index.

    Parameter:
      $editing      = item yang diedit (null saat tambah / saat modal edit
                      dibuka lewat JS sebelum ?modal=edit)
      $useOld       = tampilkan old() + pesan error (hanya form yang tadi
                      gagal validasi)
      $requirePhoto = foto wajib diisi (true untuk modal Tambah)

    Foto wajib gambar (JPG/JPEG/PNG/WebP); saat edit, file baru opsional
    (foto lama dipertahankan).
--}}
@php
    $editing = $editing ?? null;
    $useOld = $useOld ?? true;
    $requirePhoto = $requirePhoto ?? ! $editing;
    $hasFoto = (bool) $editing?->foto_url;

    $val = fn ($key, $default = null) => $useOld ? old($key, $default) : $default;
@endphp

<label class="full">
    Judul <span style="color: #dc2626">*</span>
    <input name="judul" value="{{ $val('judul', $editing?->judul) }}" required>
    @if ($useOld)
        @error('judul')<div class="form-error">{{ $message }}</div>@enderror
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
    Urutan Tampil
    <input type="number" name="urutan" value="{{ $val('urutan', $editing?->urutan ?? 0) }}" min="0">
    <small class="muted">Angka kecil tampil lebih dulu.</small>
    @if ($useOld)
        @error('urutan')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Deskripsi
    <textarea name="deskripsi" rows="3">{{ $val('deskripsi', $editing?->deskripsi) }}</textarea>
    @if ($useOld)
        @error('deskripsi')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Foto (JPG/JPEG/PNG/WebP) @if ($requirePhoto)<span style="color: #dc2626">*</span>@endif
    <input type="file" name="foto"
        accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
        data-foto-input @if ($requirePhoto) required @endif>
    <small class="muted">
        Format JPG, JPEG, PNG, atau WebP, maksimal 4 MB.
        @if (! $requirePhoto) Unggah file baru untuk mengganti foto lama. @endif
    </small>
    @if ($useOld)
        @error('foto')<div class="form-error">{{ $message }}</div>@enderror
    @endif
    <div class="foto-preview" data-foto-preview @unless($hasFoto) hidden @endunless>
        <img @if ($hasFoto) src="{{ $editing->foto_url }}" @endif alt="Foto galeri">
    </div>
</label>

<label class="full" style="flex-direction: row; align-items: center; gap: 10px">
    <input type="checkbox" name="is_active" value="1" @checked($val('is_active', $editing?->is_active ?? true)) style="width: auto">
    <span>Tampilkan di halaman galeri</span>
</label>
