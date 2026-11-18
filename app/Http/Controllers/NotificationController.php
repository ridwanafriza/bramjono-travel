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
        // 50 notif terakhir saja, tanpa pagination biar gayanya sama style.css
        'notifications' => $user->notifications()->latest()->take(50)->get(),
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
