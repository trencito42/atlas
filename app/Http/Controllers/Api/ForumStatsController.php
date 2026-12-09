<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Forum;
use App\Models\Post;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ForumStatsController extends Controller
{
    public function getForumStats(Forum $forum)
    {
        // Cache forum stats for 5 minutes
        $cacheKey = "forum_stats_{$forum->id}";

        return Cache::remember($cacheKey, 300, function () use ($forum) {
            $stats = [
                'id' => $forum->id,
                'topics_count' => $forum->topics()->count(),
                'posts_count' => Post::whereHas('topic', function ($q) use ($forum) {
                    $q->where('forum_id', $forum->id);
                })->count(),
                'latest_topic' => null,
                'latest_post' => null,
            ];

            // Get latest topic with user info
            $latestTopic = $forum->topics()
                ->with(['user.groups', 'latestPost.user.groups'])
                ->latest('last_post_at')
                ->first();
            if ($latestTopic) {
                $stats['latest_topic'] = [
                    'id' => $latestTopic->id,
                    'title' => $latestTopic->title,
                    'url' => route('topics.show', $latestTopic->id),
                    'created_at' => $latestTopic->created_at->diffForHumans(),
                    'user' => [
                        'id' => $latestTopic->user->id,
                        'name' => $latestTopic->user->name,
                        'avatar_url' => $latestTopic->user->avatar_url ?? '/images/default-avatar.jpg',
                        'group_color' => $latestTopic->user->groups->first()->color ?? null,
                        'group_name' => $latestTopic->user->groups->first()->name ?? null,
                    ],
                ];

                if ($latestTopic->latestPost) {
                    $stats['latest_post'] = [
                        'id' => $latestTopic->latestPost->id,
                        'created_at' => $latestTopic->latestPost->created_at->diffForHumans(),
                        'user' => [
                            'id' => $latestTopic->latestPost->user->id,
                            'name' => $latestTopic->latestPost->user->name,
                            'avatar_url' => $latestTopic->latestPost->user->avatar_url ?? '/images/default-avatar.jpg',
                            'group_color' => $latestTopic->latestPost->user->groups->first()->color ?? null,
                            'group_name' => $latestTopic->latestPost->user->groups->first()->name ?? null,
                        ],
                    ];
                }
            }

            return $stats;
        });
    }

    public function getMultipleForumStats(Request $request)
    {
        $forumIds = $request->validate([
            'forum_ids' => 'required|array|max:20',
            'forum_ids.*' => 'integer|exists:forums,id',
        ])['forum_ids'];

        $stats = [];
        foreach ($forumIds as $forumId) {
            $forum = Forum::find($forumId);
            if ($forum) {
                $stats[$forumId] = $this->getForumStats($forum);
            }
        }

        return response()->json($stats);
    }
}
