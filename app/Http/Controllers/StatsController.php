<?php

namespace App\Http\Controllers;

use App\Models\Forum;
use App\Models\Post;
use App\Models\Server;
use App\Models\ServerStat;
use App\Models\Topic;
use App\Models\User;

class StatsController extends Controller
{
    public function index()
    {
        $totals = [
            'users' => User::count(),
            'posts' => Post::count(),
            'topics' => Topic::count(),
            'servers' => Server::count(),
            'servers_online' => ServerStat::where('is_online', true)
                ->where('queried_at', '>=', now()->subHour())->distinct('server_id')->count('server_id'),
        ];

        $topForums = Forum::withCount('topics')
            ->orderByDesc('topics_count')
            ->take(5)->get(['id', 'name']);

        $topPosters = User::withCount('posts')
            ->orderByDesc('posts_count')
            ->take(5)->get(['id', 'name']);

        $topServers = Server::with('latestStat')
            ->get()->sortByDesc(fn ($s) => $s->latestStat->players ?? 0)->take(5);

        return view('stats.index', compact('totals', 'topForums', 'topPosters', 'topServers'));
    }
}
