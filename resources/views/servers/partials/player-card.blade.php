@php
    $teamColors = [
        'CT' => 'border-blue-500/50 hover:border-blue-400 bg-blue-500/5',
        'Counter-Terrorist' => 'border-blue-500/50 hover:border-blue-400 bg-blue-500/5',
        'T' => 'border-orange-500/50 hover:border-orange-400 bg-orange-500/5',
        'Terrorist' => 'border-orange-500/50 hover:border-orange-400 bg-orange-500/5',
        'SPEC' => 'border-gray-500/50 hover:border-gray-400 bg-gray-500/5',
        'Spectator' => 'border-gray-500/50 hover:border-gray-400 bg-gray-500/5',
    ];
    $teamColor = $teamColors[$teamName ?? ''] ?? 'border-orange-500/50 hover:border-orange-400 bg-orange-500/5';
    
    // Format time if it's in seconds
    $formattedTime = null;
    if (!empty($p['time'])) {
        if (is_numeric($p['time'])) {
            $seconds = (int)$p['time'];
            $hours = floor($seconds / 3600);
            $minutes = floor(($seconds % 3600) / 60);
            $secs = $seconds % 60;
            if ($hours > 0) {
                $formattedTime = sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
            } else {
                $formattedTime = sprintf('%d:%02d', $minutes, $secs);
            }
        } else {
            $formattedTime = $p['time'];
        }
    }
@endphp

