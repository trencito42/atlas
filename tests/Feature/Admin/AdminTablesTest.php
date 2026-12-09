<?php

namespace Tests\Feature\Admin;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTablesTest extends TestCase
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

    public function test_sorting_and_filters_only_accept_allow_listed_values(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/users?sort=password&order=sideways&role=Nope')
            ->assertOk();

        $this->actingAs($this->admin())
            ->get('/admin/users?search=member@example')
            ->assertOk()->assertSee('member@example.com')->assertDontSee('admin@example.com</div>', false);

        $this->actingAs($this->admin())->get('/admin/users?search=nobody-matches-this')->assertOk()->assertSee('No members match these filters.');
    }

    public function test_search_wildcards_are_literal(): void
    {
        $this->actingAs($this->admin())->get('/admin/users?search=%25')->assertOk()->assertSee('No members match these filters.');
    }

    public function test_bulk_member_actions(): void
    {
        $member = $this->member();
        $member->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->admin())->post(route('admin.users.bulk'), ['action' => 'verify', 'ids' => [$member->id]])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertNotNull($member->fresh()->email_verified_at);

        $this->actingAs($this->admin())->post(route('admin.users.bulk'), ['action' => 'ban', 'ids' => [$member->id, $this->admin()->id]])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 skipped'));
        $this->assertNotNull($member->fresh()->site_banned_at);
        $this->assertNull($this->admin()->fresh()->site_banned_at, 'admins are never bulk-banned');

        $this->actingAs($this->admin())->post(route('admin.users.bulk'), ['action' => 'unban', 'ids' => [$member->id]]);
        $this->assertNull($member->fresh()->site_banned_at);

        $this->actingAs($this->admin())->post(route('admin.users.bulk'), ['action' => 'delete', 'ids' => [$member->id]])
            ->assertSessionHasErrors('action');
    }

    public function test_members_cannot_use_bulk_actions(): void
    {
        $this->actingAs($this->member())->post(route('admin.users.bulk'), ['action' => 'ban', 'ids' => [$this->admin()->id]])->assertForbidden();
        $this->assertNull($this->admin()->fresh()->site_banned_at);
    }

    public function test_groups_list_filters_and_bulk_legend(): void
    {
        $member = Group::where('name', 'Member')->firstOrFail();
        $member->update(['show_in_legend' => false]);

        $this->actingAs($this->admin())->get('/admin/groups?legend=hidden&sort=users_count&order=asc')
            ->assertOk()->assertSee('Member')->assertSee('Hidden');

        $this->actingAs($this->admin())->post(route('admin.groups.bulk'), ['action' => 'legend_show', 'ids' => [$member->id]])
            ->assertSessionHas('success');
        $this->assertTrue($member->fresh()->show_in_legend);
    }

    public function test_staff_bulk_actions_skip_the_administrator_group(): void
    {
        $staffGroup = Group::create(['name' => 'Group managers', 'slug' => 'group-managers', 'color' => '#225588', 'priority' => 60, 'permissions' => ['access_admin_panel', 'manage_groups']]);
        $staff = User::factory()->create();
        $staff->groups()->sync([$staffGroup->id]);
        $admins = Group::where('name', 'Administrator')->firstOrFail();
        $admins->update(['show_in_legend' => true]);

        $this->actingAs($staff)->post(route('admin.groups.bulk'), ['action' => 'legend_hide', 'ids' => [$admins->id, $staffGroup->id]]);

        $this->assertTrue($admins->fresh()->show_in_legend);
        $this->assertFalse($staffGroup->fresh()->show_in_legend);
    }
}
