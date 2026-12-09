<?php

namespace Tests\Feature\Security;

use App\Models\Group;
use App\Models\User;
use App\Platform\Admin\AdminNavigation;
use App\Platform\Permissions\PermissionResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * S27: staff with Admin CP access could reach Admin-only areas and make themselves administrators.
 * S28: revoked permissions stayed cached for up to 15 minutes.
 */
class AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    /** A staff member whose only group grants the given permissions. */
    private function staff(array $permissions): User
    {
        $group = Group::create(['name' => 'Staff '.uniqid(), 'slug' => 'staff-'.uniqid(), 'color' => '#336699', 'priority' => 60, 'permissions' => $permissions]);
        $user = User::factory()->create(['name' => 'Staff member']);
        $user->groups()->sync([$group->id]);

        return $user->fresh();
    }

    public function test_staff_cannot_reach_admin_only_areas(): void
    {
        $staff = $this->staff(['access_admin_panel', 'manage_groups', 'manage_settings']);

        foreach (['/admin/system/license', '/admin/system/updates', '/admin/modules', '/admin/appearance/themes', '/admin/appearance/branding', '/admin/health'] as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
        }
        $this->actingAs($staff)->post('/admin/system/updates/9.9.9/apply')->assertForbidden();
        $this->actingAs($staff)->put('/admin/system/license', ['licence' => '{}'])->assertForbidden();
    }

    public function test_staff_cannot_join_or_edit_the_administrator_group(): void
    {
        $staff = $this->staff(['access_admin_panel', 'manage_groups']);
        $adminGroup = Group::where('name', 'Administrator')->firstOrFail();

        $this->actingAs($staff)->post(route('admin.groups.members.add', $adminGroup), ['user_id' => $staff->id])->assertForbidden();
        $this->actingAs($staff)->get(route('admin.groups.edit', $adminGroup))->assertForbidden();
        $this->assertFalse($staff->fresh()->hasRole('Admin'));
        $this->assertFalse($staff->fresh()->groups->contains($adminGroup));
    }

    public function test_staff_can_only_grant_permissions_they_have(): void
    {
        $staff = $this->staff(['access_admin_panel', 'manage_groups', 'can_mention_users']);
        $member = Group::where('name', 'Member')->firstOrFail();
        $before = (array) $member->permissions;

        $this->actingAs($staff)->put(route('admin.permissions.update'), [
            'groups' => [$member->id],
            'grants' => [$member->id => array_merge($before, ['ban_users'])],
        ])->assertSessionHasErrors('grants');
        $this->assertNotContains('ban_users', (array) $member->fresh()->permissions);
    }

    public function test_staff_without_the_area_permission_are_refused(): void
    {
        $staff = $this->staff(['access_admin_panel']);

        $this->actingAs($staff)->get(route('admin.groups.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.permissions'))->assertForbidden();
    }

    public function test_revoking_a_group_permission_applies_immediately(): void
    {
        $staff = $this->staff(['access_admin_panel', 'manage_groups']);
        $this->assertTrue($staff->hasGroupPermission('manage_groups'));

        $group = $staff->groups()->first();
        $group->update(['permissions' => ['access_admin_panel']]);
        $this->assertFalse($staff->fresh()->hasGroupPermission('manage_groups'), 'group change must not be served from cache');

        $staff->groups()->detach($group->id);
        $this->assertFalse($staff->fresh()->hasGroupPermission('access_admin_panel'), 'leaving a group must not be served from cache');
        $this->actingAs($staff->fresh())->get(route('admin.groups.index'))->assertForbidden();
    }

    public function test_resolver_explains_group_personal_and_wildcard_grants(): void
    {
        $staff = $this->staff(['access_category_*', 'create_topics']);
        $staff->user_permissions = ['create_topics'];
        $staff->save();
        $this->assertTrue($staff->fresh()->hasGroupPermission('create_topics'));
        $resolver = app(PermissionResolver::class);

        $topics = $resolver->explain($staff->fresh(), 'create_topics');
        $this->assertSame(['personal', 'group'], array_column($topics, 'type'));

        $forum = $resolver->explain($staff->fresh(), 'access_category_42');
        $this->assertSame('access_category_*', $forum[0]['via']);

        $this->assertSame([], $resolver->explain($staff->fresh(), 'ban_users'));
    }

    public function test_admin_matrix_saves_only_shown_groups_and_keeps_unknown_permissions(): void
    {
        $member = Group::where('name', 'Member')->firstOrFail();
        $member->update(['permissions' => ['create_topics', 'module.custom_thing']]);
        $moderator = Group::where('name', 'Moderator')->firstOrFail();
        $modBefore = (array) $moderator->permissions;

        $this->actingAs($this->admin())->put(route('admin.permissions.update'), [
            'groups' => [$member->id],
            'grants' => [$member->id => ['create_posts']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['create_posts', 'module.custom_thing'], (array) $member->fresh()->permissions);
        $this->assertEqualsCanonicalizing($modBefore, (array) $moderator->fresh()->permissions);
    }

    public function test_permissions_page_explains_a_member(): void
    {
        $this->actingAs($this->admin())->get(route('admin.permissions', ['member' => 'member@example.com']))
            ->assertOk()->assertSee('How permissions combine')->assertSee('Because of');
    }

    public function test_admin_cp_link_takes_staff_to_an_area_they_can_use(): void
    {
        $nav = app(AdminNavigation::class);
        $staff = $this->staff(['access_admin_panel', 'manage_groups']);

        $this->assertSame(route('admin.dashboard'), $nav->homeUrl($this->admin()));
        $home = $nav->homeUrl($staff);
        $this->assertNotNull($home);
        $this->actingAs($staff)->get($home)->assertOk();
        $this->assertNull($nav->homeUrl(User::where('email', 'member@example.com')->firstOrFail()));
    }

    public function test_member_names_are_escaped_inside_inline_handlers(): void
    {
        User::where('email', 'member@example.com')->update(['name' => "O'Brien');alert(1);//"]);

        $html = $this->actingAs($this->admin())->get(route('admin.users.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString("'O&#039;Brien&#039;);alert(1)", $html);
        $this->assertStringNotContainsString("'O'Brien');alert(1)", $html);
    }
}
