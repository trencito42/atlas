@php
    use App\Models\Server;
    use App\Services\ServerQuery\QueryManager;
    use Illuminate\Support\Facades\Cache;
    
    // Cache real-time server data for 3 minutes to improve performance while keeping data fresh
    $onlineData = Cache::remember('widget_realtime_players', 180, function() {
        // Get all servers
        $servers = Server::select('id', 'name', 'game_type', 'ip', 'port')->get();
        $queryManager = new QueryManager();
        
        $serversWithPlayers = collect();
        $totalPlayers = 0;
        
        foreach ($servers as $server) {
            try {
                // Query server in real-time
                $serverData = $queryManager->query($server);
                
                if ($serverData['is_online'] && ($serverData['players'] > 0 || !empty($serverData['players_list']))) {
                    $playerCount = $serverData['players'] ?? count($serverData['players_list'] ?? []);
                    
                    if ($playerCount > 0) {
                        $server->realtime_players = $playerCount;
                        $server->realtime_max_players = $serverData['max_players'] ?? 0;
                        $server->realtime_players_list = $serverData['players_list'] ?? [];
                        
                        $serversWithPlayers->push($server);
                        $totalPlayers += $playerCount;
                    }
                }
            } catch (\Exception $e) {
                // Skip servers that fail to query
                continue;
            }
        }
        
        return [
            'servers' => $serversWithPlayers,
            'totalPlayers' => $totalPlayers
        ];
    });
    
    $servers = $onlineData['servers'];
    $totalPlayers = $onlineData['totalPlayers'];
@endphp

<x-widget-card title="{{ $widget['title'] }}">
    @if($servers->count() > 0)
        <div class="flex justify-between items-center mb-3">
            <span class="text-sm text-zinc-400">Active Servers</span>
            <span class="bg-orange-500/20 text-orange-400 rounded-full px-2 py-0.5 text-xs">
                {{ $totalPlayers }} {{ Str::plural('player', $totalPlayers) }}
            </span>
        </div>
        <div class="space-y-3">
            @foreach($servers as $server)
                <div class="bg-zinc-800/50 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2">
                        <a href="{{ route('servers.show', $server->id) }}" class="text-white hover:text-orange-400 transition-colors font-medium text-sm">
                            {{ $server->name }}
                        </a>
                        <span class="bg-zinc-700 text-zinc-300 rounded-full px-2 py-0.5 text-xs">
                            {{ $server->realtime_players }}/{{ $server->realtime_max_players }}
                        </span>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-1">
                        @foreach(collect($server->realtime_players_list)->take(6) as $playerName)
                            @php
                                $playerName = is_array($playerName) ? ($playerName['name'] ?? 'Unknown') : trim((string)$playerName);
                                if (empty($playerName)) continue;
                                
                                // Try to find user with matching name (cached lookup)
                                $user = null;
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
                                    $user = \App\Models\User::where('steam_username', $playerName)
                                        ->orWhere('name', $playerName)
                                        ->orWhere('minecraft_username', $playerName)
                                        ->first();
                                }
                            @endphp
                            <a href="{{ $user ? route('profile.show', $user->id) : '#' }}" 
                               class="flex items-center gap-2 px-2 py-1.5 text-xs rounded-md hover:bg-zinc-700 {{ $user ? 'text-orange-400 bg-orange-500/10' : 'text-zinc-300' }} hover:text-orange-400 transition-colors">
                                @if($user && $user->profile_photo_path)
                                    <img src="{{ Storage::url($user->profile_photo_path) }}" class="w-4 h-4 rounded-full" alt="{{ $playerName }}">
                                @elseif($user)
                                    <span class="material-icons !text-xs">account_circle</span>
                                @else
                                    <span class="material-icons !text-xs">person</span>
                                @endif
                                <span class="truncate">{{ $playerName }}</span>
                                @if($user)
                                    <span class="material-icons !text-xs text-orange-400" title="Forum Member">verified</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    
                    @if($server->realtime_players > 6)
                        <div class="mt-2 text-center">
                            <a href="{{ route('servers.show', $server->id) }}" 
                               class="text-zinc-500 hover:text-orange-400 transition-colors text-xs">
                                +{{ $server->realtime_players - 6 }} more players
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
</x-widget-card>