{{--
    Modal generik panel admin — dipakai semua modul input lewat modal.

    Pakai:
        <x-modal id="modal-create" title="Tambah Data" :wide="true" :auto-open="...">
            <form ...> ... isi form + tombol aksi ... </form>
        </x-modal>

    id = id modal (wajib unik), title = judul, wide = kartu lebar (760px),
    auto-open = langsung terbuka saat halaman dimuat (untuk redirect ?modal=).

    Tombol pembuka: data-modal-open="modal-create", data-action + data-form
    untuk Edit per baris tabel (lihat public/js/modal.js).
    Menutup: [data-modal-close], klik area gelap, atau Esc.
--}}
@props([
    'id',
    'title' => '',
    'wide' => false,
    'autoOpen' => false,
])

<div {{ $attributes->merge(['class' => 'modal']) }} id="{{ $id }}" role="dialog"
    aria-modal="true" aria-labelledby="{{ $id }}-title" aria-hidden="true"
    @if ($autoOpen) data-modal-auto-open @endif>
    <div class="modal-card{{ $wide ? ' modal-card--wide' : '' }}">
        <div class="modal-head">
            <h3 id="{{ $id }}-title">{{ $title }}</h3>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup modal">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="modal-body">
            {{ $slot }}
        </div>
    </div>
</div>
