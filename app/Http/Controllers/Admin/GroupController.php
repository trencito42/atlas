<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Forum;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class GroupController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin.access']);
    }

    public function index()
    {
        $groups = Group::withCount('users')->ordered()->paginate(20);

        return view('admin.groups.index', compact('groups'));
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

    protected function isDefaultGroup(string $name): bool
    {
        return in_array($name, ['Administrator', 'Moderator', 'Premium', 'Member', 'Banned'], true);
    }
}
