{{--
    Field form About — dipakai halaman create & edit terpisah.
    Foto menerima JPG/JPEG/PNG/WebP (validasi juga di controller).
--}}
@php
    $editing = $editing ?? null;
    $useOld = $useOld ?? true;
    $hasFotoHero = (bool) $editing?->foto_hero_url;
    $hasFotoStory = (bool) $editing?->foto_story_url;

    $val = fn ($key, $default = null) => $useOld ? old($key, $default) : $default;
@endphp

<label class="full">
    Judul Hero <span style="color: #dc2626">*</span>
    <input name="hero_judul" value="{{ $val('hero_judul', $editing?->hero_judul) }}" required>
    @if ($useOld)
        @error('hero_judul')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Deskripsi Hero
    <textarea name="hero_deskripsi" rows="3">{{ $val('hero_deskripsi', $editing?->hero_deskripsi) }}</textarea>
    @if ($useOld)
        @error('hero_deskripsi')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Foto Hero (JPG/JPEG/PNG/WebP)
    <input type="file" name="foto_hero" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-foto-input>
    <small class="muted">
        Format JPG, JPEG, PNG, atau WebP, maksimal 4 MB. Tampil sebagai latar bagian atas halaman.
        @if ($editing) Unggah file baru untuk mengganti foto lama. @endif
    </small>
    @if ($useOld)
        @error('foto_hero')<div class="form-error">{{ $message }}</div>@enderror
    @endif
    <div class="foto-preview" data-foto-preview @unless($hasFotoHero) hidden @endunless>
        <img @if ($hasFotoHero) src="{{ $editing->foto_hero_url }}" @endif alt="Foto hero">
    </div>
</label>

@if ($hasFotoHero)
    <div class="full">
        <label style="flex-direction: row; align-items: center; gap: 10px; display: flex">
            <input type="checkbox" name="hapus_foto_hero" value="1" style="width: auto">
            <span>Hapus foto hero saat ini</span>
        </label>
    </div>
@endif

<label class="full">
    Judul Tentang
    <input name="tentang_judul" value="{{ $val('tentang_judul', $editing?->tentang_judul) }}">
    @if ($useOld)
        @error('tentang_judul')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Deskripsi Tentang
    <textarea name="tentang_deskripsi" rows="5">{{ $val('tentang_deskripsi', $editing?->tentang_deskripsi) }}</textarea>
    <small class="muted">Pisahkan paragraf dengan baris kosong.</small>
    @if ($useOld)
        @error('tentang_deskripsi')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Foto Story (JPG/JPEG/PNG/WebP)
    <input type="file" name="foto_story" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-foto-input>
    <small class="muted">
        Format JPG, JPEG, PNG, atau WebP, maksimal 4 MB. Tampil di bagian "Nilai kami".
        @if ($editing) Unggah file baru untuk mengganti foto lama. @endif
    </small>
    @if ($useOld)
        @error('foto_story')<div class="form-error">{{ $message }}</div>@enderror
    @endif
    <div class="foto-preview" data-foto-preview @unless($hasFotoStory) hidden @endunless>
        <img @if ($hasFotoStory) src="{{ $editing->foto_story_url }}" @endif alt="Foto story">
    </div>
</label>

@if ($hasFotoStory)
    <div class="full">
        <label style="flex-direction: row; align-items: center; gap: 10px; display: flex">
            <input type="checkbox" name="hapus_foto_story" value="1" style="width: auto">
            <span>Hapus foto story saat ini</span>
        </label>
    </div>
@endif

<label>
    Tahun Berdiri
    <input name="tahun_berdiri" value="{{ $val('tahun_berdiri', $editing?->tahun_berdiri) }}" placeholder="2020">
    @if ($useOld)
        @error('tahun_berdiri')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Jenis Usaha
    <input name="jenis_usaha" value="{{ $val('jenis_usaha', $editing?->jenis_usaha) }}" placeholder="Travel">
    @if ($useOld)
        @error('jenis_usaha')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Area Layanan
    <input name="area_layanan" value="{{ $val('area_layanan', $editing?->area_layanan) }}" placeholder="Jawa">
    @if ($useOld)
        @error('area_layanan')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Status Usaha
    <input name="status_usaha" value="{{ $val('status_usaha', $editing?->status_usaha) }}" placeholder="Aktif">
    @if ($useOld)
        @error('status_usaha')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Legalitas — NIB
    <textarea name="legalitas_nib" rows="3">{{ $val('legalitas_nib', $editing?->legalitas_nib) }}</textarea>
    @if ($useOld)
        @error('legalitas_nib')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Legalitas — Perizinan Pariwisata
    <textarea name="legalitas_izin" rows="3">{{ $val('legalitas_izin', $editing?->legalitas_izin) }}</textarea>
    @if ($useOld)
        @error('legalitas_izin')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Legalitas — Alamat Operasional
    <textarea name="legalitas_alamat" rows="3">{{ $val('legalitas_alamat', $editing?->legalitas_alamat) }}</textarea>
    @if ($useOld)
        @error('legalitas_alamat')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Judul "Nilai Kami"
    <input name="nilai_judul" value="{{ $val('nilai_judul', $editing?->nilai_judul) }}">
    @if ($useOld)
        @error('nilai_judul')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Deskripsi "Nilai Kami"
    <textarea name="nilai_deskripsi" rows="3">{{ $val('nilai_deskripsi', $editing?->nilai_deskripsi) }}</textarea>
    @if ($useOld)
        @error('nilai_deskripsi')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label class="full">
    Poin "Nilai Kami" (satu poin per baris)
    <textarea name="nilai_poin" rows="4" placeholder="Harga dan detail layanan mudah ditemukan">{{ $val('nilai_poin', $editing?->nilai_poin) }}</textarea>
    @if ($useOld)
        @error('nilai_poin')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>
