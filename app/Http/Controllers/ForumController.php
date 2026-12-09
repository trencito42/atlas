<?php

namespace App\Http\Controllers;

use App\Models\Forum;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ForumController extends Controller
{
    public function index()
    {
        // Cache the entire forum structure for 10 minutes to dramatically improve performance
        $categories = Cache::remember('forum_categories_structure', 600, function() {
            return Forum::select('id', 'name', 'description', 'type', 'parent_id', 'sort_order', 'icon')
                ->with([
                    'children' => function($q) {
                        $q->select('id', 'name', 'description', 'parent_id', 'sort_order', 'icon', 'created_at', 'updated_at')
                          ->orderBy('sort_order')
                          ->withCount('topics');
                    }
                ])
                ->where(function($query) {
                    $query->where('type', Forum::TYPE_CATEGORY)
                          ->orWhere(function($q) {
                              $q->whereNull('parent_id')
                                ->whereNull('server_id');
                          });
                })
                ->whereNull('server_id')
                ->orderBy('sort_order')
                ->get();
        });

        // Cache permission filtering per user for 5 minutes to avoid repeated Gate checks
        if (Auth::check()) {
            $user = Auth::user();
            $userId = $user->id;
            
            $categories = Cache::remember("forum_categories_user_{$userId}", 300, function() use ($categories, $user) {
                // Filter each level based on access
                $categories->each(function($category) use ($user) {
                    // Filter forums
                    $category->setRelation('children', $category->children->filter(function($forum) use ($user) {
                        $hasAccess = Gate::forUser($user)->allows('access-forum', $forum);
                        
                        // Filter subforums for this forum
                        $forum->setRelation('children', $forum->children->filter(function($subforum) use ($user) {
                            return Gate::forUser($user)->allows('access-forum', $subforum);
                        })->values());
                        
                        return $hasAccess || $forum->children->count() > 0;
                    })->values());
                });
                
                // Keep only categories that themselves are accessible or have any accessible child
                return $categories->filter(function($category) use ($user) {
                    return Gate::forUser($user)->allows('access-forum', $category) || ($category->children && $category->children->count() > 0);
                })->values();
            });
        }

        // Cache online users for 5 minutes and reduce to 10 users for better performance
        $onlineUsers = Cache::remember('online_users_forum', 300, function() {
            return User::select('id', 'name', 'avatar', 'last_seen')
                ->where('last_seen', '>=', now()->subMinutes(5))
                ->orderBy('name')
                ->limit(10)
                ->get();
        });

        // Set breadcrumbs
        $breadcrumbs = [
            ['title' => 'Home', 'url' => route('home')],
            ['title' => 'Community', 'url' => null]
        ];

        return view('forums.index', compact('categories','onlineUsers', 'breadcrumbs'));
    }

    public function show(Forum $forum)
    {
        // Enforce access control for authenticated users
        if (auth()->check() && Gate::denies('access-forum', $forum)) {
            abort(404);
        }

        // Cache expensive calculations for 5 minutes
        $forumId = $forum->id;
        
        // Topic listing with optimized eager loading
        $topics = $forum->topics()
            ->with(['user:id,name,avatar', 'latestPost.user:id,name,avatar'])
            ->withCount('posts')
            ->orderBy('is_sticky', 'desc')
            ->orderBy('updated_at', 'desc')
            ->paginate(20);

        // Cache forum stats to avoid expensive recursive queries
        $forumStats = Cache::remember("forum_stats_{$forumId}", 300, function() use ($forum) {
            // Load minimal data needed
            $forum->loadCount(['topics', 'children']);
            
            // Get all child forum IDs once
            $forumIds = collect([$forum->id]);
            $this->addChildForumIds($forum, $forumIds);
            
            // Use raw queries for better performance
            $postsCount = DB::table('posts')
                ->join('topics', 'posts.topic_id', '=', 'topics.id')
                ->whereIn('topics.forum_id', $forumIds)
                ->count();
                
            $membersCount = DB::table('users')
                ->join('posts', 'users.id', '=', 'posts.user_id')
                ->join('topics', 'posts.topic_id', '=', 'topics.id')
                ->whereIn('topics.forum_id', $forumIds)
                ->distinct('users.id')
                ->count();
                
            $onlineCount = DB::table('users')
                ->join('posts', 'users.id', '=', 'posts.user_id')
                ->join('topics', 'posts.topic_id', '=', 'topics.id')
                ->whereIn('topics.forum_id', $forumIds)
                ->where('users.last_seen', '>=', now()->subMinutes(5))
                ->distinct('users.id')
                ->count();
                
            return compact('postsCount', 'membersCount', 'onlineCount');
        });

        return view('forums.show', array_merge(
            compact('forum', 'topics'), 
            $forumStats
        ));
    }

    /**
     * Recursively add child forum IDs to collection
     */
    private function addChildForumIds(Forum $forum, &$forumIds)
    {
        foreach ($forum->children as $child) {
            $forumIds->push($child->id);
            $this->addChildForumIds($child, $forumIds);
        }
    }
}
