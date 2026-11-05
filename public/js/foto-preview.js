/*
 * Pratinjau foto sebelum diunggah (form paket travel).
 * [data-foto-input] = input file, [data-foto-preview] = kotak preview <img>.
 */

document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-foto-input]").forEach(function (input) {
    input.addEventListener("change", function () {
      var preview = input.parentElement.querySelector("[data-foto-preview]");
      var img = preview ? preview.querySelector("img") : null;
      var file = input.files && input.files[0];

      if (!preview || !img) return;

      if (!file) {
        // file dibatalkan > sembunyikan pratinjau lagi
        preview.hidden = true;
        img.removeAttribute("src");
        return;
      }

      img.src = URL.createObjectURL(file);
      preview.hidden = false;
    });
  });
});
