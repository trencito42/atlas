<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MemberRoleRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Members\MemberRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin CP → Members → site roles. Admin-only (ADR-018): roles grant Admin CP access. */
class MemberRoleController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    public function assign(MemberRoleRequest $request, User $user, MemberRoles $roles): JsonResponse|RedirectResponse
    {
        $role = $request->validated('role');
        // As before: the acting admin cannot give themselves a lower role from here.
        if ($user->id === $request->user()->id && $role !== 'Admin') {
            return $this->refuse($request, 'You cannot remove your own admin privileges.');
        }

        $message = $roles->assign($user, $role)
            ? "Role '{$role}' assigned to {$user->name} successfully!"
            : "{$user->name} already has the '{$role}' role.";
        AuditLogger::logAdmin('members.role_assigned', 'users', $user->id, ['role' => $role], $request);

        return $this->done($request, $message);
    }

    public function remove(MemberRoleRequest $request, User $user, MemberRoles $roles): JsonResponse|RedirectResponse
    {
        $role = $request->validated('role');
        if ($user->id === $request->user()->id && $role === 'Admin') {
            return $this->refuse($request, 'You cannot remove your own admin privileges.');
        }

        $message = $roles->remove($user, $role)
            ? "Role '{$role}' removed from {$user->name} successfully!"
            : "{$user->name} doesn't have the '{$role}' role.";
        AuditLogger::logAdmin('members.role_removed', 'users', $user->id, ['role' => $role], $request);

        return $this->done($request, $message);
    }

    /** JSON endpoint: give or take the Admin role. */
    public function toggleAdmin(Request $request, User $user, MemberRoles $roles): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'You cannot remove your own admin privileges.'], 400);
        }

        if ($user->hasRole('Admin')) {
            $roles->remove($user, 'Admin');
            AuditLogger::logAdmin('members.role_removed', 'users', $user->id, ['role' => 'Admin'], $request);
        } else {
            $roles->assign($user, 'Admin');
            AuditLogger::logAdmin('members.role_assigned', 'users', $user->id, ['role' => 'Admin'], $request);
        }

        return response()->json(['success' => true, 'message' => 'Role updated successfully']);
    }

    private function refuse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $message], 400)
            : back()->with('error', $message);
    }

    private function done(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $message])
            : back()->with('success', $message);
    }
}
