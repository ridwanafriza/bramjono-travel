<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperadminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_have_an_edit_action(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $otherSuperadmin = User::factory()->create(['role' => 'superadmin']);
        $admin = User::factory()->create(['role' => 'administrator']);
        $customer = User::factory()->create();

        $this->actingAs($superadmin);

        $list = $this->get(route('superadmin.users.index'))->assertOk();
        $list->assertSee('data-action="'.route('superadmin.users.update', $admin).'"', false);

        foreach ([$customer, $otherSuperadmin, $superadmin] as $target) {
            $editUrl = route('superadmin.users.edit', $target);
            $updateUrl = route('superadmin.users.update', $target);

            $this->get($editUrl)->assertForbidden();
            $this->put($updateUrl, [
                'name' => 'Data berubah',
                'email' => $target->email,
                'phone' => $target->phone,
                'role' => 'administrator',
            ])->assertForbidden();
            $this->assertDatabaseHas('ms_users', $target->getAttributes());

            $list->assertSee('user-detail-'.$target->id);
            $list->assertDontSee('data-action="'.$updateUrl.'"', false);
            $this->get(route('superadmin.users.show', $target))->assertOk()->assertDontSee($editUrl);
            $this->get(route('superadmin.users.index', ['modal' => 'edit', 'user' => $target->id]))
                ->assertOk()
                ->assertViewHas('editing', fn ($editing) => $editing === null);
        }

        foreach ([$customer, $otherSuperadmin] as $target) {
            $deleteUrl = route('superadmin.users.destroy', $target);
            $list->assertSee('<form method="POST" action="'.$deleteUrl.'"', false);
            $this->delete($deleteUrl)->assertRedirect()->assertSessionHas('success');
            $this->assertModelMissing($target);
        }

        $deleteSelfUrl = route('superadmin.users.destroy', $superadmin);
        $list->assertDontSee('<form method="POST" action="'.$deleteSelfUrl.'"', false);
        $this->delete($deleteSelfUrl)->assertRedirect()->assertSessionHas('error');
        $this->assertModelExists($superadmin);
    }

    public function test_superadmin_can_update_administrator_details_but_not_the_role(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $admin = User::factory()->create(['role' => 'administrator']);
        $data = ['name' => 'Admin Baru', 'email' => 'admin-baru@example.com', 'phone' => '081234567891'];
        $password = 'password-baru';
        $updateUrl = route('superadmin.users.update', $admin);

        $this->actingAs($superadmin)
            ->put($updateUrl, $data + ['role' => 'superadmin'])
            ->assertRedirect(route('superadmin.users.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ms_users', $data + ['id' => $admin->id, 'role' => 'administrator']);
        $this->assertSame($admin->password, $admin->fresh()->password);

        $this->put($updateUrl, $data + ['password' => $password, 'password_confirmation' => $password])
            ->assertRedirect(route('superadmin.users.index'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check($password, $admin->fresh()->password));
        $this->get(route('superadmin.users.edit', $admin))->assertOk()->assertDontSee('name="role"', false);

        $modalUrl = route('superadmin.users.index', ['modal' => 'edit', 'user' => $admin->id]);
        $this->put($updateUrl, ['modal' => 'edit'])->assertRedirect($modalUrl)->assertSessionHasErrors('name');
        $this->get($modalUrl)->assertOk()->assertViewHas('editing', $admin);
    }

    public function test_superadmin_profile_can_change_without_changing_role(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $profileUrl = route('superadmin.profile.show');
        $data = ['name' => 'Nama Baru', 'email' => 'profil-baru@example.com', 'phone' => '081234567892'];
        $password = 'password-baru';

        $this->actingAs($superadmin)
            ->put(route('superadmin.profile.update'), $data + ['role' => 'customer'])
            ->assertRedirect($profileUrl)
            ->assertSessionHasNoErrors();

        $this->put(route('superadmin.profile.password'), [
            'current_password' => 'password',
            'password' => $password,
            'password_confirmation' => $password,
            'role' => 'customer',
        ])->assertRedirect($profileUrl)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ms_users', $data + ['id' => $superadmin->id, 'role' => 'superadmin']);
        $this->assertTrue(Hash::check($password, $superadmin->fresh()->password));
        $this->get($profileUrl)->assertOk()
            ->assertSee('href="'.route('superadmin.users.index').'"', false)
            ->assertDontSee('Kelola Pengguna');
    }
}
