/**
 * Modal generik panel admin.
 *
 * Buka   : elemen dengan data-modal-open="<id-modal>"
 *          - data-form='{"field":"nilai",...}'  → isi otomatis field di modal
 *          - data-action="/admin/..."           → ganti action form
 *          - data-confirm="Pesan"               → modal konfirmasi
 * Tutup  : [data-modal-close], klik area gelap, atau tombol Esc
 * Auto   : data-modal-auto-open langsung buka modal
 *          (dipakai setelah validasi gagal, controller redirect ?modal=...)
 *
 * Elemen [data-show-when="field=nilai"] hanya tampil kalau data-form
 * membawa nilai itu — mis. opsi "hapus foto" cuma muncul untuk baris
 * yang fotonya ada (data-form={"has_foto":1}).
 */
(function () {
  "use strict";

  // form yang akan dijalankan saat tombol "Ya" pada modal konfirmasi ditekan
  var pendingConfirmForm = null;
  var pendingConfirmTrigger = null;

  function fillForm(form, data) {
    if (!form) return;
    Object.keys(data).forEach(function (name) {
      var field = form.elements.namedItem(name);
      if (!field) return;
      if (field.type === "checkbox") {
        field.checked = !!data[name];
        return;
      }
      field.value = data[name] == null ? "" : data[name];
    });
  }

  function applyShowWhen(modal, data) {
    modal.querySelectorAll("[data-show-when]").forEach(function (el) {
      var parts = el.getAttribute("data-show-when").split("=");
      var actual = data[parts[0]];
      el.hidden = String(actual == null ? "" : actual) !== parts[1];
    });
  }

  function openModal(modal, trigger) {
    if (!modal) return;

    var form = modal.querySelector("form");

    // tombol Edit bawa data baris, isi form dulu sebelum tampil
    if (trigger && trigger.dataset.form && form) {
      try {
        var data = JSON.parse(trigger.dataset.form);
        fillForm(form, data);
        applyShowWhen(modal, data);

        // pratinjau foto: src <img> diisi dari data-form (foto_url)
        var fotoBox = modal.querySelector("[data-foto-preview]");
        var fotoImg = fotoBox ? fotoBox.querySelector("img") : null;
        if (fotoImg && Object.prototype.hasOwnProperty.call(data, "foto_url")) {
          if (data.foto_url) {
            fotoImg.src = data.foto_url;
            fotoBox.hidden = false;
          } else {
            fotoImg.removeAttribute("src");
            fotoBox.hidden = true;
          }
        }
      } catch (error) {
        console.warn("Modal: data-form tidak valid JSON.", error);
      }
    }
    if (trigger && trigger.dataset.action && form) {
      form.action = trigger.dataset.action;
    }

    // modal konfirmasi: isi pesan dari pemicu & ingat form yang mau dijalankan
    if (trigger && trigger.dataset.confirm) {
      var message = modal.querySelector("[data-confirm-message]");
      if (message) message.textContent = trigger.dataset.confirm;

      var okButton = modal.querySelector("[data-confirm-submit]");
      if (okButton) okButton.textContent = trigger.dataset.confirmLabel || "Ya, Hapus";

      pendingConfirmForm = trigger.form || null;
      pendingConfirmTrigger = trigger;
    }

    modal.classList.add("show");
    modal.setAttribute("aria-hidden", "false");

    var firstField = modal.querySelector("select, input, textarea") || modal.querySelector("[data-modal-close]");
    if (firstField) firstField.focus({ preventScroll: true });
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove("show");
    modal.setAttribute("aria-hidden", "true");

    if (modal.querySelector("[data-confirm-submit]")) {
      pendingConfirmForm = null;
      if (pendingConfirmTrigger) pendingConfirmTrigger.focus({ preventScroll: true });
      pendingConfirmTrigger = null;
    }
  }

  document.addEventListener("click", function (event) {
    if (!(event.target instanceof Element)) return;

    // tombol "Ya" pada modal konfirmasi → jalankan form yang memicunya
    var confirmButton = event.target.closest("[data-confirm-submit]");
    if (confirmButton) {
      event.preventDefault();
      var formToSubmit = pendingConfirmForm;
      pendingConfirmForm = null;
      closeModal(confirmButton.closest(".modal"));
      if (formToSubmit) formToSubmit.requestSubmit();
      return;
    }

    var opener = event.target.closest("[data-modal-open]");
    if (opener) {
      event.preventDefault();
      if (opener.dataset.confirm && opener.form && !opener.form.reportValidity()) return;
      openModal(document.getElementById(opener.getAttribute("data-modal-open")), opener);
      return;
    }

    var closer = event.target.closest("[data-modal-close]");
    if (closer) {
      closeModal(closer.closest(".modal"));
      return;
    }

    if (event.target.classList.contains("modal")) {
      closeModal(event.target);
    }
  });

  document.addEventListener("keydown", function (event) {
    if (event.key !== "Escape") return;
    document.querySelectorAll(".modal.show").forEach(closeModal);
  });

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-modal-auto-open]").forEach(function (modal) {
      openModal(modal);
    });
  });
})();
