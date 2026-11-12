{{--
    Modal konfirmasi global — dipanggil sekali di layout, dipakai semua halaman
    (mis. hapus data, logout) supaya seragam, bukan confirm() browser.

    Pakai pada tombol submit di dalam form:
        <button type="submit" class="btn btn-danger"
            data-modal-open="modal-confirm"
            data-confirm="Yakin hapus paket X?">Hapus</button>

    data-confirm-label="Ya, Lanjutkan" untuk ganti teks tombol (default "Ya, Hapus").
    Tombol "Ya" akan menjalankan form yang punya tombol tadi.
--}}
<x-modal id="modal-confirm" title="Konfirmasi">
    <p data-confirm-message style="margin: 0; color: var(--muted); white-space: pre-line">
        Yakin melanjutkan tindakan ini?
    </p>

    <div class="modal-actions">
        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
        <button type="button" class="btn btn-danger" data-confirm-submit>Ya, Hapus</button>
    </div>
</x-modal>
