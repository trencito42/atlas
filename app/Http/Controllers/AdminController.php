<?php

namespace App\Http\Controllers;

use App\Models\{User, Server, Topic, Post, Forum};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Artisan, Cache, DB};
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    public function __construct()
    {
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

        $index = $siblings->search(fn($f) => $f->id === $forum->id);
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
        $levelStats = \App\Models\Level::withCount('users')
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
            return response()->json(['error' => 'Failed to clear cache: ' . $e->getMessage()], 500);
        }
    }

    public function runScheduler()
    {
        try {
            Artisan::call('schedule:run');
            $output = Artisan::output();
            
            return response()->json(['message' => 'Scheduler executed successfully!', 'output' => $output]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to run scheduler: ' . $e->getMessage()], 500);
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
            return response()->json(['error' => 'Failed to optimize application: ' . $e->getMessage()], 500);
        }
    }

    public function users(Request $request)
    {
        $query = User::with(['roles', 'level', 'groups']);
        
        // Search functionality
        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('email', 'like', $search);
            });
        }
        
        // Role filter
        if ($request->filled('role')) {
            $role = $request->role;
            $query->whereHas('roles', function($q) use ($role) {
                $q->where('name', $role);
            });
        }
        
        // Email status filter
        if ($request->filled('email_status')) {
            if ($request->email_status === 'verified') {
                $query->whereNotNull('email_verified_at');
            } else if ($request->email_status === 'unverified') {
                $query->whereNull('email_verified_at');
            }
        }
        
        // Ban status filter
        if ($request->filled('ban_status')) {
            if ($request->ban_status === 'banned') {
                $query->whereNotNull('site_banned_at');
            } else if ($request->ban_status === 'active') {
                $query->whereNull('site_banned_at');
            }
        }
        
        // Sorting
        $sortField = $request->filled('sort') ? $request->sort : 'created_at';
        $sortOrder = $request->filled('order') ? $request->order : 'desc';
        
        // Validate sort field for security
        $allowedSortFields = ['name', 'email', 'created_at', 'total_xp', 'last_seen'];
        if (!in_array($sortField, $allowedSortFields)) {
            $sortField = 'created_at';
        }
        
        $query->orderBy($sortField, $sortOrder);
        
        $users = $query->paginate(20)->appends($request->all());
        return view('admin.users.index', compact('users'));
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

    public function pingServer(\App\Models\Server $server)
    {
        $this->middleware(['auth', 'role:Admin']);
        $qm = new \App\Services\ServerQuery\QueryManager();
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
        $categories = Forum::with(['children' => function($q) {
                $q->with(['children' => function($qq) {
                    $qq->orderBy('sort_order');
                }])->orderBy('sort_order');
            }, 'server'])
            ->where(function($query) {
                $query->where('type', Forum::TYPE_CATEGORY)
                      ->orWhere(function($q) {
                          $q->whereNull('parent_id')
                            ->whereNull('server_id');
                      });
            })
            ->withCount('topics')
            ->orderBy('sort_order')
            ->get();

        $allForums = Forum::all(); // For stats calculation
        
        // Get all servers with their forums organized hierarchically
        $servers = Server::with(['forums' => function($q) {
                $q->whereNull('parent_id') // Get only top-level server forums
                  ->with(['children' => function($qq) {
                      $qq->orderBy('sort_order')
                        ->with(['children' => function($qqq) {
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
            'serverParentForums' => $serverForums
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
            if (!empty($validated['parent_id'])) {
                $parent = Forum::find($validated['parent_id']);
                if (!$parent || !$parent->isCategory()) {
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
            if (!empty($validated['parent_id'])) {
                $parent = Forum::find($validated['parent_id']);
                if (!$parent || !$parent->isForum()) {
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
            if (!empty($validated['parent_id'])) {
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
            'serverParentForums' => $serverParentForums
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
            if (!empty($validated['parent_id'])) {
                $parent = Forum::find($validated['parent_id']);
                if (!$parent || !$parent->isForum()) {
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
        if (!empty($validated['parent_id']) && !empty($validated['server_id'])) {
            $parent = Forum::find($validated['parent_id']);
            if ($parent && $parent->server_id !== $validated['server_id']) {
                return back()->withErrors(['parent_id' => 'Child server forums must have a parent from the same server.'])->withInput();
            }
        }
        
        // For server forums with parent, ensure parent is a top-level server forum
        if ($forumType === 'server' && !empty($validated['parent_id'])) {
            $parent = Forum::find($validated['parent_id']);
            if ($parent && !is_null($parent->parent_id)) {
                return back()->withErrors(['parent_id' => 'Server forums can only have top-level server forums as parents.']);
            }
        }

        // Prevent circular references
        if (!empty($validated['parent_id']) && $validated['parent_id'] == $forum->id) {
            return back()->withErrors(['parent_id' => 'A forum cannot be its own parent.']);
        }
        
        // Prevent setting a child as a parent (circular reference)
        if (!empty($validated['parent_id'])) {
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
                        'forum_type' => 'Cannot change from server forum type: this forum has ' . $serverChildren . 
                                        ' server-specific child forum(s) that would lose their server context.'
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
    
    // User Management Methods
    public function assignRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|string|in:Admin,Moderator,Member'
        ]);
        
        // Prevent self-demotion for safety
        if ($user->id === auth()->id() && $validated['role'] !== 'Admin') {
            $errorMessage = 'You cannot remove your own admin privileges.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 400);
            }
            return back()->with('error', $errorMessage);
        }
        
        // Check if user already has this role
        if (!$user->hasRole($validated['role'])) {
            $user->assignRole($validated['role']);
            $successMessage = "Role '{$validated['role']}' assigned to {$user->name} successfully!";
        } else {
            $successMessage = "{$user->name} already has the '{$validated['role']}' role.";
        }

        // Sync primary group to match highest priority role
        $map = ['Admin' => 'Administrator', 'Moderator' => 'Moderator', 'Member' => 'Member'];
        $user->refresh(); // Refresh to get updated roles
        $allRoles = $user->getRoleNames();
        
        // Find the highest priority role and set corresponding group
        $roleHierarchy = ['Admin', 'Moderator', 'Member'];
        $highestRole = null;
        
        foreach ($roleHierarchy as $role) {
            if ($allRoles->contains($role)) {
                $highestRole = $role;
                break;
            }
        }
        
        if ($highestRole && isset($map[$highestRole])) {
            $group = \App\Models\Group::where('name', $map[$highestRole])->first();
            if ($group) {
                // Sync to only the group that matches the highest role
                $user->groups()->sync([$group->id]);
            }
        }
        // Flush Spatie permission cache to update gates/@role
        try { app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions(); } catch (\Throwable $e) {}

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => $successMessage]);
        }
        return back()->with('success', $successMessage);
    }
    
    public function removeRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|string|in:Admin,Moderator,Member'
        ]);
        
        // Prevent self-demotion for safety
        if ($user->id === auth()->id() && $validated['role'] === 'Admin') {
            $errorMessage = 'You cannot remove your own admin privileges.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMessage], 400);
            }
            return back()->with('error', $errorMessage);
        }
        
        // Check if user has this role before removing
        if ($user->hasRole($validated['role'])) {
            $user->removeRole($validated['role']);
            $successMessage = "Role '{$validated['role']}' removed from {$user->name} successfully!";
        } else {
            $successMessage = "{$user->name} doesn't have the '{$validated['role']}' role.";
        }

        // Sync primary group to match highest remaining role
        $map = ['Admin' => 'Administrator', 'Moderator' => 'Moderator', 'Member' => 'Member'];
        $user->refresh(); // Refresh to get updated roles
        $remainingRoles = $user->getRoleNames();
        
        if ($remainingRoles->isNotEmpty()) {
            // Find the highest priority role and set corresponding group
            $roleHierarchy = ['Admin', 'Moderator', 'Member'];
            $highestRole = null;
            
            foreach ($roleHierarchy as $role) {
                if ($remainingRoles->contains($role)) {
                    $highestRole = $role;
                    break;
                }
            }
            
            if ($highestRole && isset($map[$highestRole])) {
                $group = \App\Models\Group::where('name', $map[$highestRole])->first();
                if ($group) {
                    // Sync to only the group that matches the highest remaining role
                    $user->groups()->sync([$group->id]);
                }
            }
        } else {
            // No roles remaining, set to default Member group
            $group = \App\Models\Group::where('name', 'Member')->first();
            if ($group) {
                $user->groups()->sync([$group->id]);
                // Also assign Member role as default
                $user->assignRole('Member');
            }
        }
        
        // Flush Spatie permission cache to update gates/@role
        try { app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions(); } catch (\Throwable $e) {}

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => $successMessage]);
        }
        return back()->with('success', $successMessage);
    }
    
    public function destroyUser(User $user)
    {
        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        
        // Prevent deletion of other admins unless current user is super admin
        if ($user->hasRole('Admin') && !auth()->user()->hasRole('SuperAdmin')) {
            return back()->with('error', 'You cannot delete another admin account.');
        }
        
        $userName = $user->name;
        $user->delete();
        
        return back()->with('success', "User '{$userName}' has been deleted successfully.");
    }
    
    public function toggleUserStatus(User $user)
    {
        // This can be used for future user suspension features
            return back()->with('info', 'User status toggle functionality will be available in a future update.');
    }

    public function banUser(Request $request, User $user)
    {
        $this->middleware(['auth','role:Admin']);
        $data = $request->validate([
            'reason' => 'nullable|string|max:255',
            'until' => 'nullable|date',
        ]);
        $user->site_banned_at = now();
        $user->site_banned_until = $data['until'] ?? null;
        $user->site_ban_reason = $data['reason'] ?? null;
        $user->site_banned_by = auth()->id();
        $user->save();

        // Optionally assign to "Banned" group if it exists
        try {
            $group = \App\Models\Group::where('name', 'Banned')->first();
            if ($group && !$user->groups()->where('group_id', $group->id)->exists()) {
                $user->groups()->attach($group->id);
            }
        } catch (\Throwable $e) { /* ignore group assignment errors */ }

        return back()->with('success', "{$user->name} has been banned.");
    }

    public function unbanUser(Request $request, User $user)
    {
        $this->middleware(['auth','role:Admin']);
        $user->site_banned_at = null;
        $user->site_banned_until = null;
        $user->site_ban_reason = null;
        $user->site_banned_by = null;
        
        // Remove from "Banned" group if it exists
        try {
            $bannedGroup = \App\Models\Group::where('name', 'Banned')->first();
            if ($bannedGroup) {
                $user->groups()->detach($bannedGroup->id);
            }
        } catch (\Throwable $e) { /* ignore group removal errors */ }
        $user->save();

        // Optionally remove from "Banned" group
        try {
            $group = \App\Models\Group::where('name', 'Banned')->first();
            if ($group) {
                $user->groups()->detach($group->id);
            }
        } catch (\Throwable $e) { /* ignore */ }

        return back()->with('success', "{$user->name} has been unbanned.");
    }

    /**
     * Search users for admin operations
     */
    public function searchUsers(Request $request)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        
        $users = User::where('name', 'LIKE', "%{$query}%")
                    ->orWhere('email', 'LIKE', "%{$query}%")
                    ->limit(10)
                    ->get(['id', 'name', 'email', 'avatar']);
        
        return response()->json($users);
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
                'output' => $output
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to sync achievements: ' . $e->getMessage()
            ], 500);
        }
    }

    public function settings()
    {
        $postsRequired = (int) (\App\Models\Setting::where('key','membertitle_posts_required')->value('value') ?? 0);
        $bannedWords = (string) (\App\Models\Setting::where('key','banned_words')->value('value') ?? '');
        return view('admin.settings', compact('postsRequired','bannedWords'));
    }

    public function toggleRole(User $user)
    {
        try {
            if ($user->hasRole('Admin')) {
                $user->removeRole('Admin');
            } else {
                $user->assignRole('Admin');
            }
            
            return response()->json(['success' => true, 'message' => 'Role updated successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to update role'], 500);
        }
    }

    public function toggleVerification(User $user)
    {
        try {
            if ($user->email_verified_at) {
                $user->email_verified_at = null;
            } else {
                $user->email_verified_at = now();
            }
            $user->save();

            return response()->json(['success' => true, 'message' => 'Verification status updated']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to update verification'], 500);
        }
    }

    public function updateMemberTitle(Request $request, User $user)
    {
        $data = $request->validate([
            'member_title' => ['nullable','string','max:50'],
        ]);
        $user->member_title = $data['member_title'] ?? null;
        $user->save();
        return response()->json(['success' => true]);
    }

    public function updateUserPermissions(Request $request, User $user)
    {
        $data = $request->validate([
            'permissions' => ['nullable','array'],
            'permissions.*' => ['string','max:100'],
        ]);
        $perms = array_values(array_unique(array_filter($data['permissions'] ?? [], fn($p)=> is_string($p) && $p !== '')));
        $user->user_permissions = $perms;
        $user->save();
        try { app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions(); } catch (\Throwable $e) {}
        return response()->json(['success' => true]);
    }

    public function editUser(User $user)
    {
        $postsRequired = (int) (\App\Models\Setting::where('key','membertitle_posts_required')->value('value') ?? 0);
        $postsCount = $user->posts()->count();
        return view('admin.users.edit', compact('user','postsRequired','postsCount'));
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:32',
                'min:3',
                'unique:users,name,' . $user->id,
                'regex:/^[A-Za-z0-9_\-\. ]+$/',
                'not_regex:#(http|www|\\.com|\\.net|\\.ru|\\.xyz|\\.info|@|\\*|gift|grab|free|promo|motorola|promocion|index\\.php|/|\\\\)#i',
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
            'password' => ['nullable', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
            'member_title' => ['nullable','string','max:50'],
            'total_xp' => ['nullable','integer','min:0'],
            'user_permissions' => ['nullable','array'],
            'user_permissions.*' => ['string','max:100'],
            'roles' => ['nullable','array'],
            'roles.*' => ['string','in:Admin,Moderator,Member'],
        ], [
            'name.regex' => 'Usernames may only contain letters, numbers, spaces, dashes, underscores, and periods.',
            'name.not_regex' => 'This username is not allowed.',
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (!empty($data['password'])) {
            $user->password = \Illuminate\Support\Facades\Hash::make($data['password']);
        }
        $user->member_title = $data['member_title'] ?? null;
        $user->total_xp = $data['total_xp'] ?? 0;
        $perms = array_values(array_unique(array_filter($data['user_permissions'] ?? [], fn($p)=> is_string($p) && $p !== '')));
        $user->user_permissions = $perms;
        $user->save();

        // Handle role assignments
        $requestedRoles = $data['roles'] ?? [];
        $currentRoles = $user->getRoleNames()->toArray();
        
        // Prevent self-demotion for safety
        if ($user->id === auth()->id() && !in_array('Admin', $requestedRoles)) {
            return redirect()->route('admin.users.edit', $user)->with('error', 'You cannot remove your own admin privileges.');
        }
        
        // Sync roles
        $user->syncRoles($requestedRoles);
        
        // Sync primary group to match highest priority role
        $map = ['Admin' => 'Administrator', 'Moderator' => 'Moderator', 'Member' => 'Member'];
        $allRoles = collect($requestedRoles);
        
        // Find the highest priority role and set corresponding group
        $roleHierarchy = ['Admin', 'Moderator', 'Member'];
        $highestRole = null;
        
        foreach ($roleHierarchy as $role) {
            if ($allRoles->contains($role)) {
                $highestRole = $role;
                break;
            }
        }
        
        if ($highestRole && isset($map[$highestRole])) {
            $group = \App\Models\Group::where('name', $map[$highestRole])->first();
            if ($group) {
                // Sync to only the group that matches the highest role
                $user->groups()->sync([$group->id]);
            }
        }

        // Update user level based on new XP (manual assignment)
        $user->assignLevelFromManualXp();
        
        // Flush Spatie permission cache to update gates/@role
        try { app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions(); } catch (\Throwable $e) {}
        return redirect()->route('admin.users.edit', $user)->with('status', 'User updated');
    }

    public function updateMemberTitleSetting(Request $request)
    {
        $validated = $request->validate([
            'membertitle_posts_required' => ['required','integer','min:0','max:100000'],
        ]);
        \App\Models\Setting::updateOrCreate(
            ['key' => 'membertitle_posts_required'],
            ['value' => (string)$validated['membertitle_posts_required']]
        );
        return back()->with('status', 'Member Title setting saved');
    }

    public function updateBannedWords(Request $request)
    {
        $validated = $request->validate([
            'banned_words' => ['nullable','string','max:5000'],
        ]);
        \App\Models\Setting::updateOrCreate(
            ['key' => 'banned_words'],
            ['value' => (string)($validated['banned_words'] ?? '')]
        );
        return back()->with('status', 'Language filter updated');
    }

    /**
     * Set individual XP multiplier for a user
     */
    public function setUserXpMultiplier(Request $request, User $user)
    {
        $validated = $request->validate([
            'multiplier' => ['required', 'numeric', 'min:0', 'max:10'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'reason' => ['nullable', 'string', 'max:255']
        ]);

        $user->individual_xp_multiplier = $validated['multiplier'];
        $user->individual_xp_multiplier_expires_at = $validated['expires_at'] ?? null;
        $user->individual_xp_multiplier_reason = $validated['reason'] ?? null;
        $user->save();

        return back()->with('success', "XP multiplier set to {$validated['multiplier']}x for {$user->name}");
    }

    /**
     * Remove individual XP multiplier from a user
     */
    public function removeUserXpMultiplier(User $user)
    {
        $user->individual_xp_multiplier = null;
        $user->individual_xp_multiplier_expires_at = null;
        $user->individual_xp_multiplier_reason = null;
        $user->save();

        return back()->with('success', "Individual XP multiplier removed for {$user->name}");
    }
}
