@php
    use App\Models\Server;
    use App\Services\ServerQuery\QueryManager;
    use Illuminate\Support\Facades\Cache;
    
    // Get the widget settings (from SidebarWidget model if present)
    $settings = isset($w) && is_object($w) ? ($w->settings ?? []) : [];
    
    // Get the max number of players to show per server (default: 6)
    $maxPlayersPerServer = $settings['max_players'] ?? 6;
    
    // Get the max number of servers to show (default: 0 which means all)
    $maxServers = $settings['max_servers'] ?? 0;
    
    // Cache the expensive server queries for 5 minutes to dramatically improve performance
    $cacheKey = 'forums_server_players_' . md5(serialize([$maxPlayersPerServer, $maxServers]));
    $serverData = Cache::remember($cacheKey, 300, function() use ($maxPlayersPerServer, $maxServers) {
        // Get all servers
        $serversQuery = Server::query();
        
        // If maxServers is set, limit the number of servers
        $servers = $maxServers > 0 
            ? $serversQuery->take($maxServers)->get(['id', 'name', 'game_type', 'ip', 'port'])
            : $serversQuery->get(['id', 'name', 'game_type', 'ip', 'port']);
        
        // Create a QueryManager instance
        $queryManager = new QueryManager();
        
        // Query each server directly and build a map of players
        $serverPlayersMap = collect();
        $totalPlayers = 0;
        
        foreach ($servers as $server) {
            try {
                $serverQueryData = $queryManager->query($server);
                
                if ($serverQueryData['is_online'] && !empty($serverQueryData['players_list'])) {
                    $playersList = collect();
                    
                    foreach ((array)$serverQueryData['players_list'] as $player) {
                        $playerName = is_array($player) ? ($player['name'] ?? '') : trim((string)$player);
                        if (empty($playerName)) continue;
                        
                        try {
                            // Try to find user with matching name
                            // For Minecraft servers, prioritize minecraft_username matching
                            if ($server->game_type === 'minecraft') {
                                $user = \App\Models\User::where('minecraft_username', $playerName)
                                    ->orWhere('name', $playerName)
                                    ->orWhere('steam_username', $playerName)
                                    ->first();
                            } elseif ($server->game_type === 'cs16' || $server->game_type === 'cs2' || $server->game_type === 'csgo') {
                                // For CS games, try exact match first
                                $user = \App\Models\User::where('steam_username', $playerName)
                                    ->orWhere('name', $playerName)
                                    ->first();
                                    
                                // If no exact match, try fuzzy matching for CS16 (remove special chars)
                                if (!$user && $server->game_type === 'cs16') {
                                    $cleanPlayerName = preg_replace('/[^a-zA-Z0-9\s]/', '', $playerName);
                                    $cleanPlayerName = trim($cleanPlayerName);
                                    if (strlen($cleanPlayerName) >= 3) {
                                        $user = \App\Models\User::where('steam_username', 'LIKE', "%{$cleanPlayerName}%")
                                            ->orWhere('name', 'LIKE', "%{$cleanPlayerName}%")
                                            ->first();
                                    }
                                }
                            } else {
                                // For other servers, prioritize steam_username matching
                                $user = \App\Models\User::where('steam_username', $playerName)
                                    ->orWhere('name', $playerName)
                                    ->orWhere('minecraft_username', $playerName)
                                    ->first();
                            }
                        } catch (\Exception $e) {
                            $user = null;
                        }
                        
                        $playersList->push([
                            'player_name' => $playerName,
                            'user' => $user ? [
                                'id' => $user->id,
                                'name' => $user->name,
                                'avatar_url' => $user->avatar_url ?? '/images/default-avatar.png',
                                'group_color' => $user->getGroupColor()
                            ] : null
                        ]);
                    }
                    
                    if ($playersList->isNotEmpty()) {
                        $serverPlayersMap->put($server->id, $playersList);
                        $totalPlayers += $playersList->count();
                    }
                }
            } catch (\Exception $e) {
                // Skip servers that fail to query
                continue;
            }
        }
        
        // Filter servers with online players
        $serversWithPlayers = $serverPlayersMap->keys()->all();
        $filteredServers = $servers->filter(function($server) use ($serversWithPlayers) {
            return in_array($server->id, $serversWithPlayers);
        });
        
        return [
            'servers' => $filteredServers,
            'serverPlayersMap' => $serverPlayersMap,
            'totalPlayers' => $totalPlayers
        ];
    });
    
    $servers = $serverData['servers'];
    $serverPlayersMap = $serverData['serverPlayersMap'];
    $totalPlayers = $serverData['totalPlayers'];
@endphp

@if($servers->count() > 0)
    <div class="flex justify-between items-center mb-3">
        <span class="text-sm text-zinc-400">Active Servers</span>
        <span class="bg-orange-500/20 text-orange-400 rounded-full px-2 py-0.5 text-xs">
            {{ $totalPlayers }} {{ Str::plural('player', $totalPlayers) }}
        </span>
    </div>
    <div class="space-y-3">
        @foreach($servers as $server)
            @php
                // Get players for this server
                $players = $serverPlayersMap[$server->id] ?? collect([]);
                $playerCount = $players->count();
            @endphp
            <div class="bg-zinc-800/50 rounded-lg p-3">
                <div class="flex items-center justify-between mb-2">
                    <a href="{{ route('servers.show', $server->id) }}" class="text-white hover:text-orange-400 transition-colors font-medium text-sm">
                        {{ $server->name }}
                    </a>
                    <span class="bg-zinc-700 text-zinc-300 rounded-full px-2 py-0.5 text-xs">
                        {{ $playerCount }} {{ Str::plural('player', $playerCount) }}
                    </span>
                </div>
                
                <div class="grid grid-cols-2 gap-1">
                    @foreach($players->sortBy(function($item) { 
                        return $item['player_name'] ?? ''; 
                    })->take($maxPlayersPerServer) as $playerData)
                        @php
                            $user = $playerData['user'] ?? null;
                            $playerName = $playerData['player_name'] ?? 'Unknown';
                        @endphp
                        <a href="{{ $user ? route('profile.public', $user['name']) : '#' }}"
                           class="flex items-center gap-2 px-2 py-1.5 text-xs rounded-md hover:bg-zinc-700 text-zinc-300 hover:text-orange-400 transition-colors">
                            @if($user && isset($user['avatar_url']))
                                <img src="{{ $user['avatar_url'] }}" class="w-4 h-4 rounded-full" alt="{{ $playerName }}">
                            @else
                                <span class="material-icons !text-xs">person</span>
                            @endif
                            <span @if($user && isset($user['group_color'])) style="color: {{ $user['group_color'] }}" @endif>
                                {{ $playerName }}
                            </span>
                        </a>
                    @endforeach
                </div>
                
                @if($playerCount > $maxPlayersPerServer)
                    <div class="mt-2 text-center">
                        <a href="{{ route('servers.show', $server->id) }}" 
                           class="text-zinc-500 hover:text-orange-400 transition-colors text-xs">
                            +{{ $playerCount - $maxPlayersPerServer }} more players
                        </a>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@else
    <div class="text-center py-4">
        <span class="material-icons text-zinc-600 mb-2">sports_esports</span>
        <p class="text-zinc-500 text-sm">No players currently online</p>
    </div>
@endif