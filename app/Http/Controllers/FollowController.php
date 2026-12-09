<?php

namespace App\Http\Controllers;

use App\Models\Topic;
use App\Models\User;
use App\Notifications\GenericDatabaseNotification;
use Illuminate\Support\Facades\Notification;

class FollowController extends Controller
{
    public function followUser(User $user)
    {
        abort_if(auth()->id() === $user->id, 403);
        if (! auth()->user()->isFollowingUser($user)) {
            auth()->user()->follows()->attach($user->id);
            // Notify followed user
            try {
                Notification::send($user, new GenericDatabaseNotification([
                    'message' => auth()->user()->name.' started following you',
                    'url' => route('profile.public', ['username' => auth()->user()->name]),
                ]));
            } catch (\Throwable $e) { /* ignore */
            }
        }

        return back()->with('status', 'Now following '.$user->name);
    }

    public function unfollowUser(User $user)
    {
        if (auth()->user()->isFollowingUser($user)) {
            auth()->user()->follows()->detach($user->id);
        }

        return back()->with('status', 'Unfollowed '.$user->name);
    }

    public function followTopic(Topic $topic)
    {
        if (! auth()->user()->isFollowingTopic($topic)) {
            auth()->user()->followedTopics()->attach($topic->id);
            // Notify topic owner (if not self)
            if ($topic->user_id && $topic->user_id !== auth()->id()) {
                try {
                    Notification::send($topic->user, new GenericDatabaseNotification([
                        'message' => auth()->user()->name.' followed your topic: '.$topic->title,
                        'url' => route('topics.show', $topic),
                    ]));
                } catch (\Throwable $e) { /* ignore */
                }
            }
        }

        return back()->with('status', 'Topic followed');
    }

    public function unfollowTopic(Topic $topic)
    {
        if (auth()->user()->isFollowingTopic($topic)) {
            auth()->user()->followedTopics()->detach($topic->id);
        }

        return back()->with('status', 'Topic unfollowed');
    }
}
