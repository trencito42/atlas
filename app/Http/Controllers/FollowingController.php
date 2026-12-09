<?php

namespace App\Http\Controllers;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class FollowingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $followingUsers = $user->follows()->withCount(['followers'])->paginate(20, ['*'], 'users_page');
        $followingTopics = $user->followedTopics()->with(['forum', 'user'])->latest()->paginate(20, ['*'], 'topics_page');

        return view('following.index', compact('user', 'followingUsers', 'followingTopics'));
    }

    public function unfollowUser(User $user)
    {
        $auth = Auth::user();
        if ($auth->isFollowingUser($user)) {
            $auth->follows()->detach($user->id);
        }

        return back()->with('status', 'Unfollowed '.$user->name);
    }

    public function unfollowTopic(Topic $topic)
    {
        $auth = Auth::user();
        if ($auth->isFollowingTopic($topic)) {
            $auth->followedTopics()->detach($topic->id);
        }

        return back()->with('status', 'Topic unfollowed');
    }
}
