<?php

namespace App\Http\Controllers;

use App\Models\Badge;
use App\Models\Post;
use App\Models\Topic;

class BestAnswerController extends Controller
{
    public function mark(Post $post)
    {
        $topic = $post->topic()->with('forum')->first();
        $user = auth()->user();
        abort_unless($topic, 404);
        if (! ($user && ($user->id === $topic->user_id || $user->can('moderate', $topic->forum)))) {
            abort(403);
        }
        // Unset previous
        if ($topic->best_post_id && $topic->best_post_id !== $post->id) {
            Post::where('id', $topic->best_post_id)->update(['is_best_answer' => false]);
        }
        $post->is_best_answer = true;
        $post->save();
        $topic->best_post_id = $post->id;
        $topic->save();

        // Award XP & possible badge/notification (idempotent-ish)
        try {
            $answerAuthor = $post->user; // may be null if deleted user edge case
            if ($answerAuthor) {
                // Simple XP grant; integrate with existing XP system if service/helper exists
                if (function_exists('award_xp')) {
                    // Avoid duplicate XP if already best answer earlier (topic switched) by checking a pivot/log if available.
                    award_xp($answerAuthor, config('xp.best_answer', 50), 'Best answer on topic #'.$topic->id);
                } elseif (method_exists($answerAuthor, 'increment')) {
                    // Fallback: naive xp column increment if present
                    if (isset($answerAuthor->xp)) {
                        $answerAuthor->increment('xp', (int) (config('xp.best_answer', 50)));
                    }
                }
                // Optional: badge assignment hook
                if (class_exists(Badge::class) && method_exists($answerAuthor, 'giveBadgeIfNotHas')) {
                    try {
                        $answerAuthor->giveBadgeIfNotHas('helpful');
                    } catch (\Throwable $e) { /* swallow */
                    }
                }
            }
        } catch (\Throwable $e) {
            // Log silently without breaking UX
            if (function_exists('logger')) {
                logger()->warning('Best answer reward failed: '.$e->getMessage());
            }
        }

        return back()->with('status', 'Marked best answer');
    }

    public function unmark(Post $post)
    {
        $topic = $post->topic()->with('forum')->first();
        $user = auth()->user();
        abort_unless($topic, 404);
        if (! ($user && ($user->id === $topic->user_id || $user->can('moderate', $topic->forum)))) {
            abort(403);
        }
        if ($topic->best_post_id === $post->id) {
            $topic->best_post_id = null;
            $topic->save();
        }
        $post->is_best_answer = false;
        $post->save();

        return back()->with('status', 'Best answer removed');
    }
}
