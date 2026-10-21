/* =========================================================
   Bramjono Transwisata - JS halaman statis (public/*.html)
   Menu, modal, filter, dan state login (login & register
   sendiri ditangani form blade di /login & /register)
   ========================================================= */

/* ------------------------- util ------------------------- */

function currentPage() {
    var path = window.location.pathname.split('/').pop();
    return path || 'index.html';
}

function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
}

function formError(form, message) {
    if (!form) return;
    var box = form.querySelector('.form-error');
    if (!box) {
        box = document.createElement('div');
        box.className = 'form-error';
        form.insertBefore(box, form.firstChild);
    }
    box.textContent = message;
}

function clearFormError(form) {
    var box = form && form.querySelector('.form-error');
    if (box) box.remove();
}

function setBusy(button, busy) {
    if (!button) return;
    if (busy) {
        button.dataset.label = button.textContent;
        button.disabled = true;
        button.textContent = 'Memproses...';
    } else {
        button.disabled = false;
        if (button.dataset.label) button.textContent = button.dataset.label;
    }
}

/* ------------------------- menu & sidebar ------------------------- */

function toggleMenu() {
    var nav = document.querySelector('.nav-links');
    if (!nav) return;
    var open = !nav.classList.contains('open');
    nav.classList.toggle('open', open);
    nav.classList.toggle('hidden', !open);
}

function toggleSidebar() {
    var side = document.querySelector('.sidebar');
    if (side) side.classList.toggle('open');
}

/* ------------------------- modal ------------------------- */

var modalActionHandler = null;

function openModal(title, body, actionLabel, onAction) {
    var modal = document.getElementById('modal');
    if (!modal) {
        window.alert(typeof body === 'string' ? body : '');
        return false;
    }

    var titleEl = modal.querySelector('[data-modal-title]');
    var bodyEl = modal.querySelector('[data-modal-body]');
    var actionEl = modal.querySelector('[data-modal-action]');

    if (titleEl) titleEl.textContent = title || 'Konfirmasi';
    if (bodyEl) {
        if (typeof body === 'string') bodyEl.textContent = body;
        else bodyEl.innerHTML = body || '';
    }
    if (actionEl) actionEl.textContent = actionLabel || 'Tutup';

    modalActionHandler = typeof onAction === 'function' ? onAction : null;
    modal.classList.add('open');
    refreshIcons();
    return false;
}

function closeModal() {
    var modal = document.getElementById('modal');
    if (modal) modal.classList.remove('open');
    modalActionHandler = null;
}

function demoAction(message) {
    return openModal('Informasi', message, 'Tutup');
}

/* ------------------------- toast notifikasi ------------------------- */

var TOAST_MAP = {
    login_success: ['success', 'Berhasil masuk! Selamat datang kembali.'],
    register_success: ['success', 'Pendaftaran berhasil! Kamu sudah otomatis masuk.'],
    logout_success: ['info', 'Kamu sudah keluar. Sampai jumpa!'],
    reset_success: ['success', 'Password berhasil diganti! Silakan masuk dengan password baru.'],
};

function showToast(type, message) {
    var toast = document.createElement('div');
    toast.className = 'app-toast app-toast-' + type;
    toast.innerHTML =
        '<span class="app-toast-icon">' +
        (type === 'success'
            ? '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.3 3.3 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>'
            : '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v.5a.75.75 0 001.5 0v-.5zM10 9a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 9z" clip-rule="evenodd"/></svg>') +
        '</span><p>' + message + '</p>' +
        '<button type="button" aria-label="Tutup">&times;</button>';
    toast.querySelector('button').addEventListener('click', function () {
        toast.remove();
    });
    document.body.appendChild(toast);
    setTimeout(function () {
        if (toast.parentNode) toast.remove();
    }, 4000);
}

