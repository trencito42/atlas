<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Forum;
use App\Models\Post;
use App\Models\Server;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class LinkPreviewController extends Controller
{
    public function __invoke(Request $request)
    {
        $url = $request->query('url');
        if (! $url) {
            return response()->json(['error' => 'Missing url parameter'], 422);
        }

        // Only handle internal links; otherwise return minimal
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && $host !== $request->getHost()) {
            return response()->json(['type' => 'external']);
        }

        // Parse path & fragment
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $fragment = parse_url($url, PHP_URL_FRAGMENT);

        // /topics/{id}
        if (preg_match('#^/topics/(\d+)$#', rtrim($path, '/'), $m)) {
            $topicId = (int) $m[1];
            $topic = Topic::with(['forum', 'user'])->find($topicId);
            if (! $topic) {
                return response()->json(['error' => 'Not found'], 404);
            }
            if (auth()->check() && Gate::denies('access-forum', $topic->forum)) {
                return response()->json(['error' => 'Forbidden'], 403);
            }

            // If fragment references a post
            if ($fragment && preg_match('#^post-(\d+)$#', $fragment, $pm)) {
                $post = Post::with('user')->where('topic_id', $topic->id)->find($pm[1]);
                if ($post && $post->topic_id === $topic->id && $post->user) {
                    return response()->json([
                        'type' => 'post',
                        'topic_id' => $topic->id,
                        'post_id' => $post->id,
                        'title' => $topic->title,
                        'excerpt' => self::trimExcerpt($post->content),
                        'user' => [
                            'id' => $post->user->id,
                            'name' => $post->user->name,
                            'avatar_url' => $post->user->avatar_url,
                        ],
                        'url' => $url,
                    ]);
                }
            }

            return response()->json([
                'type' => 'topic',
                'topic_id' => $topic->id,
                'title' => $topic->title,
                'posts_count' => $topic->posts()->count(),
                'user' => $topic->user ? [
                    'id' => $topic->user->id,
                    'name' => $topic->user->name,
                    'avatar_url' => $topic->user->avatar_url,
                ] : null,
                'url' => $url,
            ]);
        }

        // /servers/{id}
        if (preg_match('#^/servers/(\d+)$#', rtrim($path, '/'), $m)) {
            $serverId = (int) $m[1];
            $server = Server::with('latestStat')->find($serverId);
            if (! $server) {
                return response()->json(['error' => 'Not found'], 404);
            }

            $stat = $server->latestStat;
            $isOnline = $stat && $stat->is_online;
            $players = $stat ? $stat->players : 0;
            $maxPlayers = $stat ? $stat->max_players : 0;
            $currentMap = $stat && $stat->map ? $stat->map : null;

            return response()->json([
                'type' => 'server',
                'server_id' => $server->id,
                'title' => $server->name,
                'description' => $server->description ? self::trimExcerpt($server->description, 100) : null,
                'map' => $currentMap,
                'players' => $players,
                'max_players' => $maxPlayers,
                'is_online' => $isOnline,
                'game_type' => $server->game_type ?? null,
                'url' => $url,
            ]);
        }

        // /servers (servers list)
        if (preg_match('#^/servers/?$#', rtrim($path, '/'))) {
            return response()->json([
                'type' => 'servers_list',
                'title' => 'Game Servers',
                'description' => 'Browse all available game servers',
                'url' => $url,
            ]);
        }

        // /forums/{id}
        if (preg_match('#^/forums/(\d+)$#', rtrim($path, '/'), $m)) {
            $forumId = (int) $m[1];
            $forum = Forum::find($forumId);
            if (! $forum) {
                return response()->json(['error' => 'Not found'], 404);
            }
            if (auth()->check() && Gate::denies('access-forum', $forum)) {
                return response()->json(['error' => 'Forbidden'], 403);
            }

            return response()->json([
                'type' => 'forum',
                'forum_id' => $forum->id,
                'title' => $forum->name,
                'description' => $forum->description ? self::trimExcerpt($forum->description, 100) : null,
                'topics_count' => $forum->topics()->count(),
                'url' => $url,
            ]);
        }

        // /forums (forums list)
        if (preg_match('#^/forums/?$#', rtrim($path, '/'))) {
            return response()->json([
                'type' => 'forums_list',
                'title' => 'Community Forums',
                'description' => 'Browse all forum categories and discussions',
                'url' => $url,
            ]);
        }

        // /profile/{username}
        if (preg_match('#^/profile/([^/]+)$#', rtrim($path, '/'), $m)) {
            $username = urldecode($m[1]);
            $user = User::where('name', $username)->first();
            if (! $user) {
                return response()->json(['error' => 'Not found'], 404);
            }

            return response()->json([
                'type' => 'profile',
                'user_id' => $user->id,
                'title' => $user->name."'s Profile",
                'description' => $user->bio ? self::trimExcerpt($user->bio, 100) : null,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar_url' => $user->avatar ?? $user->steam_avatar ?? '/images/default-avatar.png',
                ],
                'url' => $url,
            ]);
        }

        // Root / (homepage)
        if (preg_match('#^/?$#', rtrim($path, '/'))) {
            return response()->json([
                'type' => 'homepage',
                'title' => config('product.community.name'),
                'description' => 'Gaming community with servers, forums and more',
                'url' => $url,
            ]);
        }

        return response()->json(['type' => 'unknown']);
    }

    private static function trimExcerpt(string $text, int $limit = 140): string
    {
        // Remove BBCode tags first
        $plain = preg_replace('/\[([^\]]+)\]/', '', $text);
        // Remove HTML tags
        $plain = strip_tags($plain);
        // Clean up whitespace
        $plain = preg_replace('/\s+/', ' ', $plain);

        return Str::limit(trim($plain), $limit);
    }
}
