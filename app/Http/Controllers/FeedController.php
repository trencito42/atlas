<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Post;
use App\Models\Topic;
use App\Models\StatusUpdate;

class FeedController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $followedUserIds = $user->follows()->pluck('users.id')->toArray();
        $followedTopicIds = $user->followedTopics()->pluck('topics.id')->toArray();

        $posts = Post::with(['topic.forum','user'])
            ->whereIn('user_id', $followedUserIds)
            ->orWhereIn('topic_id', $followedTopicIds)
            ->latest()->limit(30)->get();

        $topics = Topic::with(['forum','user'])
            ->whereIn('user_id', $followedUserIds)
            ->latest()->limit(15)->get();

        $statuses = method_exists($user,'statusUpdates') ? \App\Models\StatusUpdate::with('user')
            ->whereIn('user_id',$followedUserIds)
            ->latest()->limit(15)->get() : collect();

        return view('feed.index', compact('posts','topics','statuses','user'));
    }
}
