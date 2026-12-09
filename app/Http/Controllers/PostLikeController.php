<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostLike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PostLikeController extends Controller
{
    public function store(Post $post, Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Permissions: cannot like own post unless allowed
        $isOwn = $post->user_id === $user->id;
        if ($isOwn && ! $user->hasGroupPermission('can_like_own_posts')) {
            return response()->json(['error' => "You can't like your own post."], 403);
        }
        if (! $isOwn && ! $user->hasGroupPermission('can_like_posts')) {
            return response()->json(['error' => "You don't have permission to like posts."], 403);
        }

        // Idempotent: ignore if already liked
        $liked = PostLike::firstOrCreate(['post_id' => $post->id, 'user_id' => $user->id]);
        if ($liked->wasRecentlyCreated) {
            // Increment counters
            $post->increment('like_count');
            // Reputation: +1 to post owner
            if ($post->user_id) {
                \App\Models\User::where('id', $post->user_id)->increment('reputation');
                $owner = \App\Models\User::find($post->user_id);
                if ($owner) {
                    $owner->addActivityXp(config('xp.per_like_received', 2));
                    $owner->assignLevel();
                }
            }
            $user->addActivityXp(config('xp.per_like_given', 1));
            $user->assignLevel();
        }

        return response()->json(['success' => true, 'like_count' => (int) $post->fresh()->like_count]);
    }

    public function destroy(Post $post)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $like = PostLike::where(['post_id' => $post->id, 'user_id' => $user->id])->first();
        if ($like) {
            $like->delete();
            $post->decrement('like_count');
            // Reputation: -1 to post owner
            if ($post->user_id) {
                \App\Models\User::where('id', $post->user_id)->decrement('reputation');
                $owner = \App\Models\User::find($post->user_id);
                if ($owner) {
                    $owner->addActivityXp(-1 * config('xp.per_like_received', 2));
                    $owner->assignLevel();
                }
            }
            $user->addActivityXp(-1 * config('xp.per_like_given', 1));
            $user->assignLevel();
        }

        return response()->json(['success' => true, 'like_count' => max(0, (int) $post->fresh()->like_count)]);
    }
}
