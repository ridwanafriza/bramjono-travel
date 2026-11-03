{{--
    Toast notifikasi global — dipakai layouts/app (halaman publik) &
    layouts/admin (panel admin/superadmin).

    Konvensi controller (fitur baru tinggal pakai ini, view tidak perlu diubah):
        return back()->with('success', 'Data berhasil disimpan.');
        return back()->with('error', 'Terjadi kesalahan.');
        return redirect()->route(...)->with('info', 'Pesan singkat.');

    Query ?status= tetap didukung untuk halaman lama (auth).
--}}
@php
    $toast = null;

    if (session('success')) {
        $toast = ['type' => 'success', 'message' => session('success')];
    } elseif (session('error')) {
        $toast = ['type' => 'error', 'message' => session('error')];
    } elseif (session('info')) {
        $toast = ['type' => 'info', 'message' => session('info')];
    } else {
        $statusMap = [
            'login_success' => ['type' => 'success', 'message' => 'Berhasil masuk! Selamat datang kembali.'],
            'register_success' => ['type' => 'success', 'message' => 'Pendaftaran berhasil! Silakan masuk dengan akun kamu.'],
            'logout_success' => ['type' => 'info', 'message' => 'Kamu sudah keluar. Sampai jumpa!'],
            'reset_success' => ['type' => 'success', 'message' => 'Password berhasil diganti! Silakan masuk dengan password baru.'],
            'reset_link_sent' => ['type' => 'success', 'message' => 'Tautan reset password sudah dikirim ke email kamu. Cek inbox (atau folder spam).'],
        ];
        $toast = $statusMap[request()->query('status')] ?? null;
    }
@endphp

@if ($toast)
    <div id="app-toast" class="app-toast app-toast-{{ $toast['type'] }}" role="status" data-autohide="4000">
        <span class="app-toast-icon" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor">
                @if ($toast['type'] === 'success')
                    <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0L3.3 9.7a1 1 0 1 1 1.4-1.4l3.3 3.3 6.8-6.8a1 1 0 0 1 1.4 0z" clip-rule="evenodd" />
                @elseif ($toast['type'] === 'error')
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16zm3.7-9.3a1 1 0 0 0-1.4-1.4L10 8.6 7.7 6.3a1 1 0 0 0-1.4 1.4L8.6 10l-2.3 2.3a1 1 0 1 0 1.4 1.4L10 11.4l2.3 2.3a1 1 0 0 0 1.4-1.4L11.4 10l2.3-2.3z" clip-rule="evenodd" />
                @else
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16zm.75-11.25a.75.75 0 0 0-1.5 0v.5a.75.75 0 0 0 1.5 0v-.5zM10 9a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 9z" clip-rule="evenodd" />
                @endif
            </svg>
        </span>
        <p>{{ $toast['message'] }}</p>
        <button type="button" onclick="document.getElementById('app-toast')?.remove()" aria-label="Tutup">&times;</button>
    </div>
    <script>
        (function () {
            var toast = document.getElementById('app-toast');
            if (!toast) return;
            setTimeout(function () { toast.remove(); }, Number(toast.dataset.autohide) || 4000);
            var url = new URL(window.location);
            if (url.searchParams.has('status')) {
                url.searchParams.delete('status');
                window.history.replaceState({}, '', url);
            }
        })();
    </script>
@endif
