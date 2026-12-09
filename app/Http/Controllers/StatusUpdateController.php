<?php

namespace App\Http\Controllers;

use App\Models\StatusUpdate;
use App\Models\StatusUpdateLike;
use App\Models\StatusUpdateReply;
use App\Models\StatusUpdateReplyLike;
use App\Models\User;
use App\Notifications\Mentioned;
use App\Notifications\StatusUpdateLiked;
use App\Notifications\StatusUpdateReplied;
use App\Services\AuditLogger;
use App\Services\ContentFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class StatusUpdateController extends Controller
{
    private function notifyMentionsInText(string $text, \Closure $notify): void
    {
        // Require permission to mention
        if (! (auth()->check() && auth()->user()->hasGroupPermission('can_mention_users'))) {
            return;
        }
        if (! preg_match_all('/@([A-Za-z0-9_\.\-]{2,32})/', $text, $matches)) {
            return;
        }
        $names = array_unique($matches[1] ?? []);
        if (empty($names)) {
            return;
        }
        $users = User::whereIn('name', $names)->get();
        foreach ($users as $u) {
            $notify($u);
        }
    }

    public function store(Request $request)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $max = auth()->check() ? auth()->user()->maxStatusLength() : (int) config('xp.status_default_length', 2000);
        $data = $request->validate([
            'content' => 'required|string|max:'.$max,
        ]);
        // Language filter with bypass
        try {
            $canBypass = auth()->check() && auth()->user()->hasGroupPermission('bypass_language_filter');
            if (! $canBypass) {
                $filter = app(ContentFilterService::class);
                if ($bad = $filter->findInText($data['content'])) {
                    return back()->withErrors(['content' => "Your status contains a banned word: '{$bad}'. Please revise your content."])->withInput();
                }
            }
        } catch (\Throwable $e) { /* ignore */
        }
        $user = Auth::user();
        // Optional: group permission check for posting status updates (could add later)
        $status = StatusUpdate::create([
            'user_id' => $user->id,
            'content' => $data['content'],
        ]);

        // Log status update creation
        AuditLogger::logStatus('create', $status->id, [
            'content_length' => strlen($data['content']),
        ], $request);

        // Incremental XP for status creator
        $user->addActivityXp(config('xp.per_status_update', 3));
        $user->assignLevel();

        // Mentions in status content
        $this->notifyMentionsInText($data['content'], function ($mentionedUser) use ($status, $user) {
            if ($mentionedUser->id !== $user->id && ($mentionedUser->notify_mentions ?? true)) {
                $ctx = [
                    'status_id' => $status->id,
                    'by_user_id' => $user->id,
                    'by_user_name' => $user->name,
                    'url' => route('profile.public', $status->user->name).'#status-'.$status->id,
                ];
                try {
                    $mentionedUser->notify(new Mentioned('status', $ctx));
                } catch (\Throwable $e) { /* ignore */
                }
            }
        });

        return redirect()->back();
    }

    public function like(StatusUpdate $status, Request $request)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $user = Auth::user();

        // If already liked by this user, signal client to unlike via DELETE (409)
        $exists = StatusUpdateLike::where([
            'status_update_id' => $status->id,
            'user_id' => $user->id,
        ])->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'already_liked' => true,
                'like_count' => (int) $status->like_count,
            ], 409);
        }

        // Create like and increment counter
        StatusUpdateLike::create([
            'status_update_id' => $status->id,
            'user_id' => $user->id,
        ]);
        $status->increment('like_count');

        // Log status like
        AuditLogger::logStatus('like', $status->id, [
            'liked_by' => $user->id,
            'owner_id' => $status->user_id,
        ], $request);

        // Incremental XP for like actions
        $owner = $status->user;
        if ($owner) {
            $owner->addActivityXp(config('xp.per_status_like_received', 2));
            $owner->assignLevel();
        }
        $user->addActivityXp(config('xp.per_status_like_given', 1));
        $user->assignLevel();

        // Notify status owner on like
        if ($owner && $owner->id !== $user->id && ($owner->notify_status_likes ?? true)) {
            try {
                $owner->notify(new StatusUpdateLiked($status, $user));
            } catch (\Throwable $e) { /* ignore */
            }
        }

        return response()->json([
            'success' => true,
            'like_count' => (int) $status->fresh()->like_count,
        ]);
    }

    public function unlike(StatusUpdate $status, Request $request)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $user = Auth::user();
        $like = StatusUpdateLike::where(['status_update_id' => $status->id, 'user_id' => $user->id])->first();
        if ($like) {
            $like->delete();
            $status->decrement('like_count');

            // Log status unlike
            AuditLogger::logStatus('unlike', $status->id, [
                'unliked_by' => $user->id,
                'owner_id' => $status->user_id,
            ], $request);

            // Decrement XP: subtract raw values (will not apply multiplier retroactively)
            $status->user->addActivityXp(-1 * config('xp.per_status_like_received', 2));
            $status->user->assignLevel();
            $user->addActivityXp(-1 * config('xp.per_status_like_given', 1));
            $user->assignLevel();
        }

        return response()->json(['success' => true, 'like_count' => max(0, (int) $status->fresh()->like_count)]);
    }

    public function reply(StatusUpdate $status, Request $request)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $replyMax = auth()->check() ? min(auth()->user()->maxStatusLength(), (int) config('xp.status_reply_max', 1500)) : (int) config('xp.status_reply_max', 1500);
        $data = $request->validate([
            'content' => 'required|string|max:'.$replyMax,
            'parent_id' => 'nullable|exists:status_update_replies,id',
        ]);
        // Language filter with bypass
        try {
            $canBypass = auth()->check() && auth()->user()->hasGroupPermission('bypass_language_filter');
            if (! $canBypass) {
                $filter = app(ContentFilterService::class);
                if ($bad = $filter->findInText($data['content'])) {
                    return back()->withErrors(['content' => "Your reply contains a banned word: '{$bad}'. Please revise your content."])->withInput();
                }
            }
        } catch (\Throwable $e) { /* ignore */
        }
        $reply = StatusUpdateReply::create([
            'status_update_id' => $status->id,
            'user_id' => Auth::id(),
            'content' => $data['content'],
            'parent_id' => $data['parent_id'] ?? null,
        ]);

        // Optional: treat replies as small status-like XP (not in original config) - skip unless added to config

        // Log status reply creation
        AuditLogger::logStatus('reply', $status->id, [
            'reply_id' => $reply->id,
            'content_length' => strlen($data['content']),
            'is_nested' => ! empty($data['parent_id']),
        ], $request);

        // Notify status owner if not self and preference enabled
        $owner = $status->user;
        if ($owner && $owner->id !== Auth::id() && ($owner->notify_status_replies ?? true)) {
            try {
                $owner->notify(new StatusUpdateReplied($status, $reply));
            } catch (\Throwable $e) { /* ignore */
            }
        }

        // Mentions in reply
        $this->notifyMentionsInText($data['content'], function ($mentionedUser) use ($status) {
            $actor = Auth::user();
            if ($mentionedUser->id !== $actor->id && ($mentionedUser->notify_mentions ?? true)) {
                $ctx = [
                    'status_id' => $status->id,
                    'by_user_id' => $actor->id,
                    'by_user_name' => $actor->name,
                    'url' => route('profile.public', $status->user->name).'#status-'.$status->id,
                ];
                try {
                    $mentionedUser->notify(new Mentioned('status', $ctx));
                } catch (\Throwable $e) { /* ignore */
                }
            }
        });

        return redirect()->back();
    }

    public function destroy(StatusUpdate $status)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $user = Auth::user();
        if (! Gate::forUser($user)->allows('delete-status-update', $status)) {
            abort(403);
        }

        // Log status deletion
        AuditLogger::logStatus('delete', $status->id, [
            'deleted_by' => $user->id,
            'owner_id' => $status->user_id,
            'content_length' => strlen($status->content),
        ], request());

        // Delete replies then the status
        try {
            $status->replies()->delete();
        } catch (\Throwable $e) { /* ignore */
        }
        $status->delete();

        return redirect()->back()->with('status', 'Status update removed');
    }

    public function destroyReply(StatusUpdateReply $reply)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $user = Auth::user();
        if (! Gate::forUser($user)->allows('delete-status-reply', $reply)) {
            abort(403);
        }

        // Log reply deletion
        AuditLogger::logStatus('delete_reply', $reply->status_update_id, [
            'reply_id' => $reply->id,
            'deleted_by' => $user->id,
            'owner_id' => $reply->user_id,
            'content_length' => strlen($reply->content),
        ], request());

        $reply->delete();

        return redirect()->back()->with('status', 'Reply removed');
    }

    /**
     * Toggle like status for a status update reply
     *
     * @return JsonResponse
     */
    public function likeReply(StatusUpdateReply $reply, Request $request)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $user = Auth::user();

        // Check if user has permission to like status replies
        if (! $user->hasGroupPermission('can_like_status_replies')) {
            return response()->json(['error' => 'You do not have permission to like status replies'], 403);
        }

        // Check if reply is user's own and if they can like their own replies
        if ($reply->user_id == $user->id && ! $user->hasGroupPermission('can_like_own_status_replies')) {
            return response()->json(['error' => 'You cannot like your own replies'], 403);
        }

        // If already liked by this user, signal client to unlike via DELETE (409)
        $exists = StatusUpdateReplyLike::where([
            'status_update_reply_id' => $reply->id,
            'user_id' => $user->id,
        ])->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'already_liked' => true,
                'likes_count' => (int) $reply->likes_count,
            ], 409);
        }

        // Create like and increment counter
        StatusUpdateReplyLike::create([
            'status_update_reply_id' => $reply->id,
            'user_id' => $user->id,
        ]);
        $reply->increment('likes_count');

        // Log reply like
        AuditLogger::logStatus('like_reply', $reply->status_update_id, [
            'reply_id' => $reply->id,
            'liked_by' => $user->id,
            'owner_id' => $reply->user_id,
        ], $request);

        // Incremental XP for like actions (using same values as status likes)
        $owner = $reply->user;
        if ($owner) {
            $owner->addActivityXp(config('xp.per_status_like_received', 2));
            $owner->assignLevel();
        }
        $user->addActivityXp(config('xp.per_status_like_given', 1));
        $user->assignLevel();

        // Notify reply owner on like
        if ($owner && $owner->id !== $user->id && ($owner->notify_status_likes ?? true)) {
            try {
                $owner->notify(new StatusUpdateLiked($reply->status, $user, true, $reply));
            } catch (\Throwable $e) {
                // ignore notification errors
            }
        }

        return response()->json([
            'success' => true,
            'likes_count' => (int) $reply->fresh()->likes_count,
        ]);
    }

    /**
     * Unlike a status update reply
     *
     * @return JsonResponse
     */
    public function unlikeReply(StatusUpdateReply $reply, Request $request)
    {
        $this->middleware(['auth', 'site.ban.enforce']);
        $user = Auth::user();
        $like = StatusUpdateReplyLike::where(['status_update_reply_id' => $reply->id, 'user_id' => $user->id])->first();

        if ($like) {
            $like->delete();
            $reply->decrement('likes_count');

            // Log reply unlike
            AuditLogger::logStatus('unlike_reply', $reply->status_update_id, [
                'reply_id' => $reply->id,
                'unliked_by' => $user->id,
                'owner_id' => $reply->user_id,
            ], $request);

            // Decrement XP
            $reply->user->addActivityXp(-1 * config('xp.per_status_like_received', 2));
            $reply->user->assignLevel();
            $user->addActivityXp(-1 * config('xp.per_status_like_given', 1));
            $user->assignLevel();
        }

        return response()->json([
            'success' => true,
            'likes_count' => max(0, (int) $reply->fresh()->likes_count),
        ]);
    }
}
