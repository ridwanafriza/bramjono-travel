/*
  Icon mata lihat/sembunyikan password (ikon Lucide: eye / eye-off).

  Dipakai layouts/app (register, login, profil customer) dan
  layouts/admin (profil admin & superadmin) — sengaja dibuat terpisah
  dari js/app.js karena layout admin tidak memuat app.js.

  Cara pakai di blade:
    <span class="field-wrap">
      <input type="password" ...>
      <button type="button" class="pw-toggle" data-pw-toggle
              aria-label="Tampilkan password" title="Tampilkan password">
        <i data-lucide="eye"></i>
      </button>
    </span>
*/
(function () {
  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  }

  function togglePassword(btn) {
    var wrap = btn.parentElement;
    var input = wrap ? wrap.querySelector("input") : null;
    if (!input) return;

    var willShow = input.type === "password";
    input.type = willShow ? "text" : "password";

    var label = willShow ? "Sembunyikan password" : "Tampilkan password";
    btn.setAttribute("aria-label", label);
    btn.setAttribute("title", label);

    // ikon hasil createIcons sudah berupa <svg data-lucide>, jadi ganti dengan
    // <i data-lucide> baru lalu render ulang
    btn.innerHTML = '<i data-lucide="' + (willShow ? "eye-off" : "eye") + '"></i>';
    refreshIcons();
  }

  // event delegation: satu listener untuk semua tombol toggle di halaman
  document.addEventListener("click", function (e) {
    var btn = e.target && e.target.closest ? e.target.closest("[data-pw-toggle]") : null;
    if (!btn) return;
    e.preventDefault(); // jangan sampai mengaktifkan <label> di sekitarnya
    togglePassword(btn);
  });

  // render ikon awal (aman dipanggil dua kali, createIcons idempoten)
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", refreshIcons);
  } else {
    refreshIcons();
  }
})();