<div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-3 sm:p-4 hover:bg-zinc-800/70 transition-all duration-200 group {{ $teamColor }}">
    <div class="flex items-center gap-2 w-full overflow-hidden">
        @if($p['user'] ?? null)
            <div class="relative shrink-0">
                <img src="{{ $p['user']->avatar_url }}" alt="{{ $p['user']->name }}" 
                     class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl border border-zinc-600 group-hover:border-orange-500/50 transition-colors object-cover" 
                     style="aspect-ratio: 1/1; object-fit: cover;" />
                @if($p['user']->is_online)
                    <div class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-orange-400 border-2 border-zinc-800 rounded-full animate-pulse"></div>
                @endif
                
                <!-- Team indicator -->
                @if($teamName && in_array($teamName, ['CT', 'Counter-Terrorist', 'T', 'Terrorist', 'SPEC', 'Spectator']))
                    <div class="absolute -top-1 -left-1 w-4 h-4 rounded-full border-2 border-zinc-800 flex items-center justify-center text-[8px] font-bold
                        {{ in_array($teamName, ['CT', 'Counter-Terrorist']) ? 'bg-blue-500 text-white' : 
                           (in_array($teamName, ['T', 'Terrorist']) ? 'bg-orange-500 text-white' : 'bg-gray-500 text-white') }}">
                        {{ in_array($teamName, ['CT', 'Counter-Terrorist']) ? 'CT' : 
                           (in_array($teamName, ['T', 'Terrorist']) ? 'T' : 'S') }}
                    </div>
                @endif
            </div>
        @else
            <div class="w-12 h-12 rounded-xl bg-zinc-700 border border-zinc-600 flex items-center justify-center text-white font-bold text-sm group-hover:bg-zinc-600 transition-all relative">
                {{ strtoupper(mb_substr($p['name'] ?? 'U', 0, 1)) }}
                
                <!-- Team indicator for guest players -->
                @if($teamName && in_array($teamName, ['CT', 'Counter-Terrorist', 'T', 'Terrorist', 'SPEC', 'Spectator']))
                    <div class="absolute -top-1 -left-1 w-4 h-4 rounded-full border-2 border-zinc-800 flex items-center justify-center text-[8px] font-bold
                        {{ in_array($teamName, ['CT', 'Counter-Terrorist']) ? 'bg-blue-500 text-white' : 
                           (in_array($teamName, ['T', 'Terrorist']) ? 'bg-orange-500 text-white' : 'bg-gray-500 text-white') }}">
                        {{ in_array($teamName, ['CT', 'Counter-Terrorist']) ? 'CT' : 
                           (in_array($teamName, ['T', 'Terrorist']) ? 'T' : 'S') }}
                    </div>
                @endif
            </div>
        @endif
        
        <div class="flex-1 min-w-0">
            <div class="flex items-start justify-between w-full">
                <div class="truncate max-w-full min-w-0 flex-1">
                    @if($p['user'] ?? null)
                        <x-user-link :user="$p['user']" class="font-semibold text-white hover:text-orange-400 transition-colors truncate block" />
                        <div class="text-zinc-500 text-xs truncate mt-0.5">In-game: {{ $p['name'] }}</div>
                        @if($p['user']->primaryGroup())
                            <div class="truncate">{!! $p['user']->primaryGroup()->styled_name !!}</div>
                        @endif
                    @else
                        <div class="text-white font-semibold truncate max-w-[150px]">{{ $p['name'] ?? 'Unknown' }}</div>
                        @if(isset($server) && $server->game_type === 'minecraft' && !empty($planData['top_players']))
                            @php
                                // Find this player in Plan data to get their primary group
                                $planPlayer = collect($planData['top_players'])->firstWhere('name', $p['name']);
                                $primaryGroup = $planPlayer['primary_group'] ?? 'default';
                                
                                // Style the group name with color
                                $groupColors = [
                                    'default' => 'text-zinc-400',
                                    'member' => 'text-blue-400',
                                    'vip' => 'text-purple-400',
                                    'moderator' => 'text-green-400',
                                    'admin' => 'text-red-400',
                                    'owner' => 'text-yellow-400'
                                ];
                                $groupColor = $groupColors[strtolower($primaryGroup)] ?? 'text-orange-400';
                            @endphp
                            <div class="text-xs {{ $groupColor }}">{{ ucfirst($primaryGroup) }}</div>
                        @else
                            <div class="text-zinc-500 text-xs">Guest Player</div>
                        @endif
                    @endif
                </div>
                
                <div class="flex flex-col items-end gap-1 ml-2 shrink-0">
                    @if(isset($server) && $server->game_type === 'minecraft' && !empty($planData['top_players']))
                        @php
                            $planPlayer = collect($planData['top_players'])->firstWhere('name', $p['name']);
                        @endphp
                        @if($planPlayer)
                            <!-- Player Rank (if available) -->
                            @if(isset($planPlayer['rank']) && $planPlayer['rank'] <= 10)
                                <div class="flex items-center gap-1 px-2 py-0.5 bg-amber-500/20 border border-amber-500/30 rounded-md whitespace-nowrap">
                                    <i class="fas fa-trophy text-amber-400 text-xs"></i>
                                    <span class="text-amber-300 text-xs font-medium">Rank #{{ $planPlayer['rank'] }}</span>
                                </div>
                            @endif
                            
                            <!-- Playtime with enhanced display -->
                            <div class="flex items-center gap-1 px-2 py-0.5 bg-blue-500/20 border border-blue-500/30 rounded-md whitespace-nowrap">
                                <i class="fas fa-clock text-blue-400 text-xs"></i>
                                <span class="text-blue-300 text-xs font-medium">{{ $planPlayer['playtime'] }}</span>
                            </div>
                            
                            <!-- Activity Status -->
                            @if(isset($planPlayer['activity_status']))
                                <div class="flex items-center gap-1 px-2 py-0.5 {{ $planPlayer['activity_status'] === 'Active' ? 'bg-green-500/20 border-green-500/30' : 'bg-orange-500/20 border-orange-500/30' }} border rounded-md whitespace-nowrap">
                                    <i class="fas fa-circle {{ $planPlayer['activity_status'] === 'Active' ? 'text-green-400' : 'text-orange-400' }} text-xs"></i>
                                    <span class="{{ $planPlayer['activity_status'] === 'Active' ? 'text-green-300' : 'text-orange-300' }} text-xs font-medium">{{ $planPlayer['activity_status'] }}</span>
                                </div>
                            @endif
                            
                            <!-- Balance if available -->
                            @if(isset($planPlayer['balance']) && $planPlayer['balance'] > 0)
                                <div class="flex items-center gap-1 px-2 py-0.5 bg-green-500/20 border border-green-500/30 rounded-md">
                                    <i class="fas fa-coins text-green-400 text-xs"></i>
                                    <span class="text-green-300 text-xs font-medium">${{ number_format($planPlayer['balance'], 2) }}</span>
                                </div>
                            @endif
                            
                            <!-- Combat Stats (Kills/Deaths) for Minecraft -->
                            @if(isset($planPlayer['player_kills']) && $planPlayer['player_kills'] > 0)
                                <div class="flex items-center gap-1 px-2 py-0.5 bg-red-500/20 border border-red-500/30 rounded-md">
                                    <i class="fas fa-skull text-red-400 text-xs"></i>
                                    <span class="text-red-300 text-xs font-medium">{{ $planPlayer['player_kills'] }}K/{{ $planPlayer['deaths'] ?? 0 }}D</span>
                                </div>
                            @endif
                            
                            <!-- Sessions with average session time -->
                            @if(isset($planPlayer['session_count']) && $planPlayer['session_count'] > 0)
                                <div class="flex items-center gap-1 px-2 py-0.5 bg-purple-500/20 border border-purple-500/30 rounded-md">
                                    <i class="fas fa-sign-in-alt text-purple-400 text-xs"></i>
                                    <span class="text-purple-300 text-xs font-medium">{{ $planPlayer['session_count'] }} sessions</span>
                                </div>
                            @endif
                            
                            <!-- Comprehensive Stats Modal Button -->
                            <button onclick="openPlayerModal('{{ $planPlayer['uuid'] }}', '{{ $planPlayer['name'] }}')" 
                                    class="flex items-center gap-1 px-2 py-0.5 bg-cyan-500/20 border border-cyan-500/30 rounded-md hover:bg-cyan-500/30 transition-all">
                                <i class="fas fa-chart-line text-cyan-400 text-xs"></i>
                                <span class="text-cyan-300 text-xs font-medium">View Stats</span>
                            </button>
                        @endif
                    @else
                        <!-- CS Server Stats with enhanced information -->
                        <!-- Player Score/Frags -->
                        @if(!is_null($p['score']))
                            <div class="flex items-center gap-1 px-2 py-0.5 bg-orange-500/20 border border-orange-500/30 rounded-md">
                                <i class="fas fa-trophy text-orange-400 text-xs"></i>
                                <span class="text-orange-400 text-xs font-bold">{{ $p['score'] }}</span>
                            </div>
                        @endif
                        
                        <!-- Connection Time -->
                        @if($formattedTime)
                            <div class="flex items-center gap-1 px-2 py-0.5 bg-blue-500/20 border border-blue-500/30 rounded-md">
                                <i class="fas fa-clock text-blue-400 text-xs"></i>
                                <span class="text-blue-400 text-xs font-medium">{{ $formattedTime }}</span>
                            </div>
                        @endif
                        
                        <!-- Additional CS stats if available -->
                        @if(isset($p['kills']) && $p['kills'] > 0)
                            <div class="flex items-center gap-1 px-2 py-0.5 bg-red-500/20 border border-red-500/30 rounded-md">
                                <i class="fas fa-crosshairs text-red-400 text-xs"></i>
                                <span class="text-red-300 text-xs font-medium">{{ $p['kills'] }}K</span>
                            </div>
                        @endif
                        
                        @if(isset($p['deaths']) && $p['deaths'] > 0)
                            <div class="flex items-center gap-1 px-2 py-0.5 bg-orange-500/20 border border-orange-500/30 rounded-md">
                                <i class="fas fa-skull text-orange-400 text-xs"></i>
                                <span class="text-orange-300 text-xs font-medium">{{ $p['deaths'] }}D</span>
                            </div>
                        @endif
                        
                        <!-- K/D Ratio if both kills and deaths are available -->
                        @if(isset($p['kills']) && isset($p['deaths']) && $p['deaths'] > 0)
                            @php $kd = round($p['kills'] / $p['deaths'], 2); @endphp
                            <div class="flex items-center gap-1 px-2 py-0.5 {{ $kd >= 1.5 ? 'bg-green-500/20 border-green-500/30' : ($kd >= 1.0 ? 'bg-yellow-500/20 border-yellow-500/30' : 'bg-red-500/20 border-red-500/30') }} border rounded-md">
                                <i class="fas fa-chart-line {{ $kd >= 1.5 ? 'text-green-400' : ($kd >= 1.0 ? 'text-yellow-400' : 'text-red-400') }} text-xs"></i>
                                <span class="{{ $kd >= 1.5 ? 'text-green-300' : ($kd >= 1.0 ? 'text-yellow-300' : 'text-red-300') }} text-xs font-medium">{{ $kd }} K/D</span>
                            </div>
                        @endif
                        
                        <!-- Player Profile Link for registered users -->
                        @if($p['user'] ?? null)
                            <a href="{{ route('profile.public', $p['user']->id) }}" 
                               class="flex items-center gap-1 px-2 py-0.5 bg-indigo-500/20 border border-indigo-500/30 rounded-md hover:bg-indigo-500/30 transition-all">
                                <i class="fas fa-user text-indigo-400 text-xs"></i>
                                <span class="text-indigo-300 text-xs font-medium">Profile</span>
                            </a>
                        @endif
                    @endif
                    @if(!empty($p['ping']))
                        <div class="flex items-center gap-1 px-2 py-0.5 bg-purple-500/20 border border-purple-500/30 rounded-md">
                            <i class="fas fa-wifi text-purple-400 text-xs"></i>
                            <span class="text-purple-400 text-xs font-medium">{{ $p['ping'] }}ms</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>