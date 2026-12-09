<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMemberPermissionsRequest;
use App\Http\Requests\Admin\UpdateMemberRequest;
use App\Http\Requests\Admin\UpdateMemberTitleRequest;
use App\Models\Setting;
use App\Models\User;
use App\Platform\Admin\Tables\TableQuery;
use App\Services\AuditLogger;
use App\Services\Members\MemberAccounts;
use App\Services\Members\MemberRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin CP → Members: list, search, editor, personal permissions and deletion. Admin-only (ADR-018). */
class MemberController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    public function index(Request $request): View
    {
        $users = TableQuery::for(User::with(['roles', 'level', 'groups']), $request)
            ->search(['name', 'email'])
            ->filter('role', collect(MemberRoles::ROLES)->mapWithKeys(fn ($role) => [$role => fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $role))])->all())
            ->filter('email_status', [
                'verified' => fn ($q) => $q->whereNotNull('email_verified_at'),
                'unverified' => fn ($q) => $q->whereNull('email_verified_at'),
            ])
            ->filter('ban_status', [
                'banned' => fn ($q) => $q->whereNotNull('site_banned_at'),
                'active' => fn ($q) => $q->whereNull('site_banned_at'),
            ])
            ->sort(['name', 'email', 'created_at', 'total_xp', 'last_seen'], 'created_at')
            ->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    /** Typeahead for admin pages (Ctrl+K, achievements). At least two characters; wildcards are literal. */
    public function search(Request $request): JsonResponse
    {
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        $users = User::where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
            ->limit(10)
            ->get(['id', 'name', 'email', 'avatar']);

        return response()->json($users);
    }

    public function edit(User $user): View
    {
        $postsRequired = (int) (Setting::where('key', 'membertitle_posts_required')->value('value') ?? 0);
        $postsCount = $user->posts()->count();

        return view('admin.users.edit', compact('user', 'postsRequired', 'postsCount'));
    }

    public function update(UpdateMemberRequest $request, User $user, MemberAccounts $accounts, MemberRoles $roles): RedirectResponse
    {
        $data = $request->validated();

        if ($roles->wouldDemoteSelf($user, $request->user(), $data['roles'] ?? [])) {
            return redirect()->route('admin.users.edit', $user)->with('error', 'You cannot remove your own admin privileges.');
        }

        $accounts->update($user, $data);
        AuditLogger::logAdmin('members.updated', 'users', $user->id, [
            'roles' => array_values($data['roles'] ?? []),
            'password_changed' => ! empty($data['password']),
        ], $request);

        return redirect()->route('admin.users.edit', $user)->with('status', 'User updated');
    }

    public function updateTitle(UpdateMemberTitleRequest $request, User $user): JsonResponse
    {
        $user->member_title = $request->validated('member_title');
        $user->save();

        return response()->json(['success' => true]);
    }

    public function updatePermissions(UpdateMemberPermissionsRequest $request, User $user, MemberAccounts $accounts): JsonResponse
    {
        $accounts->setPersonalPermissions($user, $request->validated('permissions') ?? []);
        AuditLogger::logAdmin('members.permissions_updated', 'users', $user->id, ['permissions' => $user->user_permissions], $request);

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, User $user, MemberAccounts $accounts): RedirectResponse
    {
        if ($refusal = $accounts->deletionRefusal($user, $request->user())) {
            return back()->with('error', $refusal);
        }

        $name = $user->name;
        $id = $user->id;
        $user->delete();
        AuditLogger::logAdmin('members.deleted', 'users', $id, ['name' => $name], $request);

        return back()->with('success', "User '{$name}' has been deleted successfully.");
    }

    /** Placeholder kept for the existing route; suspension is not implemented. */
    public function toggleStatus(User $user): RedirectResponse
    {
        return back()->with('info', 'User status toggle functionality will be available in a future update.');
    }
}