function initToast() {
    var params = new URLSearchParams(window.location.search);
    var status = params.get('status');
    if (status && TOAST_MAP[status]) {
        showToast(TOAST_MAP[status][0], TOAST_MAP[status][1]);
        params.delete('status');
        var query = params.toString();
        window.history.replaceState(
            {},
            '',
            window.location.pathname + (query ? '?' + query : '') + window.location.hash
        );
    }
}

/* ------------------------- csrf + request ------------------------- */

var csrfToken = null;

async function getCsrfToken(force) {
    if (csrfToken && !force) return csrfToken;
    var res = await fetch('/api/csrf', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    var data = await res.json();
    csrfToken = data.token;
    return csrfToken;
}

async function apiSend(method, url, payload, attempt) {
    attempt = attempt || 0;
    var token = await getCsrfToken(attempt > 0);
    var body = new URLSearchParams();
    body.append('_token', token);
    Object.keys(payload || {}).forEach(function (key) {
        var value = payload[key];
        if (value !== undefined && value !== null) body.append(key, value);
    });

    var res = await fetch(url, {
        method: method,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        },
        body: body.toString(),
        credentials: 'same-origin',
    });

    var text = await res.text();
    var data = null;
    try {
        data = JSON.parse(text);
    } catch (e) {
        data = null;
    }

    // token kedaluwarsa -> ambil token baru lalu coba sekali lagi
    if (res.status === 419 && attempt < 1) {
        return apiSend(method, url, payload, attempt + 1);
    }

    return {
        ok: res.ok,
        status: res.status,
        data: data,
        isJson: data !== null,
    };
}

function errorText(result) {
    if (result.status === 419) return 'Sesi berakhir. Muat ulang halaman lalu coba lagi.';
    if (result.data && result.data.message) return result.data.message;
    if (result.data && result.data.errors) {
        return Object.keys(result.data.errors)
            .map(function (key) {
                return result.data.errors[key].join(' ');
            })
            .join(' ');
    }
    return 'Permintaan gagal diproses. Coba lagi.';
}

/* ------------------------- profil ------------------------- */

async function handleProfileSave(form) {
    var button = form.querySelector('button[type="submit"]');
    var name = form.querySelector('[data-user="name"]');
    var wa = form.querySelector('[data-user="wa"]');
    var email = form.querySelector('[data-user="email"]');

    clearFormError(form);
    setBusy(button, true);

    try {
        var result = await apiSend('PUT', '/me', {
            name: name ? name.value.trim() : '',
            phone: wa ? wa.value.trim() : '',
            email: email ? email.value.trim() : '',
        });

        if (result.ok) {
            if (result.data && result.data.user) fillUser(result.data.user);
            openModal(
                'Tersimpan',
                'Perubahan profil berhasil disimpan.',
                'Tutup'
            );
            return false;
        }

        openModal('Gagal menyimpan', errorText(result), 'Tutup');
    } catch (e) {
        openModal(
            'Gagal menyimpan',
            'Tidak bisa terhubung ke server. Pastikan `php artisan serve` sedang jalan.',
            'Tutup'
        );
    } finally {
        setBusy(button, false);
    }

    return false;
}

/* ------------------------- submit form generik ------------------------- */

function submitDemoForm(event, message) {
    event.preventDefault();

    var form = event.target;

    if (currentPage() === 'profile.html') {
        handleProfileSave(form);
        return false;
    }

    openModal('Berhasil', (message || '').trim(), 'Tutup');
    return false;
}

/* ------------------------- filter paket & galeri ------------------------- */

function filterCards() {
    var search = document.getElementById('searchPackage');
    var type = document.getElementById('typeFilter');
    var keyword = search ? search.value.toLowerCase().trim() : '';
    var typeValue = type ? type.value : 'all';

    document.querySelectorAll('.package-grid .card').forEach(function (card) {
        var text = card.textContent.toLowerCase();
        var cardType = card.getAttribute('data-package') || '';
        var matchKeyword = !keyword || text.indexOf(keyword) !== -1;
        var matchType = typeValue === 'all' || cardType === typeValue;
        card.style.display = matchKeyword && matchType ? '' : 'none';
    });
}

