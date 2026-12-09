<?php

namespace App\Http\Controllers;

use App\Models\Server;
use App\Models\ServerStat;
use App\Services\ServerQuery\QueryManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ServerController extends Controller
{
    public function index()
    {
        // Cache the entire servers page data for 5 minutes for dramatic performance improvement
        $cacheKey = 'servers_index_page_' . request('page', 1);
        
        $pageData = Cache::remember($cacheKey, 300, function() {
            // Optimize servers query - only load what's needed for display
            $servers = Server::with(['latestStat'])
                ->select('id', 'name', 'ip', 'port', 'game_type', 'created_at')
                ->orderBy('name')
                ->paginate(12);

            // Cache heavy calculations for longer periods
            $totalServers = Cache::remember('servers_total_count', 600, function() {
                return Server::count();
            });
            
            $gameTypes = Cache::remember('server_game_types', 1800, function() {
                return Server::select('game_type')->distinct()->pluck('game_type');
            });
            
            // Simplified stats calculation using direct queries
            $serverStats = Cache::remember('server_overview_stats', 300, function() {
                $latestStats = DB::table('server_stats as ss1')
                    ->select('server_id', 'players', 'max_players', 'is_online')
                    ->whereRaw('ss1.queried_at = (SELECT MAX(queried_at) FROM server_stats ss2 WHERE ss2.server_id = ss1.server_id)')
                    ->get();
                    
                return [
                    'onlineServers' => $latestStats->where('is_online', 1)->count(),
                    'totalPlayers' => $latestStats->sum('players'),
                    'maxCapacity' => $latestStats->sum('max_players')
                ];
            });
            
            // Simplified activity data - use fewer data points for better performance
            $activityData = Cache::remember('server_activity_12h', 600, function() {
                // Use 2-hour intervals instead of hourly for better performance
                $stats = ServerStat::selectRaw('
                        FLOOR(HOUR(queried_at)/2)*2 as hour_group,
                        AVG(players) as avg_players,
                        COUNT(CASE WHEN is_online = 1 THEN 1 END) as online_servers
                    ')
                    ->where('queried_at', '>=', now()->subHours(12))
                    ->groupBy(DB::raw('FLOOR(HOUR(queried_at)/2)*2'))
                    ->orderBy(DB::raw('FLOOR(HOUR(queried_at)/2)*2'))
                    ->get();

                $activityData = [];
                for ($i = 10; $i >= 0; $i -= 2) {
                    $hourGroup = now()->subHours($i)->format('H');
                    $hourGroup = floor($hourGroup / 2) * 2;
                    $hourData = $stats->firstWhere('hour_group', $hourGroup);
                    
                    $activityData[] = [
                        'hour' => $hourGroup,
                        'players' => $hourData ? round($hourData->avg_players) : 0,
                        'servers' => $hourData ? $hourData->online_servers : 0
                    ];
                }
                return $activityData;
            });
            
            return compact('servers', 'totalServers', 'gameTypes', 'activityData') + $serverStats;
        });
        
        // Extract data from cache
        $servers = $pageData['servers'];
        $totalServers = $pageData['totalServers'];
        $gameTypes = $pageData['gameTypes'];
        $activityData = $pageData['activityData'];
        $onlineServers = $pageData['onlineServers'];
        $totalPlayers = $pageData['totalPlayers'];
        $maxCapacity = $pageData['maxCapacity'];

        return view('servers.index', compact(
            'servers', 
            'totalServers', 
            'onlineServers', 
            'totalPlayers', 
            'maxCapacity',
            'gameTypes',
            'activityData'
        ));
    }

    public function create()
    {
        $this->authorize('create', Server::class);
        return view('servers.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Server::class);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'ip' => 'required|ip',
            'port' => 'required|integer|min:1|max:65535',
            'game_type' => 'required|in:minecraft,cs2,cs16,samp,ragemp,fivem',
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            // Optional per-server SourceBans++ DB
            'sb_db_host' => 'nullable|string|max:255',
            'sb_db_port' => 'nullable|integer|min:1|max:65535',
            'sb_db_database' => 'nullable|string|max:255',
            'sb_db_username' => 'nullable|string|max:255',
            'sb_db_password' => 'nullable|string|max:1024',
            'sb_db_prefix' => 'nullable|string|max:64',
            'sb_sid' => 'nullable|integer',
            // Optional per-server CS 1.6 UltimateStats DB
            'cs16_db_host' => 'nullable|string|max:255',
            'cs16_db_port' => 'nullable|integer|min:1|max:65535',
            'cs16_db_database' => 'nullable|string|max:255',
            'cs16_db_username' => 'nullable|string|max:255',
            'cs16_db_password' => 'nullable|string|max:1024',
            'cs16_tbl_stats' => 'nullable|string|max:64',
            'cs16_tbl_weapons' => 'nullable|string|max:64',
            'cs16_tbl_maps' => 'nullable|string|max:64',
            'important_topics' => 'nullable|string|max:1000',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('servers', 'public');
        }
        $server = Server::create($data);

        // Save important topics setting if provided
        if (!empty($request->input('important_topics'))) {
            \App\Models\Setting::updateOrCreate(
                ['key' => 'server_' . $server->id . '_important_topics'],
                ['value' => trim($request->input('important_topics'))]
            );
        }

        // Auto-create server forums
        $forumCategories = [
            'Admin Requests',
            'Unban Appeals', 
            'General Discussion'
        ];
        
        foreach ($forumCategories as $category) {
            \App\Models\Forum::create([
                'name' => $category,
                'description' => $category . ' forum for ' . $server->name,
                'server_id' => $server->id
            ]);
        }
        
        return redirect()->route('servers.index')->with('status', 'Server created successfully!');
    }

    public function show(Server $server)
    {
        $server->load(['stats' => function($query) {
            $query->orderByDesc('queried_at')->take(24);
        }]);

        // Live query for current status/players (fresh)
        $live = (new \App\Services\ServerQuery\QueryManager())->query($server);
        
        // Get top players from CS 1.6 stats if available
        $cs16TopPlayers = [];
        $cs16TopWeapons = [];
        $cs16TopMaps = [];
        if ($server->game_type === 'cs16') {
            try {
                $cs16repo = new \App\Services\Cs16Plugin\Cs16PluginRepository();
                if ($cs16repo->isConfigured($server)) {
                    $cs16TopPlayers = $cs16repo->getTopPlayers($server, 10);
                    $cs16ServerStats = $cs16repo->getServerStats($server);
                    $cs16TopWeapons = $cs16repo->getTopWeapons($server, 5);
                    // Use server ping history for map stats instead of plugin database
                    $cs16TopMaps = $server->getMostPlayedMaps(4);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed to fetch CS16 stats', ['error' => $e->getMessage()]);
            }
        }

        // Build detailed players list enriched with forum users when names match
        $playersDetailed = [];
        try {
            $raw = $live['players_list'] ?? [];
            $items = [];
            foreach ((array)$raw as $p) {
                if (is_array($p)) {
                    $name = (string)($p['name'] ?? $p['Name'] ?? $p['player'] ?? '');
                    if ($name === '') continue;
                    
                    // Store both original name (for user matching) and display name
                    $originalName = $name;
                    
                    // Check if name was modified by team prefix removal
                    if (isset($p['original_name'])) {
                        $originalName = $p['original_name'];
                    }
                    
                    $items[] = [ 
                        'name' => $name, 
                        'original_name' => $originalName,
                        'score' => $p['score'] ?? null, 
                        'time' => $p['time'] ?? null,
                        'team' => $p['team'] ?? null,
                        'ping' => $p['ping'] ?? null
                    ];
                } else {
                    $name = trim((string)$p);
                    if ($name === '') continue;
                    $items[] = [ 
                        'name' => $name, 
                        'original_name' => $name,
                        'score' => null, 
                        'time' => null,
                        'team' => null,
                        'ping' => null
                    ];
                }
            }
            // Get both display names and original names for user matching
            $displayNames = array_values(array_unique(array_map(fn($i)=>$i['name'], $items)));
            $originalNames = array_values(array_unique(array_map(fn($i)=>$i['original_name'], $items)));
            $allNames = array_values(array_unique(array_merge($displayNames, $originalNames)));
            
            if (!empty($allNames)) {
                $users = \App\Models\User::query()
                    ->whereIn('steam_username', $allNames)
                    ->orWhereIn('minecraft_username', $allNames)
                    ->orWhereIn('name', $allNames)
                    ->get(['id','name','steam_username','steam_id','steam_avatar','minecraft_username','minecraft_uuid','avatar','email'])
                    ->all();
                $bySteam = [];
                $byMinecraft = [];
                $byName = [];
                foreach ($users as $u) { 
                    if ($u->steam_username) $bySteam[$u->steam_username] = $u;
                    if ($u->minecraft_username) $byMinecraft[$u->minecraft_username] = $u;
                    $byName[$u->name] = $u; 
                }
                $playerIndex = 0;
                foreach ($items as $it) {
                    // Try to match user by both display name and original name
                    // For Minecraft servers, prioritize minecraft_username matching
                    if ($server->game_type === 'minecraft') {
                        $user = $byMinecraft[$it['name']] ?? ($byName[$it['name']] ?? ($bySteam[$it['name']] ?? null));
                        if (!$user && $it['original_name'] !== $it['name']) {
                            $user = $byMinecraft[$it['original_name']] ?? ($byName[$it['original_name']] ?? ($bySteam[$it['original_name']] ?? null));
                        }
                    } else {
                        // For other servers (CS, etc.), prioritize steam_username matching
                        $user = $bySteam[$it['name']] ?? ($byName[$it['name']] ?? ($byMinecraft[$it['name']] ?? null));
                        if (!$user && $it['original_name'] !== $it['name']) {
                            $user = $bySteam[$it['original_name']] ?? ($byName[$it['original_name']] ?? ($byMinecraft[$it['original_name']] ?? null));
                        }
                    }
                    
                    // For CS2 servers, if no team is assigned, distribute players between teams
                    $team = $it['team'];
                    if ($team === null && in_array($server->game_type, ['cs2', 'cs16'])) {
                        // If player has no score or negative score, they might be spectating
                        if ($it['score'] === null || $it['score'] < 0) {
                            $team = 'SPEC';
                        } else {
                            $team = ($playerIndex % 2 === 0) ? 'CT' : 'T';
                        }
                    }
                    
                    $playersDetailed[] = [
                        'name' => $it['name'],
                        'original_name' => $it['original_name'],
                        'score' => $it['score'],
                        'time' => $it['time'],
                        'team' => $team,
                        'ping' => $it['ping'],
                        'user' => $user,
                    ];
                    $playerIndex++;
                }
            } else {
                $playersDetailed = $items;
            }
        } catch (\Throwable $e) {
            $playersDetailed = [];
        }

        // Update ephemeral caches for quick cross-site indicators
        try {
            $ids = [];
            foreach ($playersDetailed as $pd) {
                if (!empty($pd['user'])) {
                    $uid = $pd['user']->id;
                    // Short TTL so presence clears quickly when user leaves (2 minutes)
                    \Illuminate\Support\Facades\Cache::put('user:' . $uid . ':playing_on_server', $server->id, 120);
                    $ids[] = $uid;
                }
            }
            // Clear users previously marked on this server but no longer present now
            $prev = \Illuminate\Support\Facades\Cache::get('server:' . $server->id . ':playing_user_ids', []);
            $current = array_values(array_unique($ids));
            $toClear = array_diff($prev, $current);
            foreach ($toClear as $uid) {
                if (\Illuminate\Support\Facades\Cache::get('user:' . $uid . ':playing_on_server') === $server->id) {
                    \Illuminate\Support\Facades\Cache::forget('user:' . $uid . ':playing_on_server');
                }
            }
            \Illuminate\Support\Facades\Cache::put('server:' . $server->id . ':playing_user_ids', $current, 120);
        } catch (\Throwable $e) {
            // ignore cache failures
        }

        // Record a stat sample as a fallback when scheduler isn't running or last stat is stale (>2 minutes)
        try {
            $latest = $server->latestStat; // relationship method available; may be null if none
            $stale = true;
            if ($latest && isset($latest->queried_at)) {
                try { $stale = $latest->queried_at->lt(now()->subMinutes(2)); } catch (\Throwable $e) { $stale = true; }
            }
            if (!$latest || $stale) {
                \App\Models\ServerStat::create([
                    'server_id'   => $server->id,
                    'players'     => $live['players'] ?? 0,
                    'max_players' => $live['max_players'] ?? 0,
                    'map'         => $live['map'] ?? null,
                    'is_online'   => $live['is_online'] ?? false,
                    'queried_at'  => now(),
                ]);
                // Reload the short history after insert
                $server->unsetRelation('stats');
                $server->load(['stats' => function($query) { $query->orderByDesc('queried_at')->take(24); }]);
            }
        } catch (\Throwable $e) {
            // silently ignore
        }

        // Important topics defined by admins for this server
        $importantTopics = [];
        try {
            $raw = (string) (\App\Models\Setting::where('key', 'server_' . $server->id . '_important_topics')->value('value') ?? '');
            $ids = array_values(array_filter(array_map('intval', array_filter(array_map('trim', explode(',', $raw))))));
            if (!empty($ids)) {
                $importantTopics = \App\Models\Topic::whereIn('id', $ids)->latest('updated_at')->limit(8)->get();
            }
        } catch (\Throwable $e) {
            $importantTopics = [];
        }

        // Server-specific forums for this server page
        $forums = \App\Models\Forum::where('server_id', $server->id)
            ->withCount(['topics'])
            ->orderBy('name')
            ->get();

        // Recent activity: latest topics/posts related to this server's forums
        $forumIds = $forums->pluck('id');
        $recentTopics = \App\Models\Topic::whereIn('forum_id', $forumIds)
            ->latest('updated_at')->take(5)->get(['id','title','updated_at']);
        $recentPosts = \App\Models\Post::whereHas('topic', fn($q)=>$q->whereIn('forum_id',$forumIds))
            ->latest('created_at')->take(5)->get(['id','created_at']);
        $recentActivity = [];
        foreach ($recentTopics as $t) {
            $recentActivity[] = ['type'=>'topic','message' => 'Topic: '.$t->title, 'time' => $t->updated_at->diffForHumans(), 'id' => $t->id];
        }
        foreach ($recentPosts as $p) {
            $recentActivity[] = ['type'=>'post','message' => 'New post', 'time' => $p->created_at->diffForHumans(), 'id' => $p->id];
        }
        // Sort by time (approximate order by combining)
        usort($recentActivity, function($a,$b){ return strcmp($b['time'], $a['time']); });
        $recentActivity = array_slice($recentActivity, 0, 8);

        // Uptime and peak players from recent stats
        $stats = $server->stats;
        $totalSamples = max($stats->count(), 1);
        $onlineSamples = $stats->where('is_online', true)->count();
        $uptime = round(($onlineSamples / $totalSamples) * 100, 1);
        $peakPlayers = $stats->max('players') ?? 0;

        // SourceBans++ integration (per-server)
        $cs2TopPlayers = $cs2Bans = $cs2Staff = [];
        $sbRepo = new \App\Services\Sourcebans\SourcebansRepository();
        if ($sbRepo->isConfiguredForServer($server) && $server->sb_sid) {
            $sbBans = $sbRepo->bansForServerSidOnServer($server, (int)$server->sb_sid, 50);
            if (!empty($sbBans)) {
                $cs2Bans = array_map(function($b){
                    return [
                        'steam_id' => $b['authid'] ?? null,
                        'reason' => $b['reason'] ?? null,
                        'created_at' => isset($b['created']) ? date('c', (int)$b['created']) : null,
                        'expires_at' => (isset($b['ends']) && (int)$b['ends']>0) ? date('c', (int)$b['ends']) : null,
                        'admin_name' => $b['admin_name'] ?? ($b['adminIp'] ?? null),
                        'user' => null,
                    ];
                }, $sbBans);
            }
            $admins = $sbRepo->adminsOnServer($server);
            if (!empty($admins)) {
                $usersBySteam = \App\Models\User::whereIn('steam_id', array_values(array_filter(array_map(function($a){
                    return \App\Support\SteamIdConverter::toSteam64($a['authid'] ?? '');
                }, $admins))))->get()->keyBy('steam_id');

                foreach ($admins as $a) {
                    $s64 = \App\Support\SteamIdConverter::toSteam64($a['authid'] ?? '');
                    $cs2Staff[] = [
                        'steam_id' => $a['authid'] ?? null,
                        'steam_id64' => $s64,
                        'name' => $a['user'] ?? 'Admin',
                        'role' => $a['srv_group'] ?? ($a['srv_flags'] ?? 'Admin'),
                        'user' => $s64 ? ($usersBySteam[$s64] ?? null) : null,
                    ];
                }
            }
        }

        // Get most played maps for all server types using ping history
        $topMaps = $server->getMostPlayedMaps(4);

        // Plan Analytics for Minecraft servers
        $planData = [];
        $planCards = [];
        $planStats = [];
        if ($server->game_type === 'minecraft') {
            try {
                $planService = new \App\Services\Plan\MinecraftPlanService($server);
                $planData = $planService->getServerAnalytics();
                $planCards = $planService->getDashboardCards();
                $planStats = $planService->getPlayerStats();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed to fetch Plan analytics', ['error' => $e->getMessage()]);
            }
        }

        return view('servers.show', [
            'server' => $server,
            'recentActivity' => $recentActivity,
            'forums' => $forums,
            'live' => $live,
            'uptime' => $uptime,
            'peakPlayers' => $peakPlayers,
            'cs2TopPlayers' => $cs2TopPlayers,
            'cs2Bans' => $cs2Bans,
            'cs2Staff' => $cs2Staff,
            'cs16TopPlayers' => $cs16TopPlayers ?? [],
            'cs16ServerStats' => $cs16ServerStats ?? [],
            'cs16TopWeapons' => $cs16TopWeapons ?? [],
            'cs16TopMaps' => $topMaps, // Use ping history for map stats
            'importantTopics' => $importantTopics,
            'playersDetailed' => $playersDetailed,
            'topMaps' => $topMaps, // Make the maps available for all server types
            'planData' => $planData,
            'planCards' => $planCards,
            'planStats' => $planStats,
        ]);
    }

    public function edit(Server $server)
    {
        $this->authorize('update', $server);
        return view('servers.edit', compact('server'));
    }

    public function update(Request $request, Server $server)
    {
        $this->authorize('update', $server);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'ip' => 'required|ip',
            'port' => 'required|integer|min:1|max:65535',
            'game_type' => 'required|in:minecraft,cs2,cs16,samp,ragemp,fivem',
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            // Optional per-server SourceBans++ DB
            'sb_db_host' => 'nullable|string|max:255',
            'sb_db_port' => 'nullable|integer|min:1|max:65535',
            'sb_db_database' => 'nullable|string|max:255',
            'sb_db_username' => 'nullable|string|max:255',
            'sb_db_password' => 'nullable|string|max:1024',
            'sb_db_prefix' => 'nullable|string|max:64',
            'sb_sid' => 'nullable|integer',
            // Optional per-server CS 1.6 UltimateStats DB
            'cs16_db_host' => 'nullable|string|max:255',
            'cs16_db_port' => 'nullable|integer|min:1|max:65535',
            'cs16_db_database' => 'nullable|string|max:255',
            'cs16_db_username' => 'nullable|string|max:255',
            'cs16_db_password' => 'nullable|string|max:1024',
            'cs16_tbl_stats' => 'nullable|string|max:64',
            'cs16_tbl_weapons' => 'nullable|string|max:64',
            'cs16_tbl_maps' => 'nullable|string|max:64',
            // RCON fields
            'rcon_password' => 'nullable|string|max:255',
            'rcon_port' => 'nullable|integer|min:1|max:65535',
            'rcon_enabled' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            // Delete old image
            if ($server->image) {
                \Storage::disk('public')->delete($server->image);
            }
            $data['image'] = $request->file('image')->store('servers', 'public');
        }

        // Preserve existing passwords if left blank
        if (array_key_exists('sb_db_password', $data) && ($data['sb_db_password'] === null || $data['sb_db_password'] === '')) {
            unset($data['sb_db_password']);
        }
        if (array_key_exists('cs16_db_password', $data) && ($data['cs16_db_password'] === null || $data['cs16_db_password'] === '')) {
            unset($data['cs16_db_password']);
        }
        if (array_key_exists('rcon_password', $data) && ($data['rcon_password'] === null || $data['rcon_password'] === '')) {
            unset($data['rcon_password']);
        }

        $server->update($data);
        // Save important topics setting if provided (can also be empty to clear)
        if ($request->has('important_topics')) {
            \App\Models\Setting::updateOrCreate(
                ['key' => 'server_' . $server->id . '_important_topics'],
                ['value' => trim((string)$request->input('important_topics'))]
            );
        }
        return redirect()->route('servers.index')->with('status', 'Server updated successfully!');
    }

    public function destroy(Server $server)
    {
        $this->authorize('delete', $server);
        
        // Delete associated image
        if ($server->image) {
            \Storage::disk('public')->delete($server->image);
        }

        // Forums will be deleted automatically via cascade foreign key
        $server->delete();
        return redirect()->route('servers.index')->with('status', 'Server deleted successfully!');
    }
}
