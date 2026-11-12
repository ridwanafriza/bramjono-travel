/**
 * Jam + tanggal live di header panel admin & superadmin.
 *
 * Dipakai layouts/admin.blade.php saja (navbar customer/publik sengaja
 * tidak memakainya). Elemen yang diisi:
 *
 *     <span data-clock-date></span>   -> Kamis, 12 November 2026
 *     <span data-clock-time></span>   -> 03:08:31
 *
 * Tanggal pakai locale id-ID (supaya nama hari/bulan bahasa Indonesia),
 * jam sengaja disusun manual HH:MM:SS — Intl untuk id-ID memakai pemisah
 * titik (03.08.31) dan itu tidak sama dengan format jam di tempat lain.
 *
 * Nilai awal sudah dirender server-side di Blade; script ini cuma
 * menyegarkannya tiap detik supaya tidak ada lompatan saat halaman dibuka.
 */
(function () {
  "use strict";

  var dateNodes = document.querySelectorAll("[data-clock-date]");
  var timeNodes = document.querySelectorAll("[data-clock-time]");

  if (!dateNodes.length && !timeNodes.length) return;

  var dateFormatter = new Intl.DateTimeFormat("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  });

  function pad(number) {
    return number < 10 ? "0" + number : String(number);
  }

  function render() {
    var now = new Date();
    var dateText = dateFormatter.format(now);
    var timeText = pad(now.getHours()) + ":" + pad(now.getMinutes()) + ":" + pad(now.getSeconds());

    for (var i = 0; i < dateNodes.length; i++) dateNodes[i].textContent = dateText;
    for (var j = 0; j < timeNodes.length; j++) timeNodes[j].textContent = timeText;
  }

  render();
  setInterval(render, 1000);
})();