function initGalleryFilter() {
    var tabs = document.querySelectorAll('[data-gallery-filter]');
    if (!tabs.length) return;

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) {
                t.classList.remove('active');
            });
            tab.classList.add('active');

            var filter = tab.getAttribute('data-gallery-filter');
            document.querySelectorAll('[data-gallery]').forEach(function (item) {
                var show = filter === 'all' || item.getAttribute('data-gallery') === filter;
                item.style.display = show ? '' : 'none';
            });
        });
    });
}

/* ------------------------- total booking ------------------------- */

function initBookingSummary() {
    var participant = document.getElementById('participant');
    var unitPrice = document.getElementById('unitPrice');
    if (!participant) return;

    function update() {
        var qty = Math.max(1, parseInt(participant.value, 10) || 1);
        var price = unitPrice ? parseInt(unitPrice.value, 10) || 0 : 0;
        var total = price * qty;

        var summary = document.getElementById('participantSummary');
        var totalEl = document.getElementById('totalPrice');
        if (summary) summary.textContent = qty + ' orang';
        if (totalEl) totalEl.textContent = total.toLocaleString('id-ID');
    }

    participant.addEventListener('input', update);
    update();
}

/* ------------------------- auth ------------------------- */

var AUTH = { authenticated: false, user: null };

function initialsOf(name) {
    return (name || '')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(function (word) {
            return word.charAt(0).toUpperCase();
        })
        .join('');
}

function fillUser(user) {
    document.querySelectorAll('[data-user]').forEach(function (el) {
        var key = el.getAttribute('data-user');
        var value =
            key === 'initials'
                ? initialsOf(user.name)
                : key === 'wa'
                  ? user.phone
                  : user[key];

        if (value === undefined || value === null) return;

        if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') el.value = value;
        else el.textContent = value;
    });
}

function fillNavUser(user) {
    if (!user) return;

    // link Panel hanya untuk admin / superadmin
    var panel = document.querySelector('[data-panel]');
    if (panel) {
        if (user.role === 'superadmin') {
            panel.href = 'superadmin.html';
            panel.hidden = false;
        } else if (user.role === 'administrator' || user.role === 'admin') {
            panel.href = 'admin.html';
            panel.hidden = false;
        }
    }
}

function isAdminPage() {
    var page = currentPage();
    return page === 'admin.html' || page.indexOf('admin-') === 0;
}

function fillAdminChrome() {
    if (!AUTH.authenticated || !AUTH.user) return;
    if (!isAdminPage() && currentPage() !== 'superadmin.html') return;

    document.querySelectorAll('.admin-user span:first-child').forEach(function (el) {
        el.textContent = AUTH.user.name || el.textContent;
    });
    document.querySelectorAll('.admin-avatar').forEach(function (el) {
        el.textContent = initialsOf(AUTH.user.name);
    });

    var sidebar = document.querySelector('.sidebar');
    if (sidebar && !sidebar.querySelector('[data-logout]')) {
        var link = document.createElement('a');
        link.className = 'side-link';
        link.href = '#';
        link.setAttribute('data-logout', '');
        link.innerHTML =
            '<i data-lucide="log-out"></i><span>Keluar</span>';
        sidebar.appendChild(link);
        refreshIcons();
    }
}

async function logout(event) {
    if (event) event.preventDefault();

    try {
        await apiSend('POST', '/logout', {});
    } catch (e) {
        // tetap dianggap keluar di sisi client
    }

    window.location.href = 'index.html?status=logout_success';
    return false;
}

