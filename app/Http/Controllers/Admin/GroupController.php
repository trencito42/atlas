<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Forum;
use App\Models\Group;
use App\Models\User;
use App\Platform\Admin\Tables\TableQuery;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class GroupController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin.access']);
    }

    public function index(Request $request)
    {
        $groups = TableQuery::for(Group::withCount('users'), $request)
            ->search(['name', 'description'])
            ->filter('legend', [
                'shown' => fn ($q) => $q->where('show_in_legend', true),
                'hidden' => fn ($q) => $q->where('show_in_legend', false),
            ])
            ->filter('kind', [
                'supporter' => fn ($q) => $q->where('is_supporter', true),
                'staff' => fn ($q) => $q->whereJsonContains('permissions', 'access_admin_panel'),
            ])
            ->sort(['name', 'priority', 'users_count'], 'priority')
            ->paginate(25);

        return view('admin.groups.index', compact('groups'));
    }

    /** Groups → select rows → action. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['legend_show', 'legend_hide'])],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ]);
        $groups = Group::whereIn('id', $data['ids'])->get()
            ->reject(fn (Group $g) => $g->name === 'Administrator' && ! $request->user()->hasRole('Admin'));
        foreach ($groups as $group) {
            $group->update(['show_in_legend' => $data['action'] === 'legend_show']);
        }
        AuditLogger::logAdmin('groups.bulk_'.$data['action'], 'groups', null, ['ids' => $groups->pluck('id')->all()], $request);

        return back()->with('success', 'Updated '.$groups->count().' '.Str::plural('group', $groups->count()).'.');
    }

    public function create()
    {
        $permissions = config('permissions');
        $forums = Forum::orderBy('name')->get();

        return view('admin.groups.create', compact('permissions', 'forums'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:groups,name'],
            'color' => ['required', 'regex:/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/'],
            'use_custom_css' => ['sometimes', 'boolean'],
            'css_prefix' => ['nullable', 'string', 'max:2000'],
            'css_suffix' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'max:100'],
            'show_in_legend' => ['sometimes', 'boolean'],
            'legend_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_supporter' => ['sometimes', 'boolean'],
            'xp_multiplier' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'max_status_length' => ['nullable', 'integer', 'min:500', 'max:20000'],
            'avatar_frame_style' => ['nullable', 'string', 'max:255'],
            'perks' => ['nullable', 'array'],
        ]);

        $this->assertCanGrant([], $validated['permissions'] ?? []);

        // Generate a unique slug from the name
        $slug = Str::slug($validated['name']);
        $originalSlug = $slug;
        $counter = 1;

        // Ensure unique slug
        while (Group::where('slug', $slug)->exists()) {
            $slug = $originalSlug.'-'.$counter;
            $counter++;
        }

        $group = Group::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'color' => $validated['color'],
            'use_custom_css' => $request->boolean('use_custom_css'),
            'css_prefix' => $validated['css_prefix'] ?? null,
            'css_suffix' => $validated['css_suffix'] ?? null,
            'priority' => $validated['priority'] ?? config('permissions.hierarchy.default_priority', 50),
            'description' => $validated['description'] ?? null,
            'permissions' => array_values($validated['permissions'] ?? []),
            'show_in_legend' => $request->boolean('show_in_legend'),
            'legend_order' => $validated['legend_order'] ?? null,
            'is_supporter' => $request->boolean('is_supporter'),
            'xp_multiplier' => $validated['xp_multiplier'] ?? 1.00,
            'max_status_length' => $validated['max_status_length'] ?? null,
            'avatar_frame_style' => $validated['avatar_frame_style'] ?? null,
            'perks' => $validated['perks'] ?? null,
        ]);

        return redirect()->route('admin.groups.edit', $group)->with('status', 'Group created');
    }

    public function edit(Group $group)
    {
        $this->assertMayManage($group);
        $permissions = config('permissions');
        $forums = Forum::orderBy('name')->get();
        $members = $group->users()->orderBy('name')->paginate(20);

        return view('admin.groups.edit', compact('group', 'permissions', 'members', 'forums'));
    }

    public function update(Request $request, Group $group)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('groups', 'name')->ignore($group->id)],
            'color' => ['required', 'regex:/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/'],
            'use_custom_css' => ['sometimes', 'boolean'],
            'css_prefix' => ['nullable', 'string', 'max:2000'],
            'css_suffix' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'max:100'],
            'show_in_legend' => ['sometimes', 'boolean'],
            'legend_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_supporter' => ['sometimes', 'boolean'],
            'xp_multiplier' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'max_status_length' => ['nullable', 'integer', 'min:500', 'max:20000'],
            'avatar_frame_style' => ['nullable', 'string', 'max:255'],
            'perks' => ['nullable', 'array'],
        ]);
        $this->assertMayManage($group);
        $this->assertCanGrant((array) ($group->permissions ?? []), $validated['permissions'] ?? []);

        $group->update([
            'name' => $validated['name'],
            'color' => $validated['color'],
            'use_custom_css' => $request->boolean('use_custom_css'),
            'css_prefix' => $validated['css_prefix'] ?? null,
            'css_suffix' => $validated['css_suffix'] ?? null,
            'priority' => $validated['priority'] ?? $group->priority,
            'description' => $validated['description'] ?? null,
            'permissions' => array_values($validated['permissions'] ?? []),
            'show_in_legend' => $request->boolean('show_in_legend'),
            'legend_order' => $validated['legend_order'] ?? $group->legend_order,
            'is_supporter' => $request->boolean('is_supporter'),
            'xp_multiplier' => $validated['xp_multiplier'] ?? $group->xp_multiplier ?? 1.00,
            'max_status_length' => $validated['max_status_length'] ?? $group->max_status_length,
            'avatar_frame_style' => $validated['avatar_frame_style'] ?? $group->avatar_frame_style,
            'perks' => $validated['perks'] ?? $group->perks,
        ]);

        return back()->with('status', 'Group updated');
    }

    public function destroy(Group $group)
    {
        $this->assertMayManage($group);
        if ($this->isDefaultGroup($group->name)) {
            return back()->withErrors(['error' => 'Default groups cannot be deleted.']);
        }
        $group->delete();

        return redirect()->route('admin.groups.index')->with('status', 'Group deleted');
    }

    public function addMember(Request $request, Group $group)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $this->assertMayManage($group);
        $user = User::findOrFail($validated['user_id']);
        $group->users()->syncWithoutDetaching([$user->id]);
        // Keep Spatie role in sync for default mapped groups
        $map = ['Administrator' => 'Admin', 'Moderator' => 'Moderator', 'Member' => 'Member'];
        if (isset($map[$group->name]) && method_exists($user, 'assignRole')) {
            if (! $user->hasRole($map[$group->name])) {
                $user->assignRole($map[$group->name]);
            }
        }
        // Keep only highest-priority group for this user
        if (method_exists($user, 'enforceSingleHighestGroup')) {
            $user->enforceSingleHighestGroup();
        }
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
        }

        return back()->with('status', "{$user->name} added to group");
    }

    public function removeMember(Group $group, User $user)
    {
        $this->assertMayManage($group);
        $group->users()->detach($user->id);
        // Keep Spatie role in sync for default mapped groups
        $map = ['Administrator' => 'Admin', 'Moderator' => 'Moderator', 'Member' => 'Member'];
        if (isset($map[$group->name]) && method_exists($user, 'removeRole')) {
            if ($user->hasRole($map[$group->name])) {
                $user->removeRole($map[$group->name]);
            }
        }
        // After removal, keep only highest-priority group if multiple remain
        if (method_exists($user, 'enforceSingleHighestGroup')) {
            $user->enforceSingleHighestGroup();
        }
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
        }

        return back()->with('status', "{$user->name} removed from group");
    }

    /**
     * Groups that carry the Admin role can only be changed by administrators:
     * joining one makes the member an administrator.
     */
    protected function assertMayManage(Group $group): void
    {
        abort_if($group->name === 'Administrator' && ! auth()->user()->hasRole('Admin'), 403, 'Only administrators can change the Administrator group.');
    }

    /**
     * Staff who are not administrators can only grant permissions they have themselves.
     *
     * @param  list<string>  $before
     * @param  list<string>  $after
     */
    protected function assertCanGrant(array $before, array $after): void
    {
        $actor = auth()->user();
        if ($actor->hasRole('Admin')) {
            return;
        }
        $beyond = array_values(array_filter(array_diff($after, $before), fn ($p) => ! $actor->hasGroupPermission((string) $p)));
        if ($beyond !== []) {
            throw ValidationException::withMessages([
                'permissions' => 'You can only grant permissions you have yourself: '.implode(', ', $beyond).'.',
            ]);
        }
    }

    protected function isDefaultGroup(string $name): bool
    {
        return in_array($name, ['Administrator', 'Moderator', 'Premium', 'Member', 'Banned'], true);
    }
}
