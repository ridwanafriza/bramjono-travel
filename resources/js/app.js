// toggle menu mobile di navbar — klik tombol hamburger, nav-nya muncul/hilang
document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => {
    document.querySelector('[data-nav-menu]')?.classList.toggle('hidden');
});
