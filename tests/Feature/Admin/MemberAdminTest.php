<?php

namespace Tests\Feature\Admin;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Characterization of the members area of the Admin CP (routes admin.users.*).
 * Written before AdminController was split, so route names, responses and
 * side effects must stay the same after the move.
 */
class MemberAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function member(): User
    {
        return User::where('email', 'member@example.com')->firstOrFail();
    }

    private function groupNames(User $user): array
    {
        return $user->fresh()->groups()->pluck('name')->sort()->values()->all();
    }

    public function test_members_area_is_admin_only(): void
    {
        $member = $this->member();
        $staffGroup = Group::create(['name' => 'Staff', 'slug' => 'staff', 'color' => '#336699', 'priority' => 60, 'permissions' => ['access_admin_panel', 'manage_groups', 'manage_settings']]);
        $staff = User::factory()->create(['name' => 'Staff member']);
        $staff->groups()->sync([$staffGroup->id]);

        foreach ([$member, $staff->fresh()] as $user) {
            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.users.edit', $member))->assertForbidden();
            $this->actingAs($user)->get(route('admin.users.search', ['q' => 'adm']))->assertForbidden();
            $this->actingAs($user)->postJson(route('admin.users.assign-role', $member), ['role' => 'Admin'])->assertForbidden();
            $this->actingAs($user)->postJson(route('admin.users.permissions', $member), ['permissions' => ['*']])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.users.destroy', $member))->assertForbidden();
        }
        $this->assertFalse($member->fresh()->hasRole('Admin'));
        $this->assertSame([], (array) ($member->fresh()->user_permissions ?? []));
        $this->assertNotNull($member->fresh());
    }

    public function test_index_edit_and_search(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('member@example.com');
        $this->actingAs($admin)->get(route('admin.users.edit', $member))->assertOk()->assertSee('member@example.com');

        $this->actingAs($admin)->getJson(route('admin.users.search', ['q' => 'm']))->assertOk()->assertExactJson([]);
        $this->actingAs($admin)->getJson(route('admin.users.search', ['q' => 'member@ex']))
            ->assertOk()->assertJsonFragment(['email' => 'member@example.com'])->assertJsonMissing(['email' => 'admin@example.com']);
        $this->actingAs($admin)->getJson(route('admin.users.search', ['q' => '%%']))->assertOk()->assertExactJson([]);
    }

    public function test_update_saves_profile_roles_and_primary_group(): void
    {
        $member = $this->member();

        $this->actingAs($this->admin())->put(route('admin.users.update', $member), [
            'name' => 'Renamed Member',
            'email' => 'renamed@example.com',
            'member_title' => 'Veteran',
            'total_xp' => 150,
            'user_permissions' => ['post_create', '', 'post_create', 'use_chat'],
            'roles' => ['Moderator'],
        ])->assertRedirect(route('admin.users.edit', $member))->assertSessionHas('status', 'User updated');

        $fresh = $member->fresh();
        $this->assertSame('Renamed Member', $fresh->name);
        $this->assertSame('renamed@example.com', $fresh->email);
        $this->assertSame('Veteran', $fresh->member_title);
        $this->assertSame(150, (int) $fresh->total_xp);
        $this->assertSame(['post_create', 'use_chat'], $fresh->user_permissions);
        $this->assertSame(['Moderator'], $fresh->getRoleNames()->all());
        $this->assertSame(['Moderator'], $this->groupNames($fresh));
    }

    public function test_update_validates_input(): void
    {
        $member = $this->member();

        $this->actingAs($this->admin())->put(route('admin.users.update', $member), [
            'name' => 'Member',
            'email' => 'admin@example.com',
            'roles' => ['Root'],
        ])->assertSessionHasErrors(['email', 'roles.0']);

        $this->assertSame('member@example.com', $member->fresh()->email);
    }

    public function test_admins_cannot_demote_themselves_and_nothing_is_saved(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => 'Changed Admin Name',
            'email' => 'admin@example.com',
            'roles' => ['Member'],
        ])->assertRedirect(route('admin.users.edit', $admin))->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->hasRole('Admin'));
        $this->assertNotSame('Changed Admin Name', $admin->fresh()->name, 'a refused update must not save half of the form');

        $this->actingAs($admin)->postJson(route('admin.users.remove-role', $admin), ['role' => 'Admin'])->assertStatus(400);
        $this->actingAs($admin)->postJson(route('admin.users.assign-role', $admin), ['role' => 'Member'])->assertStatus(400);
        $this->actingAs($admin)->postJson(route('admin.users.toggle-role', $admin))->assertStatus(400);
        $this->assertTrue($admin->fresh()->hasRole('Admin'));
    }

    public function test_assign_and_remove_role_keep_the_primary_group_in_step(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        $this->actingAs($admin)->postJson(route('admin.users.assign-role', $member), ['role' => 'Moderator'])
            ->assertOk()->assertJson(['success' => true]);
        $this->assertTrue($member->fresh()->hasRole('Moderator'));
        $this->assertSame(['Moderator'], $this->groupNames($member));

        $this->actingAs($admin)->postJson(route('admin.users.remove-role', $member), ['role' => 'Moderator'])->assertOk();
        $this->assertFalse($member->fresh()->hasRole('Moderator'));
        $this->assertSame(['Member'], $this->groupNames($member));

        // Removing the last role falls back to the Member role and group.
        $this->actingAs($admin)->postJson(route('admin.users.remove-role', $member), ['role' => 'Member'])->assertOk();
        $this->assertTrue($member->fresh()->hasRole('Member'));
        $this->assertSame(['Member'], $this->groupNames($member));

        $this->actingAs($admin)->postJson(route('admin.users.assign-role', $member), ['role' => 'Root'])->assertUnprocessable();

        $this->actingAs($admin)->post(route('admin.users.assign-role', $member), ['role' => 'Moderator'])
            ->assertRedirect()->assertSessionHas('success');
    }

    public function test_toggle_role_switches_admin_and_syncs_the_group(): void
    {
        $member = $this->member();

        $this->actingAs($this->admin())->postJson(route('admin.users.toggle-role', $member))->assertOk()->assertJson(['success' => true]);
        $this->assertTrue($member->fresh()->hasRole('Admin'));
        $this->assertSame(['Administrator'], $this->groupNames($member));

        $this->actingAs($this->admin())->postJson(route('admin.users.toggle-role', $member))->assertOk();
        $this->assertFalse($member->fresh()->hasRole('Admin'));
        $this->assertNotContains('Administrator', $this->groupNames($member));
    }

    public function test_verification_title_and_personal_permissions(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $member->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($admin)->postJson(route('admin.users.toggle-verification', $member))->assertOk()->assertJson(['success' => true]);
        $this->assertNull($member->fresh()->email_verified_at);
        $this->actingAs($admin)->postJson(route('admin.users.toggle-verification', $member))->assertOk();
        $this->assertNotNull($member->fresh()->email_verified_at);

        $this->actingAs($admin)->postJson(route('admin.users.member-title', $member), ['member_title' => 'Helper'])->assertOk()->assertJson(['success' => true]);
        $this->assertSame('Helper', $member->fresh()->member_title);
        $this->actingAs($admin)->postJson(route('admin.users.member-title', $member), ['member_title' => str_repeat('x', 51)])->assertUnprocessable();

        $this->assertFalse($member->fresh()->hasGroupPermission('manage_badges'));
        $this->actingAs($admin)->postJson(route('admin.users.permissions', $member), ['permissions' => ['manage_badges', 'manage_badges', '']])
            ->assertOk()->assertJson(['success' => true]);
        $this->assertSame(['manage_badges'], $member->fresh()->user_permissions);
        $this->assertTrue($member->fresh()->hasGroupPermission('manage_badges'), 'personal permissions apply immediately');

        $this->actingAs($admin)->postJson(route('admin.users.permissions', $member), ['permissions' => []])->assertOk();
        $this->assertFalse($member->fresh()->hasGroupPermission('manage_badges'));
    }

    public function test_ban_and_unban_a_single_member(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        $this->actingAs($admin)->post(route('admin.users.ban', $member), ['reason' => 'Spam', 'until' => now()->addDay()->toDateTimeString()])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertNotNull($member->fresh()->site_banned_at);
        $this->assertSame('Spam', $member->fresh()->site_ban_reason);
        $this->assertContains('Banned', $this->groupNames($member));

        $this->actingAs($admin)->post(route('admin.users.unban', $member))->assertRedirect()->assertSessionHas('success');
        $this->assertNull($member->fresh()->site_banned_at);
        $this->assertNotContains('Banned', $this->groupNames($member));

        $this->actingAs($admin)->post(route('admin.users.ban', $admin))->assertSessionHas('error');
        $this->assertNull($admin->fresh()->site_banned_at);

        $this->actingAs($admin)->post(route('admin.users.ban', $member), ['until' => now()->subDay()->toDateTimeString()])->assertSessionHasErrors('until');
    }

    public function test_xp_multiplier_and_status_placeholder(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        $this->actingAs($admin)->post(route('admin.users.xp-multiplier.set', $member), ['multiplier' => 2.5, 'reason' => 'Event'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(2.5, $member->fresh()->individual_xp_multiplier);
        $this->assertSame('Event', $member->fresh()->individual_xp_multiplier_reason);
        $this->actingAs($admin)->post(route('admin.users.xp-multiplier.set', $member), ['multiplier' => 11])->assertSessionHasErrors('multiplier');

        $this->actingAs($admin)->delete(route('admin.users.xp-multiplier.remove', $member))->assertRedirect()->assertSessionHas('success');
        $this->assertNull($member->fresh()->individual_xp_multiplier);

        $this->actingAs($admin)->post(route('admin.users.toggle-status', $member))->assertRedirect()->assertSessionHas('info');
    }

    public function test_delete_refuses_self_and_administrators(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $otherAdmin = User::factory()->create(['name' => 'Second Admin']);
        $otherAdmin->assignRole('Admin');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.users.destroy', $otherAdmin))->assertSessionHas('error');
        $this->assertNotNull($admin->fresh());
        $this->assertNotNull($otherAdmin->fresh());

        $this->actingAs($admin)->delete(route('admin.users.destroy', $member))->assertRedirect()->assertSessionHas('success');
        $this->assertNull(User::find($member->id));
    }
}
