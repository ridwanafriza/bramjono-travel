<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\DpReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji halaman & aksi notifikasi in-app (bell).
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeNotification(User $user, array $data = []): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => DpReminderNotification::class,
            'data' => array_merge([
                'kind' => 'h3',
                'booking_id' => 1,
                'kode' => 'BRM-00001',
                'title' => 'Pengingat Pelunasan DP (H-3)',
                'message' => 'Sisa pelunasan Rp 500.000. Batas H-2.',
                'url' => '/pesanan',
            ], $data),
        ]);
    }

    public function test_notification_page_lists_own_notifications(): void
    {
        $user = User::factory()->create();
        $this->makeNotification($user);
        $this->makeNotification($user, ['title' => 'Booking Hangus Otomatis (DP)']);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pengingat Pelunasan DP (H-3)')
            ->assertSee('Booking Hangus Otomatis (DP)')
            ->assertSee('2 notifikasi belum dibaca');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_mark_one_notification_as_read(): void
    {
        $user = User::factory()->create();
        $this->makeNotification($user);
        $notification = $user->notifications()->first();

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->put(route('notifications.read', $notification))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $this->makeNotification($user);
        $this->makeNotification($user);

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->put(route('notifications.readAll'))
            ->assertRedirect(route('notifications.index'));

        $this->assertSame(0, $user->notifications()->whereNull('read_at')->count());
    }

    public function test_cannot_mark_other_users_notification(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $this->makeNotification($owner);
        $notification = $owner->notifications()->first();

        $this->actingAs($intruder)
            ->put(route('notifications.read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_bell_shows_in_navbar_for_logged_in_user(): void
    {
        $user = User::factory()->create();
        $this->makeNotification($user);

        $this->actingAs($user)
            ->get(route('booking.history'))
            ->assertOk()
            ->assertSee('notifBellBtn', false)
            ->assertSee('Pengingat Pelunasan DP (H-3)');
    }
}
