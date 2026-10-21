/* =========================================================
   JS navbar halaman blade (layouts/app) — fungsi yang sama
   dengan public/js/app.js (halaman statis beranda)
   ========================================================= */

function toggleMenu() {
    var nav = document.querySelector('.nav-links');
    if (!nav) return;
    var open = !nav.classList.contains('open');
    nav.classList.toggle('open', open);
    nav.classList.toggle('hidden', !open);
}

// dipanggil dari onclick="toggleMenu()" di markup (script vite = module,
// jadi fungsi harus dilempar ke window dulu)
window.toggleMenu = toggleMenu;

document.addEventListener('DOMContentLoaded', function () {
    // dropdown layanan (aman untuk sentuh / klik) — sama seperti halaman statis
    document.querySelectorAll('.nav-dropdown > button').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            var dropdown = button.parentElement;
            var willOpen = !dropdown.classList.contains('open');
            document.querySelectorAll('.nav-dropdown.open').forEach(function (other) {
                other.classList.remove('open');
            });
            dropdown.classList.toggle('open', willOpen);
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.nav-dropdown')) {
            document.querySelectorAll('.nav-dropdown.open').forEach(function (dropdown) {
                dropdown.classList.remove('open');
            });
        }
    });
});
