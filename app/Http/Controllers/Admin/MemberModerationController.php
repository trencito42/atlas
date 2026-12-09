<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BanMemberRequest;
use App\Http\Requests\Admin\BulkMemberActionRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Members\MemberModeration;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Admin CP → Members: site bans, e-mail verification and bulk actions. Admin-only (ADR-018). */
class MemberModerationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    public function ban(BanMemberRequest $request, User $user, MemberModeration $moderation): RedirectResponse
    {
        if (! $moderation->canBan($user, $request->user())) {
            return back()->with('error', 'Administrators and your own account cannot be banned.');
        }
        $reason = $request->validated('reason');
        $until = $request->validated('until');
        $moderation->ban($user, $request->user(), $reason, $until ? Carbon::parse($until) : null);
        AuditLogger::logAdmin('members.banned', 'users', $user->id, ['reason' => $reason], $request);

        return back()->with('success', "{$user->name} has been banned.");
    }

    public function unban(Request $request, User $user, MemberModeration $moderation): RedirectResponse
    {
        $moderation->unban($user);
        AuditLogger::logAdmin('members.unbanned', 'users', $user->id, [], $request);

        return back()->with('success', "{$user->name} has been unbanned.");
    }

    public function toggleVerification(Request $request, User $user, MemberModeration $moderation): JsonResponse
    {
        $verified = $user->email_verified_at === null;
        $moderation->setVerified($user, $verified);
        AuditLogger::logAdmin($verified ? 'members.verified' : 'members.unverified', 'users', $user->id, [], $request);

        return response()->json(['success' => true, 'message' => 'Verification status updated']);
    }

    /** Members → select rows → action. */
    public function bulk(BulkMemberActionRequest $request, MemberModeration $moderation): RedirectResponse
    {
        $actor = $request->user();
        $action = $request->validated('action');
        $done = 0;
        $skipped = 0;

        User::whereIn('id', $request->validated('ids'))->get()->each(function (User $user) use ($action, $actor, $moderation, &$done, &$skipped) {
            if ($action === 'ban' && ! $moderation->canBan($user, $actor)) {
                $skipped++;

                return;
            }
            match ($action) {
                'verify' => $moderation->setVerified($user, true),
                'unverify' => $moderation->setVerified($user, false),
                'unban' => $moderation->unban($user),
                'ban' => $moderation->ban($user, $actor, 'Bulk action'),
            };
            $done++;
        });
        AuditLogger::logAdmin('members.bulk_'.$action, 'users', null, ['ids' => $request->validated('ids'), 'skipped' => $skipped], $request);

        $message = BulkMemberActionRequest::ACTIONS[$action].": {$done} ".Str::plural('member', $done).'.';
        if ($skipped) {
            $message .= " {$skipped} skipped (administrators and your own account cannot be banned).";
        }

        return back()->with('success', $message);
    }
}
