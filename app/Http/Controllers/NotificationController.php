<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/**
 * Halaman & aksi notifikasi in-app (bell) untuk customer & admin.
 */
class NotificationController extends Controller
{
    /**
     * Daftar semua notifikasi user yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            // maks 10 per halaman + tombol halaman di bawah, sama seperti
            // daftar data panel admin (lihat Controller::PER_PAGE)
            'notifications' => $user->notifications()
                ->latest()
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'unreadCount' => $user->notifications()->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Tandai satu notifikasi sudah dibaca.
     */
    public function markRead(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $this->pastikanMilikUser($request, $notification);
        $notification->markAsRead();

        return back()->with('info', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Tandai semua notifikasi sudah dibaca.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    /** Notifikasi orang lain tidak boleh diakses — balas 404. */
    private function pastikanMilikUser(Request $request, DatabaseNotification $notification): void
    {
        $user = $request->user();

        abort_unless(
            $notification->notifiable_type === $user->getMorphClass()
                && (int) $notification->notifiable_id === (int) $user->getKey(),
            404
        );
    }
}
