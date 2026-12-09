<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGroupPermissionsRequest;
use App\Models\Group;
use App\Models\User;
use App\Platform\Permissions\PermissionCatalog;
use App\Platform\Permissions\PermissionResolver;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Admin → Community → Permissions: every group side by side, and "why can this member…?" */
class PermissionController extends Controller
{
    public function index(Request $request, PermissionCatalog $catalog, PermissionResolver $resolver)
    {
        $sections = $catalog->sections();
        $groups = Group::ordered()->withCount('users')->get();
        $actor = $request->user();

        $member = null;
        $explained = [];
        if ($request->filled('member')) {
            $q = trim((string) $request->query('member'));
            $member = User::with('groups')->where('email', $q)->orWhere('name', $q)->first();
            if ($member) {
                $explained = $resolver->explainMany($member, $catalog->keys());
            }
        }

        return view('admin.permissions.index', [
            'sections' => $sections,
            'groups' => $groups,
            'editable' => $groups->mapWithKeys(fn (Group $g) => [$g->id => $this->mayEdit($actor, $g)]),
            'member' => $member,
            'memberQuery' => (string) $request->query('member', ''),
            'explained' => $explained,
            'memberIsAdmin' => $member?->hasRole('Admin') ?? false,
        ]);
    }

    public function update(UpdateGroupPermissionsRequest $request, PermissionCatalog $catalog)
    {
        $actor = $request->user();
        $known = $catalog->keys();
        $submitted = (array) $request->validated('grants', []);
        $onPage = array_map('intval', (array) $request->validated('groups', []));
        $changes = [];

        DB::transaction(function () use ($actor, $known, $submitted, $onPage, &$changes) {
            foreach (Group::whereIn('id', $onPage)->lockForUpdate()->get() as $group) {
                if (! $this->mayEdit($actor, $group)) {
                    continue;
                }
                $before = array_values((array) ($group->permissions ?? []));
                // Permissions this editor does not know about (custom or module ones) are kept as they are.
                $kept = array_values(array_diff($before, $known));
                $chosen = array_values(array_intersect($known, (array) ($submitted[$group->id] ?? [])));
                $after = array_values(array_unique(array_merge($kept, $chosen)));

                $added = array_values(array_diff($after, $before));
                $removed = array_values(array_diff($before, $after));
                if ($added === [] && $removed === []) {
                    continue;
                }
                if (! $actor->hasRole('Admin')) {
                    $beyond = array_values(array_filter($added, fn ($p) => ! $actor->hasGroupPermission($p)));
                    if ($beyond !== []) {
                        throw ValidationException::withMessages(['grants' => 'You can only grant permissions you have yourself: '.implode(', ', $beyond).'.']);
                    }
                }
                $group->permissions = $after;
                $group->save();
                $changes[$group->name] = ['added' => $added, 'removed' => $removed];
            }
        });

        if ($changes === []) {
            return back()->with('info', 'No changes to save.');
        }
        AuditLogger::logAdmin('permissions.updated', 'groups', null, $changes, $request);

        return back()->with('success', 'Permissions saved for '.implode(', ', array_keys($changes)).'. Members get the new permissions on their next request.');
    }

    /** The Administrator group carries the Admin role, so only administrators may change it. */
    private function mayEdit(User $actor, Group $group): bool
    {
        return $actor->hasRole('Admin') || $group->name !== 'Administrator';
    }
}
