<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetXpMultiplierRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin CP → Members → individual XP multiplier. Admin-only (ADR-018). */
class MemberXpController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    public function set(SetXpMultiplierRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $user->individual_xp_multiplier = $data['multiplier'];
        $user->individual_xp_multiplier_expires_at = $data['expires_at'] ?? null;
        $user->individual_xp_multiplier_reason = $data['reason'] ?? null;
        $user->save();
        AuditLogger::logAdmin('members.xp_multiplier_set', 'users', $user->id, ['multiplier' => $data['multiplier']], $request);

        return back()->with('success', "XP multiplier set to {$data['multiplier']}x for {$user->name}");
    }

    public function remove(Request $request, User $user): RedirectResponse
    {
        $user->individual_xp_multiplier = null;
        $user->individual_xp_multiplier_expires_at = null;
        $user->individual_xp_multiplier_reason = null;
        $user->save();
        AuditLogger::logAdmin('members.xp_multiplier_removed', 'users', $user->id, [], $request);

        return back()->with('success', "Individual XP multiplier removed for {$user->name}");
    }
}
