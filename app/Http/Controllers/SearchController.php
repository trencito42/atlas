<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Topic;
use App\Models\Post;
use App\Models\StatusUpdate;
use App\Models\Server;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    /**
     * Show the search page
     */
    public function index(Request $request)
    {
        return view('search.index');
    }

    /**
     * Perform a global search across different models
     */
    public function search(Request $request)
    {
        $query = $request->input('q');
        $type = $request->input('type', 'all');
        $perPage = $request->input('per_page', 10);
        
        if (empty($query) || strlen($query) < 2) {
            return response()->json([
                'query' => $query,
                'results' => [],
                'count' => 0
            ]);
        }
        
        // Track results for each type
        $results = [];
        $count = 0;

        // Users search
        if ($type === 'all' || $type === 'users') {
            $users = User::where('name', 'like', "%{$query}%")
                ->orderBy('name')
                ->limit($perPage)
                ->get(['id', 'name', 'avatar']);
                
            $results['users'] = $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar' => $user->avatar,
                    'url' => route('profile.public', $user->name),
                    'type' => 'user'
                ];
            });
            $count += $users->count();
        }

        // Topics search
        if ($type === 'all' || $type === 'topics') {
            $topics = Topic::where('title', 'like', "%{$query}%")
                ->orderBy('created_at', 'desc')
                ->limit($perPage)
                ->get(['id', 'title', 'user_id', 'created_at']);
                
            $results['topics'] = $topics->map(function ($topic) {
                return [
                    'id' => $topic->id,
                    'title' => $topic->title,
                    'url' => route('topics.show', $topic->id),
                    'author' => $topic->user ? $topic->user->name : 'Unknown',
                    'date' => $topic->created_at->diffForHumans(),
                    'type' => 'topic'
                ];
            });
            $count += $topics->count();
        }
        
        // Posts search
        if ($type === 'all' || $type === 'posts') {
            $posts = Post::where('content', 'like', "%{$query}%")
                ->orderBy('created_at', 'desc')
                ->limit($perPage)
                ->get(['id', 'content', 'user_id', 'topic_id', 'created_at']);
                
            $results['posts'] = $posts->map(function ($post) {
                // Strip BBCode and get excerpt
                $content = strip_tags(preg_replace('/\[.*?\]/', '', $post->content));
                $excerpt = strlen($content) > 100 ? substr($content, 0, 100) . '...' : $content;
                
                return [
                    'id' => $post->id,
                    'content' => $excerpt,
                    'url' => route('topics.show', $post->topic_id) . "#post-" . $post->id,
                    'author' => $post->user ? $post->user->name : 'Unknown',
                    'date' => $post->created_at->diffForHumans(),
                    'type' => 'post'
                ];
            });
            $count += $posts->count();
        }
        
        // Status updates search
        if ($type === 'all' || $type === 'statuses') {
            $statuses = StatusUpdate::where('content', 'like', "%{$query}%")
                ->orderBy('created_at', 'desc')
                ->limit($perPage)
                ->get(['id', 'content', 'user_id', 'created_at']);
                
            $results['statuses'] = $statuses->map(function ($status) {
                // Strip BBCode and get excerpt
                $content = strip_tags(preg_replace('/\[.*?\]/', '', $status->content));
                $excerpt = strlen($content) > 100 ? substr($content, 0, 100) . '...' : $content;
                
                return [
                    'id' => $status->id,
                    'content' => $excerpt,
                    'url' => route('profile.show', $status->user_id) . "#status-" . $status->id,
                    'author' => $status->user ? $status->user->name : 'Unknown',
                    'date' => $status->created_at->diffForHumans(),
                    'type' => 'status'
                ];
            });
            $count += $statuses->count();
        }
        
        // Servers search
        if ($type === 'all' || $type === 'servers') {
            $servers = Server::where('name', 'like', "%{$query}%")
                ->orWhere('description', 'like', "%{$query}%")
                ->orderBy('name')
                ->limit($perPage)
                ->get(['id', 'name', 'ip', 'port', 'description', 'game_type']);
                
            $results['servers'] = $servers->map(function ($server) {
                return [
                    'id' => $server->id,
                    'name' => $server->name,
                    'url' => route('servers.show', $server->id),
                    'description' => $server->description,
                    'game' => $server->game_type,
                    'address' => $server->ip . ':' . $server->port,
                    'type' => 'server'
                ];
            });
            $count += $servers->count();
        }

        return response()->json([
            'query' => $query,
            'results' => $results,
            'count' => $count
        ]);
    }
}