<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Post;
use App\Models\Server;
use App\Models\Topic;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    protected function buildPersonalizedFeed($user)
    {
        // If already implemented elsewhere (e.g., trait/service) just delegate
        if (method_exists($user, 'personalizedFeed')) {
            return collect($user->personalizedFeed());
        }

        $followedUserIds = $user->follows()->pluck('users.id');
        $followedTopicIds = $user->followedTopics()->pluck('topics.id');

        $posts = \App\Models\Post::with(['topic.forum', 'user'])
            ->where(function ($q) use ($followedUserIds, $followedTopicIds) {
                $q->whereIn('user_id', $followedUserIds)
                    ->orWhereIn('topic_id', $followedTopicIds);
            })
            ->latest()->take(20)->get();

        $topics = \App\Models\Topic::with(['forum', 'user'])
            ->whereIn('user_id', $followedUserIds)
            ->latest()->take(10)->get();

        $statuses = collect();
        if (class_exists(\App\Models\StatusUpdate::class)) {
            $statuses = \App\Models\StatusUpdate::with('user')
                ->whereIn('user_id', $followedUserIds)
                ->latest()->take(10)->get();
        }

        // Combine everything directly as models
        $combined = $posts->map(function ($p) {
            $p->feed_type = 'post';

            return $p;
        })->concat(
            $topics->map(function ($t) {
                $t->feed_type = 'topic';

                return $t;
            })
        )->concat(
            $statuses->map(function ($s) {
                $s->feed_type = 'status';

                return $s;
            })
        );

        return $combined->sortByDesc('created_at')->values();
    }

    public function index()
    {
        $user = Auth::user()->load('level');

        // Check if user is banned and redirect to banned page
        if ($user->is_site_banned) {
            return redirect()->route('banned');
        }

        // Metrics
        $postsCount = Post::where('user_id', $user->id)->count();
        $topicsCount = Topic::where('user_id', $user->id)->count();
        $messagesSent = Message::where('user_id', $user->id)->count();
        $joinDate = $user->created_at;
        $lastActivity = $user->last_seen ?? null;
        $reputation = $user->reputation ?? 0; // if implemented

        // Recent content
        $recentPosts = Post::with(['topic.forum'])
            ->where('user_id', $user->id)
            ->latest('created_at')->take(5)->get();
        $recentTopics = Topic::with('forum')
            ->where('user_id', $user->id)
            ->latest('created_at')->take(5)->get();

        // Recent activity feed (mix topics and posts)
        $recentActivity = [];
        foreach ($recentTopics as $t) {
            $recentActivity[] = [
                'icon' => 'article',
                'message' => 'Created topic: '.$t->title,
                'time' => $t->created_at->diffForHumans(),
            ];
        }
        foreach ($recentPosts as $p) {
            $recentActivity[] = [
                'icon' => 'comment',
                'message' => 'Replied in: '.($p->topic->title ?? 'topic'),
                'time' => $p->created_at->diffForHumans(),
            ];
        }
        // Sort by time descending using timestamps
        usort($recentActivity, function ($a, $b) {
            return strcmp($b['time'], $a['time']);
        });
        $recentActivity = array_slice($recentActivity, 0, 8);

        // Live servers (top 5 online by players)
        $liveServers = Server::with('latestStat')
            ->get()
            ->filter(fn ($s) => $s->latestStat && $s->latestStat->is_online)
            ->sortByDesc(fn ($s) => $s->latestStat->players ?? 0)
            ->take(5)
            ->map(function ($s) {
                return (object) [
                    'name' => $s->name,
                    'current_players' => $s->latestStat->players ?? 0,
                    'max_players' => $s->latestStat->max_players ?? 0,
                ];
            });

        // Recent messages for sidebar (approx)
        $unreadMessages = Message::with(['user', 'conversation'])
            ->whereHas('conversation.participants', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->where('user_id', '!=', $user->id)
            ->latest('created_at')
            ->take(5)
            ->get();

        $feedItems = $this->buildPersonalizedFeed($user);
        // Filter by user feed preferences if model has them
        if (isset($user->feed_show_posts) || isset($user->feed_show_topics) || isset($user->feed_show_statuses)) {
            $feedItems = $feedItems->filter(function ($item) use ($user) {
                $type = $item->feed_type ?? null;

                return match ($type) {
                    'post','reply' => (bool) $user->feed_show_posts,
                    'topic' => (bool) $user->feed_show_topics,
                    'status' => (bool) $user->feed_show_statuses,
                    default => true
                };
            })->values();
        }

        return view('dashboard', compact(
            'user',
            'postsCount', 'topicsCount', 'messagesSent', 'joinDate', 'lastActivity', 'reputation',
            'recentPosts', 'recentTopics', 'recentActivity', 'liveServers', 'unreadMessages', 'feedItems'
        ));
    }
}
