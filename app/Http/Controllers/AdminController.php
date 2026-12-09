<?php

namespace App\Http\Controllers;

use App\Models\Forum;
use App\Models\Group;
use App\Models\Level;
use App\Models\Post;
use App\Models\Server;
use App\Models\Setting;
use App\Models\Topic;
use App\Models\User;
use App\Services\ServerQuery\QueryManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class AdminController extends Controller
{
    public function __construct()
    {
        // Every action here is Admin-only; AdminCapabilities documents which areas staff may use elsewhere.
        $this->middleware(['auth', 'role:Admin']);
    }

    // ...existing code...

    public function moveForum($forum, $direction)
    {
        $forum = Forum::findOrFail($forum);

        // Find siblings (same parent and server)
        $siblings = Forum::where('parent_id', $forum->parent_id)
            ->where('server_id', $forum->server_id)
            ->orderBy('sort_order')
            ->get();

        $index = $siblings->search(fn ($f) => $f->id === $forum->id);
        if ($index === false) {
            return back()->with('error', 'Forum not found in its group.');
        }

        if ($direction === 'up' && $index > 0) {
            $swapWith = $siblings[$index - 1];
        } elseif ($direction === 'down' && $index < $siblings->count() - 1) {
            $swapWith = $siblings[$index + 1];
        } else {
            return back(); // No move possible
        }

        // Swap sort_order values
        $temp = $forum->sort_order;
        $forum->sort_order = $swapWith->sort_order;
        $swapWith->sort_order = $temp;
        $forum->save();
        $swapWith->save();

        return back()->with('status', 'Forum order updated!');
    }
    // ...existing code...

    public function index()
    {
        $stats = [
            'users' => User::count(),
            'servers' => Server::count(),
            'topics' => Topic::count(),
            'posts' => Post::count(),
            'forums' => Forum::count(),
            'categories' => Forum::whereNull('parent_id')->whereNull('server_id')->count(),
            'subforums' => Forum::whereNotNull('parent_id')->whereNull('server_id')->count(),
            'server_forums' => Forum::whereNotNull('server_id')->count(),
            'total_forums' => Forum::count(),
            'online' => User::where('last_seen', '>=', now()->subMinutes(5))->count(),
            // Additional forum stats
            'posts_today' => Post::whereDate('created_at', today())->count(),
            'posts_week' => Post::where('created_at', '>=', now()->startOfWeek())->count(),
            'topics_today' => Topic::whereDate('created_at', today())->count(),
            'topics_week' => Topic::where('created_at', '>=', now()->startOfWeek())->count(),
            'users_week' => User::where('created_at', '>=', now()->startOfWeek())->count(),
            'users_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        $recentTopics = Topic::with(['user', 'forum'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $topForums = Forum::withCount('topics')
            ->orderByDesc('topics_count')
            ->take(5)
            ->get();

        // Most active users (by posts in last 30 days)
        $activeUsers = User::withCount(['posts' => function ($query) {
            $query->where('created_at', '>=', now()->subDays(30));
        }])
            ->orderByDesc('posts_count')
            ->take(5)
            ->get();

        // Level distribution
        $levelStats = Level::withCount('users')
            ->orderBy('sort_order')
            ->get();

        return view('admin.dashboard', compact('stats', 'recentTopics', 'topForums', 'activeUsers', 'levelStats'));
    }

    public function clearCache()
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('view:clear');
            Artisan::call('route:clear');

            return response()->json(['message' => 'Cache cleared successfully!']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to clear cache: '.$e->getMessage()], 500);
        }
    }

    public function runScheduler()
    {
        try {
            Artisan::call('schedule:run');
            $output = Artisan::output();

            return response()->json(['message' => 'Scheduler executed successfully!', 'output' => $output]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to run scheduler: '.$e->getMessage()], 500);
        }
    }

    public function optimize()
    {
        try {
            Artisan::call('optimize');
            Artisan::call('config:cache');
            Artisan::call('route:cache');

            return response()->json(['message' => 'Application optimized successfully!']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to optimize application: '.$e->getMessage()], 500);
        }
    }

    public function servers()
    {
        $servers = Server::with('latestStat')->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.servers.index', compact('servers'));
    }

    public function topics()
    {
        $topics = Topic::with(['user', 'forum'])->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.topics.index', compact('topics'));
    }

    public function posts()
    {
        $posts = Post::with(['user', 'topic'])->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.posts.index', compact('posts'));
    }

    public function pingServer(Server $server)
    {
        $qm = new QueryManager;
        $start = microtime(true);
        $data = $qm->query($server);
        $ms = (int) round((microtime(true) - $start) * 1000);

        return response()->json([
            'ok' => true,
            'response_time_ms' => $ms,
            'server' => [
                'id' => $server->id,
                'name' => $server->name,
                'ip' => $server->ip,
                'port' => $server->port,
            ],
            'query' => $data,
        ]);
    }

    // Forum Management Methods
    public function forums()
    {
        // Get categories (top-level forums)
        $categories = Forum::with(['children' => function ($q) {
            $q->with(['children' => function ($qq) {
                $qq->orderBy('sort_order');
            }])->orderBy('sort_order');
        }, 'server'])
            ->where(function ($query) {
                $query->where('type', Forum::TYPE_CATEGORY)
                    ->orWhere(function ($q) {
                        $q->whereNull('parent_id')
                            ->whereNull('server_id');
                    });
            })
            ->withCount('topics')
            ->orderBy('sort_order')
            ->get();

        $allForums = Forum::all(); // For stats calculation

        // Get all servers with their forums organized hierarchically
        $servers = Server::with(['forums' => function ($q) {
            $q->whereNull('parent_id') // Get only top-level server forums
                ->with(['children' => function ($qq) {
                    $qq->orderBy('sort_order')
                        ->with(['children' => function ($qqq) {
                            $qqq->orderBy('sort_order');
                        }]);
                }])
                ->orderBy('sort_order');
        }])
            ->get();

        return view('admin.forums.index', compact('categories', 'allForums', 'servers'));
    }

    public function createForum()
    {
        // Get categories first (top level)
        $categories = Forum::whereNull('parent_id')
            ->whereNull('server_id')
            ->orderBy('sort_order')
            ->get();

        // Initialize array to hold the hierarchically organized forums
        $hierarchicalForums = [];

        // Add categories first
        foreach ($categories as $category) {
            $hierarchicalForums[] = $category;

            // Then add all forums under this category
            $subForums = Forum::where('parent_id', $category->id)
                ->whereNull('server_id')
                ->orderBy('sort_order')
                ->get();

            foreach ($subForums as $forum) {
                $hierarchicalForums[] = $forum;

                // Add any third-level forums (sub-sub-forums)
                $subSubForums = Forum::where('parent_id', $forum->id)
                    ->whereNull('server_id')
                    ->orderBy('sort_order')
                    ->get();

                foreach ($subSubForums as $subSubForum) {
                    $hierarchicalForums[] = $subSubForum;
                }
            }
        }

        // Get all servers
        $servers = Server::all();

        // For each server, get top level server forums
        $serverForums = [];
        foreach ($servers as $server) {
            $serverForums[$server->id] = $server->forums()
                ->whereNull('parent_id')
                ->orderBy('sort_order')
                ->get();
        }

        return view('admin.forums.create', [
            'parentForums' => $hierarchicalForums,
            'servers' => $servers,
            'serverParentForums' => $serverForums,
        ]);
    }

    public function storeForum(Request $request)
    {
        $forumType = $request->input('forum_type');

        // Set default validation rules for all forum types
        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:100',
            'icon_type' => 'required|in:material,fontawesome',
            'parent_id' => 'nullable|exists:forums,id', // Default is nullable
            'server_id' => 'nullable|exists:servers,id', // Default is nullable
        ];

        // Apply specific rules only for forum types that need them
        if ($forumType === 'forum') {
            $rules['parent_id'] = 'required|exists:forums,id'; // Forums require a parent category
        } elseif ($forumType === 'subforum') {
            $rules['parent_id'] = 'required|exists:forums,id'; // Subforums require a parent forum
        } elseif ($forumType === 'server') {
            $rules['server_id'] = 'required|exists:servers,id'; // Server forums require a server
        }

        $validated = $request->validate($rules);

        // Map form forum_type to database type field
        if ($forumType === 'category') {
            $validated['type'] = Forum::TYPE_CATEGORY;
            // Categories must have no parent and no server
            $validated['parent_id'] = null;
            $validated['server_id'] = null;
        } elseif ($forumType === 'forum') {
            $validated['type'] = Forum::TYPE_FORUM;
            // Regular forums must have a parent (category) but no server
            $validated['server_id'] = null;

            // Check if parent is a category
            if (! empty($validated['parent_id'])) {
                $parent = Forum::find($validated['parent_id']);
                if (! $parent || ! $parent->isCategory()) {
                    return back()->withErrors(['parent_id' => 'Forums must have a category as parent.'])->withInput();
                }
            } else {
                return back()->withErrors(['parent_id' => 'A forum must have a parent category.'])->withInput();
            }
        } elseif ($forumType === 'subforum') {
            $validated['type'] = Forum::TYPE_SUBFORUM;
            // Subforums must have a parent (forum) but no server
            $validated['server_id'] = null;

            // Check if parent is a forum
            if (! empty($validated['parent_id'])) {
                $parent = Forum::find($validated['parent_id']);
                if (! $parent || ! $parent->isForum()) {
                    return back()->withErrors(['parent_id' => 'Subforums must have a forum as parent.'])->withInput();
                }
            } else {
                return back()->withErrors(['parent_id' => 'A subforum must have a parent forum.'])->withInput();
            }
        } elseif ($forumType === 'server') {
            // Server forums are special, they can be any type
            if (empty($validated['server_id'])) {
                return back()->withErrors(['server_id' => 'A server forum must be associated with a server.'])->withInput();
            }

            // Determine type based on parent (if any)
            if (empty($validated['parent_id'])) {
                $validated['type'] = Forum::TYPE_CATEGORY; // Top-level server forum
            } else {
                $parent = Forum::find($validated['parent_id']);
                if ($parent->isCategory()) {
                    $validated['type'] = Forum::TYPE_FORUM; // Mid-level server forum
                } else {
                    $validated['type'] = Forum::TYPE_SUBFORUM; // Lowest-level server forum
                }
            }

            // Validate that if a forum has a parent and server_id, the parent must also belong to the same server
            if (! empty($validated['parent_id'])) {
                $parent = Forum::find($validated['parent_id']);
                if ($parent && $parent->server_id !== $validated['server_id']) {
                    return back()->withErrors(['parent_id' => 'Child server forums must have a parent from the same server.'])->withInput();
                }
            }
        }

        // Set sort_order to the next available in the group
        $maxOrder = Forum::where('parent_id', $validated['parent_id'] ?? null)
            ->where('server_id', $validated['server_id'] ?? null)
            ->max('sort_order') ?? 0;
        $validated['sort_order'] = $maxOrder + 1;

        Forum::create($validated);

        return redirect()->route('admin.forums.index')->with('status', 'Forum created successfully!');
    }

    public function editForum($forumId)
    {
        // Find the forum by ID - disable route model binding to avoid caching issues
        $forum = Forum::findOrFail($forumId);

        // Get all child IDs to prevent circular references
        $childIds = $this->getAllChildIds($forum);
        $childIds[] = $forum->id; // Also exclude self

        // Get categories first (top level)
        $categories = Forum::whereNull('parent_id')
            ->whereNull('server_id')
            ->whereNotIn('id', $childIds)
            ->orderBy('sort_order')
            ->get();

        // Initialize array to hold the hierarchically organized forums
        $hierarchicalForums = [];

        // Add categories first
        foreach ($categories as $category) {
            $hierarchicalForums[] = $category;

            // Then add all forums under this category
            $subForums = Forum::where('parent_id', $category->id)
                ->whereNull('server_id')
                ->whereNotIn('id', $childIds)
                ->orderBy('sort_order')
                ->get();

            foreach ($subForums as $subForum) {
                $hierarchicalForums[] = $subForum;

                // Add any third-level forums (sub-sub-forums)
                $subSubForums = Forum::where('parent_id', $subForum->id)
                    ->whereNull('server_id')
                    ->whereNotIn('id', $childIds)
                    ->orderBy('sort_order')
                    ->get();

                foreach ($subSubForums as $subSubForum) {
                    $hierarchicalForums[] = $subSubForum;
                }
            }
        }

        $servers = Server::all();

        // Get potential server forum parents
        $serverParentForums = [];
        foreach ($servers as $server) {
            $topLevelServerForums = $server->forums()
                ->whereNull('parent_id')
                ->whereNotIn('id', $childIds)
                ->orderBy('sort_order')
                ->get();

            // If this is a server forum, include other top-level forums from the same server
            if ($forum->server_id && $forum->server_id == $server->id) {
                $serverParentForums[$server->id] = $topLevelServerForums;
            }
            // For other servers, include their top-level forums
            else {
                $serverParentForums[$server->id] = $topLevelServerForums;
            }
        }

        $response = response()->view('admin.forums.edit', [
            'forum' => $forum,
            'parentForums' => $hierarchicalForums,
            'servers' => $servers,
            'serverParentForums' => $serverParentForums,
        ]);

        // Add cache-busting headers to prevent browser caching
        $response->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->header('Pragma', 'no-cache');
        $response->header('Expires', '0');

        return $response;
    }

    /**
     * Helper method to get all child IDs recursively (to prevent circular references)
     */
    private function getAllChildIds(Forum $forum, array $ids = [])
    {
        $children = Forum::where('parent_id', $forum->id)->get();

        foreach ($children as $child) {
            $ids[] = $child->id;
            $ids = $this->getAllChildIds($child, $ids);
        }

        return $ids;
    }

    public function updateForum(Request $request, $forum)
    {
        // Find the forum by ID - disable route model binding
        $forum = Forum::findOrFail($forum);
        $forumType = $request->input('forum_type');

        // Set default validation rules for all forum types
        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:100',
            'icon_type' => 'required|in:material,fontawesome',
            'parent_id' => 'nullable|exists:forums,id', // Default is nullable
            'server_id' => 'nullable|exists:servers,id', // Default is nullable
        ];

        // Apply specific rules only for forum types that need them
        if ($forumType === 'forum' || $forumType === 'subforum') {
            $rules['parent_id'] = 'required|exists:forums,id'; // Forums and subforums require a parent
        } elseif ($forumType === 'server') {
            $rules['server_id'] = 'required|exists:servers,id'; // Server forums require a server
        }

        $validated = $request->validate($rules);

        // Set appropriate values based on forum type
        if ($forumType === 'category') {
            // Categories must have no parent and no server
            $validated['parent_id'] = null;
            $validated['server_id'] = null;
            $validated['type'] = Forum::TYPE_CATEGORY;
        } elseif ($forumType === 'forum') {
            // Regular forums must have a parent category but no server
            $validated['server_id'] = null;
            $validated['type'] = Forum::TYPE_FORUM;
            // Make sure parent_id is set (should be caught by validation, but just to be safe)
            if (empty($validated['parent_id'])) {
                return back()->withErrors(['parent_id' => 'A forum must have a parent category.'])->withInput();
            }
        } elseif ($forumType === 'subforum') {
            // Subforums must have a parent forum but no server
            $validated['server_id'] = null;
            $validated['type'] = Forum::TYPE_SUBFORUM;

            // Make sure parent_id is set and parent is a forum (not a category or subforum)
            if (! empty($validated['parent_id'])) {
                $parent = Forum::find($validated['parent_id']);
                if (! $parent || ! $parent->isForum()) {
                    return back()->withErrors(['parent_id' => 'Subforums must have a forum as parent.'])->withInput();
                }
            } else {
                return back()->withErrors(['parent_id' => 'A subforum must have a parent forum.'])->withInput();
            }
        } elseif ($forumType === 'server') {
            // Server forums must have a server, parent is optional
            if (empty($validated['server_id'])) {
                return back()->withErrors(['server_id' => 'A server forum must be associated with a server.'])->withInput();
            }
        }

        // Validate that if a forum has a parent and server_id, the parent must also belong to the same server
        if (! empty($validated['parent_id']) && ! empty($validated['server_id'])) {
            $parent = Forum::find($validated['parent_id']);
            if ($parent && $parent->server_id !== $validated['server_id']) {
                return back()->withErrors(['parent_id' => 'Child server forums must have a parent from the same server.'])->withInput();
            }
        }

        // For server forums with parent, ensure parent is a top-level server forum
        if ($forumType === 'server' && ! empty($validated['parent_id'])) {
            $parent = Forum::find($validated['parent_id']);
            if ($parent && ! is_null($parent->parent_id)) {
                return back()->withErrors(['parent_id' => 'Server forums can only have top-level server forums as parents.']);
            }
        }

        // Prevent circular references
        if (! empty($validated['parent_id']) && $validated['parent_id'] == $forum->id) {
            return back()->withErrors(['parent_id' => 'A forum cannot be its own parent.']);
        }

        // Prevent setting a child as a parent (circular reference)
        if (! empty($validated['parent_id'])) {
            $childIds = $this->getAllChildIds($forum);
            if (in_array($validated['parent_id'], $childIds)) {
                return back()->withErrors(['parent_id' => 'Cannot set a child forum as the parent (creates circular reference).']);
            }
        }

        // If changing from one type to another, handle the change in hierarchy properly
        $currentType = null;
        if ($forum->parent_id === null && $forum->server_id === null) {
            $currentType = 'category';
        } elseif ($forum->server_id !== null) {
            $currentType = 'server';
        } else {
            $currentType = 'forum';
        }

        // If the forum has children and the type is changing, we need to validate this won't break the hierarchy
        if ($currentType !== $forumType && $forum->children()->count() > 0) {
            // If changing from category to forum/server, children might become orphans
            if ($currentType === 'category') {
                // This is a potentially dangerous operation, but we'll allow it
                // The children will maintain their parent_id reference
            }

            // If changing from server forum to category/forum, server-specific children might lose context
            if ($currentType === 'server' && $forum->server_id !== null) {
                $serverChildren = $forum->children()->whereNotNull('server_id')->count();
                if ($serverChildren > 0) {
                    return back()->withErrors([
                        'forum_type' => 'Cannot change from server forum type: this forum has '.$serverChildren.
                                        ' server-specific child forum(s) that would lose their server context.',
                    ]);
                }
            }
        }

        $forum->update($validated);

        return redirect()->route('admin.forums.index')->with('status', 'Forum updated successfully!');
    }

    public function destroyForum($forum)
    {
        $forum = Forum::findOrFail($forum);

        // Check if forum has topics
        if ($forum->topics()->count() > 0) {
            return back()->withErrors(['error' => 'Cannot delete forum with existing topics. Move or delete topics first.']);
        }

        // Check if forum has children
        if ($forum->children()->count() > 0) {
            return back()->withErrors(['error' => 'Cannot delete forum with sub-forums. Delete sub-forums first.']);
        }

        $forum->delete();

        return redirect()->route('admin.forums.index')->with('status', 'Forum deleted successfully!');
    }

    /**
     * Manually sync achievements for all users
     */
    public function syncAchievements()
    {
        try {
            Artisan::call('achievements:sync');
            $output = Artisan::output();

            return response()->json([
                'success' => true,
                'message' => 'Achievements synchronized successfully!',
                'output' => $output,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to sync achievements: '.$e->getMessage(),
            ], 500);
        }
    }

    public function settings()
    {
        $postsRequired = (int) (Setting::where('key', 'membertitle_posts_required')->value('value') ?? 0);
        $bannedWords = (string) (Setting::where('key', 'banned_words')->value('value') ?? '');

        return view('admin.settings', compact('postsRequired', 'bannedWords'));
    }

    public function updateMemberTitleSetting(Request $request)
    {
        $validated = $request->validate([
            'membertitle_posts_required' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
        Setting::updateOrCreate(
            ['key' => 'membertitle_posts_required'],
            ['value' => (string) $validated['membertitle_posts_required']]
        );

        return back()->with('status', 'Member Title setting saved');
    }

    public function updateBannedWords(Request $request)
    {
        $validated = $request->validate([
            'banned_words' => ['nullable', 'string', 'max:5000'],
        ]);
        Setting::updateOrCreate(
            ['key' => 'banned_words'],
            ['value' => (string) ($validated['banned_words'] ?? '')]
        );

        return back()->with('status', 'Language filter updated');
    }
}
