<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Kebijakan password baru (perkuatan auth Des 2026, lihat
 * App\Support\PasswordPolicy): sebelumnya cuma min:8 — "12345678" lolos.
 * Sekarang wajib huruf + angka di semua jalur pembuatan/gantian password,
 * plus throttle ganti password (named limiter password-change).
 */
class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function validRegisterData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'password' => 'Kunjungan2026',
            'password_confirmation' => 'Kunjungan2026',
        ], $overrides);
    }

    // ------------------------------------------------------- register

    public function test_register_rejects_password_without_letters(): void
    {
        $this->post('/register', $this->validRegisterData([
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('ms_users', ['email' => 'budi@example.test']);
    }

    public function test_register_rejects_password_without_numbers(): void
    {
        $this->post('/register', $this->validRegisterData([
            'password' => 'katakatakata',
            'password_confirmation' => 'katakatakata',
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('ms_users', ['email' => 'budi@example.test']);
    }

    public function test_register_accepts_password_with_letters_and_numbers(): void
    {
        $this->post('/register', $this->validRegisterData())
            ->assertRedirect(route('dashboard'));

        $user = User::where('email', 'budi@example.test')->firstOrFail();

        // tersimpan ter-hash, bukan plain text
        $this->assertNotSame('Kunjungan2026', $user->password);
        $this->assertTrue(Hash::check('Kunjungan2026', $user->password));
    }

    // ------------------------------------------------ ganti password profil

    public function test_password_change_rejects_weak_new_password(): void
    {
        $customer = User::factory()->create(); // password bawaan: 'password'

        $this->actingAs($customer)
            ->withSession(['password_hash_web' => $customer->getAuthPassword()])
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ])
            ->assertSessionHasErrors('password');

        // password lama tetap berlaku (tidak ada perubahan sama sekali)
        $this->assertTrue(Hash::check('password', $customer->fresh()->password));
    }

    public function test_password_change_accepts_strong_new_password(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->withSession(['password_hash_web' => $customer->getAuthPassword()])
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'MandiPanas99',
                'password_confirmation' => 'MandiPanas99',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('MandiPanas99', $customer->fresh()->password));
    }

    public function test_profile_password_change_is_rate_limited(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->withSession(['password_hash_web' => $customer->getAuthPassword()]);

        $attempt = fn () => $this->put(route('profile.password'), [
            'current_password' => 'password-salah',
            'password' => 'Baru12345',
            'password_confirmation' => 'Baru12345',
        ]);

        // 5 percobaan pertama masih lewat middleware (ditolak validasi biasa)
        for ($i = 0; $i < 5; $i++) {
            $attempt()->assertStatus(302)->assertSessionHasErrors('current_password');
        }

        // percobaan ke-6 diblokir throttle named limiter "password-change"
        $attempt()->assertStatus(429);
    }

    // ------------------------------------- kelola pengguna (superadmin)

    public function test_superadmin_cannot_create_user_with_weak_password(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);

        $this->post(route('superadmin.users.store'), [
            'name' => 'Admin Baru',
            'email' => 'admin-baru@example.test',
            'phone' => '081234567891',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'role' => 'administrator',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('ms_users', ['email' => 'admin-baru@example.test']);
    }
}