function bookingStatusLabel(status) {
    var map = {
        menunggu_verifikasi: ['Menunggu Verifikasi', 'orange'],
        disetujui: ['Disetujui', 'green'],
        ditolak: ['Ditolak', 'orange'],
        dibatalkan: ['Dibatalkan', 'orange'],
        selesai: ['Selesai', 'green'],
    };
    return map[status] || ['Menunggu Verifikasi', 'orange'];
}

function rupiah(value) {
    var number = parseFloat(value) || 0;
    return 'Rp ' + number.toLocaleString('id-ID');
}

async function loadBookings() {
    var list = document.querySelector('.history-list');
    var loginCard = document.querySelector('.history-login');
    if (!list) return;

    try {
        var res = await fetch('/api/bookings', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) return;

        var data = await res.json();
        var bookings = data.bookings || [];

        if (loginCard) loginCard.hidden = true;
        list.hidden = false;

        if (!bookings.length) {
            list.innerHTML =
                '<div class="form-card history-empty">' +
                '<h2>Belum ada pesanan</h2>' +
                '<p class="muted">Riwayat pesanan kamu akan muncul di sini setelah booking paket pertama.</p>' +
                '<a class="btn btn-primary" href="packages.html">Lihat Paket Wisata</a>' +
                '</div>';
            return;
        }

        list.innerHTML = bookings
            .map(function (booking) {
                var label = bookingStatusLabel(booking.status_booking);
                var date = booking.tanggal || '';
                return (
                    '<div class="history-card">' +
                    '<div>' +
                    '<span class="badge ' + label[1] + '">' + label[0] + '</span>' +
                    '<h3>' + (booking.kode || '-') + ' · ' + (booking.paket || 'Paket Wisata') + '</h3>' +
                    '<p>' + date + ' · ' + booking.jumlah_peserta + ' peserta</p>' +
                    '</div>' +
                    '<strong>' + rupiah(booking.total_harga) + '</strong>' +
                    '</div>'
                );
            })
            .join('');
    } catch (e) {
        // biarkan konten statis kalau endpoint bermasalah
    }
}

async function initAuth() {
    try {
        var res = await fetch('/me', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        AUTH = await res.json();
    } catch (e) {
        AUTH = { authenticated: false, user: null };
    }

    var user = AUTH.authenticated ? AUTH.user : null;
    var page = currentPage();

    document.querySelectorAll('[data-auth="in"]').forEach(function (el) {
        el.hidden = !user;
    });
    document.querySelectorAll('[data-auth="out"]').forEach(function (el) {
        el.hidden = !!user;
    });

    // panel admin/superadmin hanya untuk role yang berhak
    var allowedRoles = ['administrator', 'admin', 'superadmin'];
    if (page === 'superadmin.html' && (!user || user.role !== 'superadmin')) {
        window.location.replace('/login');
        return;
    }
    if (isAdminPage() && (!user || allowedRoles.indexOf(user.role) === -1)) {
        window.location.replace('/login');
        return;
    }

    if (!user) {
        // profil hanya untuk yang sudah login
        if (page === 'profile.html') window.location.replace('/login');
        return;
    }

    fillUser(user);
    fillNavUser(user);
    fillAdminChrome();

    if (page === 'history.html') loadBookings();
}

/* ------------------------- init ------------------------- */

document.addEventListener('DOMContentLoaded', function () {
    refreshIcons();
    initToast();
    initGalleryFilter();
    initBookingSummary();

    // dropdown layanan & pengelola (aman untuk sentuh / klik)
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

        if (event.target.closest('[data-logout]')) {
            logout(event);
        }

        var demoButton = event.target.closest('[data-demo]');
        if (demoButton) demoAction(demoButton.getAttribute('data-demo'));

        // tutup modal
        if (event.target.closest('[data-modal-close]')) {
            closeModal();
            return;
        }

        var actionButton = event.target.closest('[data-modal-action]');
        if (actionButton) {
            if (modalActionHandler) modalActionHandler();
            else closeModal();
            return;
        }

        if (event.target.id === 'modal') closeModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });

    initAuth();
});
