@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header Section -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl overflow-hidden mb-8">
            @if($server->image)
                <!-- Cover Image -->
                <div class="relative h-48 md:h-64 bg-zinc-800">
                    <img src="{{ asset('storage/' . $server->image) }}"
                         alt="{{ $server->name }} Cover"
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-zinc-900/60"></div>
                </div>
            @endif

            <div class="p-6 md:p-8 {{ $server->image ? '-mt-16 relative z-10' : '' }}">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start md:items-center">
                        <a href="{{ route('servers.index') }}" class="mr-4 md:mr-6 p-3 bg-zinc-800/80 hover:bg-zinc-700 text-zinc-400 hover:text-orange-400 rounded-xl transition-all duration-200 backdrop-blur-sm">
                            <span class="material-icons">arrow_back</span>
                        </a>
                        <div>
                            <h1 class="text-2xl md:text-3xl font-bold text-white mb-2 flex flex-col md:flex-row md:items-center gap-2 md:gap-4">
                                {{ $server->name }}
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ ($live['is_online'] ?? false) ? 'bg-orange-500/20 border border-orange-500/30 text-orange-400' : 'bg-red-500/20 border border-red-500/30 text-red-400' }}">
                                    <div class="w-2 h-2 {{ ($live['is_online'] ?? false) ? 'bg-orange-400 animate-pulse' : 'bg-red-400' }} rounded-full mr-2"></div>
                                    {{ ($live['is_online'] ?? false) ? 'Online' : 'Offline' }}
                                </span>
                            </h1>
                            <p class="text-zinc-400 uppercase font-monospace">{{ ucfirst($server->game_type) }} Server</p>
                            
                        </div>
                    </div>

                    @if($server->connect_url)
                        <a href="{{ $server->connect_url }}" class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 whitespace-nowrap">
                            <span class="material-icons mr-2">play_arrow</span>Connect to Server
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Navigation Tabs - Faceit Style -->
        <div class="mb-8" x-data="{ tab: 'info' }">
            <!-- Unified Tab Navigation - Works on both mobile and desktop -->
            <div class="relative mb-1">
                <!-- Main tab container -->
                <div class="flex flex-nowrap overflow-x-auto hide-scrollbar border-b border-zinc-800 pb-1">
                    <button @click="tab='info'" 
                            class="flex items-center whitespace-nowrap px-6 py-4 text-sm font-medium transition-all relative"
                            :class="tab==='info' ? 'text-orange-400' : 'text-zinc-400 hover:text-white'">
                        <span class="material-icons text-lg mr-2">info</span>Overview
                        <span class="absolute bottom-0 left-0 w-full h-0.5 transition-all" 
                              :class="tab==='info' ? 'bg-orange-400' : 'bg-transparent'"></span>
                    </button>
                    
                    <button @click="tab='players'" 
                            class="flex items-center whitespace-nowrap px-6 py-4 text-sm font-medium transition-all relative"
                            :class="tab==='players' ? 'text-orange-400' : 'text-zinc-400 hover:text-white'">
                        <span class="material-icons text-lg mr-2">group</span>Players
                        <span class="absolute bottom-0 left-0 w-full h-0.5 transition-all" 
                              :class="tab==='players' ? 'bg-orange-400' : 'bg-transparent'"></span>
                    </button>
                    
                    <button @click="tab='stats'" 
                            class="flex items-center whitespace-nowrap px-6 py-4 text-sm font-medium transition-all relative"
                            :class="tab==='stats' ? 'text-orange-400' : 'text-zinc-400 hover:text-white'">
                        <span class="material-icons text-lg mr-2">leaderboard</span>Statistics
                        <span class="absolute bottom-0 left-0 w-full h-0.5 transition-all" 
                              :class="tab==='stats' ? 'bg-orange-400' : 'bg-transparent'"></span>
                    </button>
                    
                    <button @click="tab='forums'" 
                            class="flex items-center whitespace-nowrap px-6 py-4 text-sm font-medium transition-all relative"
                            :class="tab==='forums' ? 'text-orange-400' : 'text-zinc-400 hover:text-white'">
                        <span class="material-icons text-lg mr-2">forum</span>Forums
                        <span class="absolute bottom-0 left-0 w-full h-0.5 transition-all" 
                              :class="tab==='forums' ? 'bg-orange-400' : 'bg-transparent'"></span>
                    </button>
                    
                    @if($server->game_type === 'minecraft')
                    <button @click="tab='link-account'" 
                            class="flex items-center whitespace-nowrap px-6 py-4 text-sm font-medium transition-all relative"
                            :class="tab==='link-account' ? 'text-orange-400' : 'text-zinc-400 hover:text-white'">
                        <span class="material-icons text-lg mr-2">link</span>Link Account
                        <span class="absolute bottom-0 left-0 w-full h-0.5 transition-all" 
                              :class="tab==='link-account' ? 'bg-orange-400' : 'bg-transparent'"></span>
                    </button>
                    @endif
                    
                    <button @click="tab='activity'" 
                            class="flex items-center whitespace-nowrap px-6 py-4 text-sm font-medium transition-all relative"
                            :class="tab==='activity' ? 'text-orange-400' : 'text-zinc-400 hover:text-white'">
                        <span class="material-icons text-lg mr-2">bolt</span>Activity
                        <span class="absolute bottom-0 left-0 w-full h-0.5 transition-all" 
                              :class="tab==='activity' ? 'bg-orange-400' : 'bg-transparent'"></span>
                    </button>
                </div>
                
                <!-- Gradient fades for scroll indication -->
                <div class="absolute top-0 right-0 bottom-0 w-16 bg-gradient-to-l from-zinc-950 to-transparent pointer-events-none"></div>
                <div class="absolute top-0 left-0 bottom-0 w-16 bg-gradient-to-r from-zinc-950 to-transparent pointer-events-none"></div>
            </div>

            <style>
                .hide-scrollbar::-webkit-scrollbar {
                    display: none;
                }
                .hide-scrollbar {
                    -ms-overflow-style: none;
                    scrollbar-width: none;
                }
            </style>

            <!-- Tab Content -->
            <div class="space-y-8">
                <!-- Server Information Tab -->
                <div x-show="tab==='info'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-6">Server Information</h2>
                    <div class="text-zinc-300 mb-8 leading-relaxed text-lg prose prose-invert max-w-none">
                        {!! app(\App\Services\BbcodeService::class)->parse($server->description) !!}
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                            <div class="text-sm text-zinc-400 font-medium mb-2">Game</div>
                            <div class="text-white font-bold text-lg">{{ ucfirst($server->game_type) }}</div>
                        </div>
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                            <div class="text-sm text-zinc-400 font-medium mb-2">Map</div>
                            <div class="text-orange-400 font-bold text-lg">{{ $live['map'] ?? ($server->latestStat->map ?? 'Unknown') }}</div>
                        </div>
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                            <div class="text-sm text-zinc-400 font-medium mb-2">Players</div>
                            <div class="text-orange-400 font-bold text-lg">{{ $live['players'] ?? ($server->latestStat->players ?? 0) }}/{{ $live['max_players'] ?? ($server->latestStat->max_players ?? 0) }}</div>
                        </div>
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                            <div class="text-sm text-zinc-400 font-medium mb-2">Ping</div>
                            <div class="text-orange-400 font-bold text-lg">
                                @if(isset($live['ping']))
                                    {{ $live['ping'] }}ms
                                @elseif(isset($server->latestStat->ping))
                                    {{ $server->latestStat->ping }}ms
                                @else
                                    N/A
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <!-- Server Connection Info -->
                    <!-- Users currently playing -->
                    @php
                        $registeredPlayers = collect($playersDetailed ?? [])->filter(function($p) {
                            return isset($p['user']);
                        })->values();
                    @endphp
                    
                    @if($registeredPlayers->count() > 0)
                    <div class="mt-6 mb-8">
                        <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">people_alt</span>
                            {{ config('product.community.name') }} Members Playing Now
                        </h3>
                        <div class="flex flex-wrap gap-4">
                            @foreach($registeredPlayers as $p)
                                <a href="{{ route('profile.public', ['username' => $p['user']->name]) }}" 
                                   class="flex items-center gap-3 bg-orange-500/10 hover:bg-orange-500/20 border border-orange-500/30 rounded-xl p-3 transition-colors">
                                    <div class="relative">
                                        <img src="{{ $p['user']->avatar_url }}" alt="{{ $p['user']->name }}" class="w-10 h-10 rounded-lg object-cover">
                                        <div class="absolute -bottom-1 -right-1 w-3 h-3 bg-orange-400 border-2 border-zinc-900 rounded-full animate-pulse"></div>
                                    </div>
                                    <div>
                                        <div class="text-orange-300 font-bold">{{ $p['user']->name }}</div>
                                        <div class="text-zinc-400 text-xs">Playing as: {{ $p['name'] }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="mt-6">
                        <h3 class="text-xl font-bold text-white mb-4 flex items-center"><span class="material-icons text-orange-400 mr-2">link</span>Connection Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 flex justify-between items-center">
                                <div>
                                    <div class="text-sm text-zinc-400 font-medium mb-1">IP Address</div>
                                    <div class="text-white font-bold text-lg">{{ $server->ip }}</div>
                                </div>
                                <button onclick="navigator.clipboard.writeText('{{ $server->ip }}')" 
                                        class="px-3 py-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-zinc-300 hover:text-white transition-colors flex items-center">
                                    <span class="material-icons mr-1">content_copy</span> Copy
                                </button>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 flex justify-between items-center">
                                <div>
                                    <div class="text-sm text-zinc-400 font-medium mb-1">Port</div>
                                    <div class="text-white font-bold text-lg">{{ $server->port }}</div>
                                </div>
                                <button onclick="navigator.clipboard.writeText('{{ $server->port }}')" 
                                        class="px-3 py-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-zinc-300 hover:text-white transition-colors flex items-center">
                                    <span class="material-icons mr-1">content_copy</span> Copy
                                </button>
                            </div>
                        </div>
                        
                        <!-- Connect buttons -->
                        <div class="flex flex-wrap gap-3">
                            <button onclick="navigator.clipboard.writeText('{{ $server->ip }}:{{ $server->port }}')" 
                                    class="px-4 py-2.5 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white rounded-xl transition-colors flex items-center">
                                <span class="material-icons mr-2">content_copy</span> Copy IP:Port
                            </button>
                            
                            @if(in_array($server->game_type, ['cs2', 'cs16']))
                            <a href="steam://connect/{{ $server->ip }}:{{ $server->port }}" 
                               class="px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl transition-colors flex items-center">
                                <span class="material-icons mr-2">sports_esports</span> Connect via Steam
                            </a>
                            @endif
                            
                            @if($server->game_type == 'minecraft')
                            <button onclick="navigator.clipboard.writeText('{{ $server->ip }}{{ $server->port != 25565 ? ':'.$server->port : '' }}')" 
                                    class="px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl transition-colors flex items-center">
                                <span class="material-icons mr-2">sports_esports</span> Copy Minecraft Address
                            </button>
                            @endif
                        </div>
                    </div>
                        @if(!empty($importantTopics))
                            <div class="mt-8">
                                <h3 class="text-xl font-bold text-white mb-4 flex items-center"><span class="material-icons text-amber-400 mr-2">star</span>Important Topics</h3>
                                <div class="space-y-3">
                                    @foreach($importantTopics as $t)
                                        <a href="{{ route('topics.show', $t) }}" class="block bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-orange-500/50 hover:bg-zinc-800/70 transition-colors">
                                            <div class="flex items-center justify-between">
                                                <div class="text-white font-medium truncate">{{ $t->title }}</div>
                                                <div class="text-zinc-500 text-sm ml-4">Updated {{ $t->updated_at->diffForHumans() }}</div>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                </div>

                <!-- Players Online Tab -->
                <div x-show="tab==='players'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-white">Players Online</h2>
                        @if(!empty($playersDetailed))
                            <div class="flex items-center gap-4 text-sm">
                                <div class="flex items-center gap-2 px-3 py-1.5 bg-orange-500/20 border border-orange-500/30 rounded-lg">
                                    <div class="w-2 h-2 bg-orange-400 rounded-full animate-pulse"></div>
                                    <span class="text-orange-400 font-medium">{{ count($playersDetailed) }} Online</span>
                                </div>
                                <div class="text-zinc-400">
                                    Max: {{ $live['max_players'] ?? ($server->latestStat->max_players ?? 'Unknown') }}
                                </div>
                            </div>
                        @endif
                    </div>

                    @if(!empty($playersDetailed))
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                            @foreach($playersDetailed as $p)
                                @include('servers.partials.player-card', [
                                    'p' => $p, 
                                    'teamName' => null, 
                                    'server' => $server,
                                    'planData' => $planData ?? []
                                ])
                            @endforeach
                        </div>
                        
                        <!-- Additional Server Info -->
                        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
                            @if($live['map'] ?? null)
                                <div class="bg-zinc-800/30 border border-zinc-700 rounded-xl p-4 text-center">
                                    <div class="text-zinc-400 text-sm mb-1">Current Map</div>
                                    <div class="text-white font-semibold">{{ $live['map'] }}</div>
                                </div>
                            @endif
                            @if($live['ping'] ?? null)
                                <div class="bg-zinc-800/30 border border-zinc-700 rounded-xl p-4 text-center">
                                    <div class="text-zinc-400 text-sm mb-1">Server Ping</div>
                                    <div class="text-orange-400 font-semibold">{{ $live['ping'] }}ms</div>
                                </div>
                            @endif
                            <div class="bg-zinc-800/30 border border-zinc-700 rounded-xl p-4 text-center">
                                <div class="text-zinc-400 text-sm mb-1">Game Type</div>
                                <div class="text-white font-semibold">{{ ucfirst($server->game_type) }}</div>
                            </div>
                        </div>
                    @endif

                    @if(empty($playersDetailed))
                        <div class="text-center py-16">
                            <div class="w-20 h-20 bg-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-6">
                                <span class="material-icons text-zinc-600 text-3xl">group</span>
                            </div>
                            <h3 class="text-xl font-semibold text-white mb-2">No Players Online</h3>
                            <p class="text-zinc-400 mb-4">The server is currently empty or player list is unavailable.</p>
                            <div class="inline-flex items-center gap-2 px-4 py-2 bg-zinc-800/50 border border-zinc-700 rounded-lg">
                                <span class="text-zinc-300">Current count:</span>
                                <span class="text-orange-400 font-bold">{{ $live['players'] ?? ($server->latestStat->players ?? 0) }}/{{ $live['max_players'] ?? ($server->latestStat->max_players ?? 0) }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Server Forums Tab -->
                <div x-show="tab==='forums'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-6">Server Forums</h2>
                    @if(($forums ?? collect())->count())
                        <div class="space-y-4">
                            @foreach($forums as $forum)
                                <a href="{{ route('forums.show', $forum) }}" class="group block bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 hover:border-orange-500/50 hover:bg-zinc-800/70 transition-all duration-200">
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1 min-w-0">
                                            <h3 class="text-white font-medium text-lg group-hover:text-orange-400 transition-colors mb-2">{{ $forum->name }}</h3>
                                            @if($forum->description)
                                                <p class="text-zinc-400 leading-relaxed">{{ $forum->description }}</p>
                                            @endif
                                        </div>
                                        <div class="flex items-center text-zinc-400 ml-6">
                                            <span class="font-medium">{{ $forum->topics_count }} topics</span>
                                            <span class="material-icons ml-3 group-hover:text-orange-400 transition-colors">chevron_right</span>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12">
                            <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                <span class="material-icons text-zinc-600 text-2xl">forum</span>
                            </div>
                            <p class="text-zinc-400">No forums available for this server yet</p>
                        </div>
                    @endif
                </div>

                <!-- Statistics Tab (Faceit Style) -->
                <div x-show="tab==='stats'" x-transition class="space-y-6">
                    @if($server->game_type === 'minecraft')
                        <!-- Enhanced Minecraft Plan Analytics Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                            <!-- Total Players -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-white">Total Players</h3>
                                    <span class="material-icons text-orange-400">groups</span>
                                </div>
                                <div class="text-orange-400 text-3xl font-bold">{{ $planData['overview']['total_players'] ?? 0 }}</div>
                                <div class="text-zinc-400 text-sm mt-2">Registered players</div>
                            </div>

                            <!-- Weekly Activity -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-white">Weekly Active</h3>
                                    <span class="material-icons text-blue-400">calendar_today</span>
                                </div>
                                <div class="text-blue-400 text-3xl font-bold">{{ $planData['overview']['unique_players_week'] ?? 0 }}</div>
                                <div class="text-zinc-400 text-sm mt-2">Players this week</div>
                            </div>

                            <!-- Peak Players -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-white">Peak Players</h3>
                                    <span class="material-icons text-amber-400">trending_up</span>
                                </div>
                                <div class="text-amber-400 text-3xl font-bold">{{ $planData['overview']['peak_players'] ?? 0 }}</div>
                                <div class="text-zinc-400 text-sm mt-2">All-time peak</div>
                            </div>

                            <!-- Average Playtime -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-white">Avg Playtime</h3>
                                    <span class="material-icons text-purple-400">schedule</span>
                                </div>
                                <div class="text-purple-400 text-3xl font-bold">{{ $planData['overview']['average_playtime'] ?? '0s' }}</div>
                                <div class="text-zinc-400 text-sm mt-2">Per session</div>
                            </div>
                        </div>
                        
                        <!-- Extended Server Analytics -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <!-- Performance Metrics -->
                            @if(!empty($planData['server_performance']))
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                                    <span class="material-icons text-purple-400 mr-2">speed</span>
                                    Server Performance
                                </h3>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <div class="text-2xl font-bold {{ $planData['server_performance']['tps'] >= 19 ? 'text-orange-400' : ($planData['server_performance']['tps'] >= 15 ? 'text-amber-400' : 'text-red-400') }}">
                                            {{ $planData['server_performance']['tps'] }}
                                        </div>
                                        <div class="text-zinc-400 text-sm">TPS</div>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <div class="text-2xl font-bold text-blue-400">{{ $planData['server_performance']['cpu_usage'] }}%</div>
                                        <div class="text-zinc-400 text-sm">CPU</div>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <div class="text-2xl font-bold text-purple-400">{{ $planData['server_performance']['ram_usage'] }}</div>
                                        <div class="text-zinc-400 text-sm">RAM</div>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <div class="text-2xl font-bold text-amber-400">{{ $planData['server_performance']['entities'] }}</div>
                                        <div class="text-zinc-400 text-sm">Entities</div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            <!-- Player Activity Trends -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                                    <span class="material-icons text-green-400 mr-2">analytics</span>
                                    Activity Trends
                                </h3>
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">Today</span>
                                        <span class="text-green-400 font-bold">{{ $planData['overview']['unique_players_today'] ?? 0 }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">This Week</span>
                                        <span class="text-blue-400 font-bold">{{ $planData['overview']['unique_players_week'] ?? 0 }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">This Month</span>
                                        <span class="text-purple-400 font-bold">{{ $planData['overview']['unique_players_month'] ?? 0 }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">New Players</span>
                                        <span class="text-amber-400 font-bold">{{ $planData['overview']['new_players_today'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Server Statistics Summary -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                                    <span class="material-icons text-cyan-400 mr-2">assessment</span>
                                    Server Statistics
                                </h3>
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">Total Playtime</span>
                                        <span class="text-cyan-400 font-bold">{{ $planData['overview']['total_playtime'] ?? '0h' }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">Total Sessions</span>
                                        <span class="text-orange-400 font-bold">{{ number_format($planData['overview']['total_sessions'] ?? 0) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">Avg Session</span>
                                        <span class="text-blue-400 font-bold">{{ $planData['overview']['average_session_length'] ?? '0m' }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-zinc-400">Server Uptime</span>
                                        <span class="text-green-400 font-bold">{{ $planData['overview']['uptime'] ?? '99.9%' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Enhanced Playtime Leaderboard for Minecraft -->
                        @if(!empty($planData['playtime_leaderboard']))
                        <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-white flex items-center">
                                    <span class="material-icons text-amber-400 mr-2">emoji_events</span>
                                    Playtime Leaderboard
                                </h3>
                                <div class="flex gap-2">
                                    <span class="px-3 py-1.5 bg-orange-500 text-white rounded-lg text-sm">All Time</span>
                                </div>
                            </div>
                            
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead>
                                        <tr class="border-b border-zinc-800">
                                            <th class="text-left py-3 px-4 text-zinc-400 font-medium">#</th>
                                            <th class="text-left py-3 px-4 text-zinc-400 font-medium">Player</th>
                                            <th class="text-left py-3 px-4 text-zinc-400 font-medium">Total Playtime</th>
                                            <th class="text-left py-3 px-4 text-zinc-400 font-medium">Sessions</th>
                                            <th class="text-left py-3 px-4 text-zinc-400 font-medium">Avg Session</th>
                                            <th class="text-left py-3 px-4 text-zinc-400 font-medium">Activity</th>
                                            <th class="text-left py-3 px-4 text-zinc-400 font-medium">Last Seen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($planData['playtime_leaderboard'] as $player)
                                        <tr class="border-b border-zinc-800/50 hover:bg-zinc-800/30 transition-colors cursor-pointer" 
                                            onclick="openPlayerModal('{{ $player['uuid'] ?? '' }}', '{{ $player['name'] }}')">
                                            <td class="py-3 px-4">
                                                <span class="inline-flex items-center justify-center w-8 h-8 {{ $player['rank'] <= 3 ? 'bg-amber-500/20 border border-amber-500/30 text-amber-400' : 'bg-orange-500/20 border border-orange-500/30 text-orange-400' }} rounded-xl font-bold text-sm">
                                                    {{ $player['rank'] }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <div class="flex items-center">
                                                    <div class="w-8 h-8 bg-zinc-700 rounded-lg mr-3 flex items-center justify-center">
                                                        <span class="material-icons text-zinc-400 text-sm">person</span>
                                                    </div>
                                                    <div>
                                                        <span class="text-white font-medium">{{ $player['name'] }}</span>
                                                        @if(isset($player['primary_group']) && $player['primary_group'] !== 'default')
                                                            <div class="text-xs text-blue-400">{{ ucfirst($player['primary_group']) }}</div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 px-4 text-orange-400 font-medium">{{ $player['total_playtime'] }}</td>
                                            <td class="py-3 px-4 text-zinc-300">{{ number_format($player['session_count']) }}</td>
                                            <td class="py-3 px-4 text-zinc-300">{{ $player['avg_session_length'] ?? '0m' }}</td>
                                            <td class="py-3 px-4">
                                                @if(isset($player['activity_index']))
                                                    <div class="flex items-center space-x-2">
                                                        <div class="w-12 bg-zinc-700 rounded-full h-2">
                                                            <div class="bg-gradient-to-r from-red-500 via-yellow-500 to-green-500 h-2 rounded-full" 
                                                                 style="width: {{ min(100, $player['activity_index'] * 100) }}%"></div>
                                                        </div>
                                                        <span class="text-xs text-zinc-400">{{ round($player['activity_index'] * 100) }}%</span>
                                                    </div>
                                                @else
                                                    <span class="text-zinc-500">-</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 text-zinc-400 text-sm">{{ $player['last_seen'] }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif

                        <!-- Additional Player Statistics -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <!-- Most Active Players (Recent) -->
                            @if(!empty($planData['most_active_recent']))
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                                    <span class="material-icons text-green-400 mr-2">whatshot</span>
                                    Most Active (7 days)
                                </h3>
                                <div class="space-y-3">
                                    @foreach(array_slice($planData['most_active_recent'] ?? [], 0, 5) as $index => $player)
                                    <div class="flex items-center justify-between p-3 bg-zinc-800/50 rounded-lg hover:bg-zinc-800/70 transition-colors cursor-pointer"
                                         onclick="openPlayerModal('{{ $player['uuid'] ?? '' }}', '{{ $player['name'] }}')">
                                        <div class="flex items-center">
                                            <span class="w-6 h-6 bg-green-500/20 border border-green-500/30 text-green-400 rounded text-xs font-bold flex items-center justify-center mr-3">
                                                {{ $index + 1 }}
                                            </span>
                                            <span class="text-white font-medium">{{ $player['name'] }}</span>
                                        </div>
                                        <span class="text-green-400 text-sm font-medium">{{ $player['recent_playtime'] ?? '0h' }}</span>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            <!-- Player Join Statistics -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                                    <span class="material-icons text-blue-400 mr-2">login</span>
                                    Player Activity Stats
                                </h3>
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center p-3 bg-zinc-800/50 rounded-lg">
                                        <span class="text-zinc-400">Online Now</span>
                                        <span class="text-green-400 font-bold">{{ count($players ?? []) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center p-3 bg-zinc-800/50 rounded-lg">
                                        <span class="text-zinc-400">Joined Today</span>
                                        <span class="text-blue-400 font-bold">{{ $planData['overview']['players_joined_today'] ?? 0 }}</span>
                                    </div>
                                    <div class="flex justify-between items-center p-3 bg-zinc-800/50 rounded-lg">
                                        <span class="text-zinc-400">New This Week</span>
                                        <span class="text-purple-400 font-bold">{{ $planData['overview']['new_players_week'] ?? 0 }}</span>
                                    </div>
                                    <div class="flex justify-between items-center p-3 bg-zinc-800/50 rounded-lg">
                                        <span class="text-zinc-400">Retention Rate</span>
                                        <span class="text-amber-400 font-bold">{{ $planData['overview']['retention_rate'] ?? '85%' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Server Health & Performance Chart -->
                        @if(!empty($planData['server_performance']))
                        <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                            <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                                <span class="material-icons text-red-400 mr-2">monitor_heart</span>
                                Server Health Overview
                            </h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                <div class="text-center">
                                    <div class="text-2xl font-bold {{ $planData['server_performance']['tps'] >= 19 ? 'text-green-400' : 'text-red-400' }}">
                                        {{ $planData['server_performance']['tps'] }}
                                    </div>
                                    <div class="text-zinc-400 text-sm">TPS</div>
                                    <div class="w-full bg-zinc-700 rounded-full h-2 mt-2">
                                        <div class="bg-{{ $planData['server_performance']['tps'] >= 19 ? 'green' : 'red' }}-500 h-2 rounded-full" 
                                             style="width: {{ min(100, ($planData['server_performance']['tps'] / 20) * 100) }}%"></div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-blue-400">{{ $planData['server_performance']['cpu_usage'] }}%</div>
                                    <div class="text-zinc-400 text-sm">CPU Usage</div>
                                    <div class="w-full bg-zinc-700 rounded-full h-2 mt-2">
                                        <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $planData['server_performance']['cpu_usage'] }}%"></div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-purple-400">{{ $planData['server_performance']['ram_usage'] }}</div>
                                    <div class="text-zinc-400 text-sm">RAM Usage</div>
                                    <div class="w-full bg-zinc-700 rounded-full h-2 mt-2">
                                        <div class="bg-purple-500 h-2 rounded-full" style="width: {{ rtrim($planData['server_performance']['ram_usage'], '%') }}%"></div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-amber-400">{{ $planData['server_performance']['entities'] }}</div>
                                    <div class="text-zinc-400 text-sm">Entities</div>
                                    <div class="w-full bg-zinc-700 rounded-full h-2 mt-2">
                                        <div class="bg-amber-500 h-2 rounded-full" style="width: {{ min(100, ($planData['server_performance']['entities'] / 1000) * 100) }}%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 text-center">
                                <p class="text-zinc-500 text-sm">Last updated: {{ $planData['server_performance']['last_updated'] ?? 'Unknown' }}</p>
                            </div>
                        </div>
                        @endif
                    @else
                        <!-- CS/Other Game Stats -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                                <h3 class="text-lg font-semibold text-white mb-4">Server Statistics</h3>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <p class="text-orange-400 text-2xl font-bold">{{ number_format($cs16ServerStats['total_kills'] ?? 0) }}</p>
                                        <p class="text-zinc-400 text-sm">Total Kills</p>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <p class="text-orange-400 text-2xl font-bold">{{ number_format($cs16ServerStats['total_headshots'] ?? 0) }}</p>
                                        <p class="text-zinc-400 text-sm">Headshots</p>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <p class="text-orange-400 text-2xl font-bold">{{ number_format($cs16ServerStats['unique_players'] ?? 0) }}</p>
                                        <p class="text-zinc-400 text-sm">Players</p>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                        <p class="text-orange-400 text-2xl font-bold">{{ gmdate('G\h i\m', $cs16ServerStats['total_playtime'] ?? 0) }}</p>
                                        <p class="text-zinc-400 text-sm">Playtime</p>
                                    </div>
                                </div>
                            </div>
                        
                        <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 col-span-1 md:col-span-2">
                            <h3 class="text-lg font-semibold text-white mb-4">Activity Graph</h3>
                            <!-- Improved container for Chart.js -->
                            <div class="rounded-xl bg-zinc-800/50 p-4" style="width: 100%; position: relative;">
                                <div id="server-activity-graph" style="width: 100%; height: 200px;"></div>
                            </div>
                            <div class="flex justify-between mt-2 text-xs text-zinc-500">
                                <span>12 AM</span>
                                <span>6 AM</span>
                                <span>12 PM</span>
                                <span>6 PM</span>
                                <span>12 AM</span>
                            </div>
                        </div>
                    </div>
                    
                    @if($server->game_type === 'cs16')
                    <!-- Leaderboard Section -->
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-white">Top Players Leaderboard</h3>
                            <div class="flex gap-2">
                                <button class="px-3 py-1.5 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 rounded-lg text-sm transition-all">Today</button>
                                <button class="px-3 py-1.5 bg-orange-500 text-white rounded-lg text-sm transition-all">All Time</button>
                            </div>
                        </div>
                        
                        @if(!empty($cs16TopPlayers))
                        <!-- Mobile Leaderboard Cards -->
                        <div class="block lg:hidden space-y-4 mb-4">
                            @foreach($cs16TopPlayers as $i => $p)
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center">
                                        <span class="inline-flex items-center justify-center w-8 h-8 
                                            {{ $i < 3 ? 'bg-amber-500/20 border border-amber-500/30 text-amber-400' : 'bg-orange-500/20 border border-orange-500/30 text-orange-400' }} 
                                            rounded-xl font-bold mr-3">
                                            {{ $i + 1 }}
                                        </span>
                                        <div>
                                            <div class="text-white font-medium">
                                                @if($p['user'] ?? null)
                                                    <x-user-link :user="$p['user']" class="font-medium hover:underline" />
                                                @else
                                                    <span>{{ $p['name'] ?? 'Unknown' }}</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-zinc-500">{{ gmdate('H\h i\m', $p['playtime_seconds'] ?? 0) }} played</div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-right">
                                            <span class="font-mono font-medium px-2 py-1 text-sm rounded
                                                {{ $p['kd'] >= 2 ? 'bg-orange-500/20 text-orange-300' : 
                                                ($p['kd'] >= 1 ? 'bg-amber-500/20 text-amber-300' : 'bg-red-500/20 text-red-300') }}">
                                                {{ number_format($p['kd'], 2) }} K/D
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-3 gap-2 text-center text-sm">
                                    <div class="bg-zinc-800 rounded p-2">
                                        <div class="text-orange-400 font-medium">{{ number_format($p['kills']) }}</div>
                                        <div class="text-xs text-zinc-400">Kills</div>
                                    </div>
                                    <div class="bg-zinc-800 rounded p-2">
                                        <div class="text-red-400 font-medium">{{ number_format($p['deaths'] ?? 0) }}</div>
                                        <div class="text-xs text-zinc-400">Deaths</div>
                                    </div>
                                    <div class="bg-zinc-800 rounded p-2">
                                        <div class="text-amber-400 font-medium">{{ number_format(($p['headshots'] ?? 0) / max(1, $p['kills']) * 100, 1) }}%</div>
                                        <div class="text-xs text-zinc-400">HS%</div>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="text-zinc-400">Accuracy</span>
                                        <span class="text-zinc-300">{{ number_format(($p['accuracy'] ?? 35), 1) }}%</span>
                                    </div>
                                    <div class="w-full bg-zinc-800 h-2 rounded-full overflow-hidden">
                                        <div class="bg-orange-500 h-full" style="width: {{ number_format(min(100, ($p['accuracy'] ?? 35)), 0) }}%"></div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        
                        <!-- Desktop Leaderboard Table -->
                        <div class="hidden lg:block overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-zinc-800">
                                        <th class="text-left py-4 px-4 text-zinc-400 font-medium">#</th>
                                        <th class="text-left py-4 px-4 text-zinc-400 font-medium">Player</th>
                                        <th class="text-center py-4 px-4 text-zinc-400 font-medium">Kills</th>
                                        <th class="text-center py-4 px-4 text-zinc-400 font-medium">Deaths</th>
                                        <th class="text-center py-4 px-4 text-zinc-400 font-medium">K/D</th>
                                        <th class="text-center py-4 px-4 text-zinc-400 font-medium">HS%</th>
                                        <th class="text-center py-4 px-4 text-zinc-400 font-medium">Accuracy</th>
                                        <th class="text-right py-4 px-4 text-zinc-400 font-medium">Playtime</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cs16TopPlayers as $i => $p)
                                    <tr class="border-b border-zinc-800/50 hover:bg-zinc-800/30 transition-colors">
                                        <td class="py-4 px-4">
                                            <span class="inline-flex items-center justify-center w-8 h-8 
                                                {{ $i < 3 ? 'bg-amber-500/20 border border-amber-500/30 text-amber-400' : 'bg-orange-500/20 border border-orange-500/30 text-orange-400' }} 
                                                rounded-xl font-bold">
                                                {{ $i + 1 }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="flex items-center">
                                                @if($p['user'] ?? null)
                                                    <x-user-link :user="$p['user']" class="font-medium hover:underline" />
                                                    <span class="text-zinc-500 text-sm ml-2">({{ $p['name'] }})</span>
                                                @else
                                                    <span class="text-white font-medium">{{ $p['name'] ?? 'Unknown' }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 text-center text-orange-400 font-medium">{{ number_format($p['kills']) }}</td>
                                        <td class="py-4 px-4 text-center text-red-400 font-medium">{{ number_format($p['deaths'] ?? 0) }}</td>
                                        <td class="py-4 px-4 text-center">
                                            <span class="font-mono font-medium px-2 py-1 rounded
                                                {{ $p['kd'] >= 2 ? 'bg-orange-500/20 text-orange-300' : 
                                                   ($p['kd'] >= 1 ? 'bg-amber-500/20 text-amber-300' : 'bg-red-500/20 text-red-300') }}">
                                                {{ number_format($p['kd'], 2) }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-4 text-center text-zinc-300 font-medium">{{ number_format(($p['headshots'] ?? 0) / max(1, $p['kills']) * 100, 1) }}%</td>
                                        <td class="py-4 px-4 text-center">
                                            <div class="w-full bg-zinc-800 h-2 rounded-full overflow-hidden">
                                                <div class="bg-orange-500 h-full" style="width: {{ number_format(min(100, ($p['accuracy'] ?? 35)), 0) }}%"></div>
                                            </div>
                                            <div class="mt-1 text-xs text-zinc-500">{{ number_format(($p['accuracy'] ?? 35), 1) }}%</div>
                                        </td>
                                        <td class="py-4 px-4 text-right text-zinc-300 font-medium">{{ gmdate('H\h i\m', $p['playtime_seconds'] ?? 0) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @else
                        <div class="text-center py-8">
                            <i class="material-icons text-zinc-600 text-4xl mb-3">leaderboard</i>
                            <p class="text-zinc-400">No player statistics available yet.</p>
                        </div>
                        @endif
                    </div>
                    
                    <!-- Weapons Stats Section -->
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-white mb-2 sm:mb-0">Most Used Weapons</h3>
                            <!-- Mobile filter control -->
                            <div class="flex items-center space-x-2 text-sm">
                                <button class="px-3 py-1.5 bg-orange-500 text-white rounded-lg">All Time</button>
                                <button class="px-3 py-1.5 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 rounded-lg">Last 30 Days</button>
                            </div>
                        </div>
                        
                        <!-- Top 3 weapons with detailed stats -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                            @foreach(array_slice($cs16TopWeapons, 0, 3) as $index => $weapon)
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-orange-500/50 transition-all relative">
                                <div class="absolute -top-2 -left-2 w-6 h-6 rounded-full bg-gradient-to-r 
                                    {{ $index == 0 ? 'from-yellow-400 to-yellow-600' : ($index == 1 ? 'from-gray-300 to-gray-500' : 'from-amber-700 to-amber-900') }} 
                                    flex items-center justify-center text-white text-xs font-bold shadow-lg">
                                    {{ $index + 1 }}
                                </div>
                                
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-white font-medium">{{ $weapon['name'] }}</h4>
                                    <div class="text-xs bg-orange-500/20 border border-orange-500/30 text-orange-300 px-2 py-1 rounded">
                                        {{ number_format($weapon['kills']) }} kills
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center">
                                        <span class="material-icons text-amber-400 text-sm mr-1">auto_awesome</span>
                                        <span class="text-amber-300 text-xs">{{ number_format($weapon['headshots']) }} HS</span>
                                    </div>
                                    <div class="text-xs text-zinc-400">{{ number_format($weapon['headshots'] / max(1, $weapon['kills']) * 100, 1) }}% HS ratio</div>
                                </div>
                                
                                <!-- Weapon icon -->
                                <div class="h-24 rounded flex items-center justify-center">
                                    @php
                                        // Debug the weapon data
                                        $weaponCode = strtolower($weapon['icon'] ?? '');
                                        $weaponName = strtolower($weapon['name'] ?? '');
                                        
                                        // Special cases for MP5 Navy and Desert Eagle
                                        if (strpos($weaponName, 'mp5') !== false || strpos($weaponName, 'navy') !== false) {
                                            $iconFile = 'mp5';
                                        } elseif (strpos($weaponName, 'desert') !== false || strpos($weaponName, 'deagle') !== false || $weaponName === 'desert eagle') {
                                            $iconFile = 'deagle';
                                        } else {
                                            // General mapping for other weapons
                                            $iconMapping = [
                                                'ak-47' => 'ak-47',
                                                'm4a1' => 'm4',
                                                'awp' => 'awp',
                                                'deagle' => 'deagle',
                                                'desert eagle' => 'deagle',
                                                'usp' => 'usp',
                                                'mp5 navy' => 'mp5',
                                                'mp5navy' => 'mp5',
                                                'mp5' => 'mp5',
                                                'glock' => 'glock',
                                                'glock18' => 'glock',
                                                'famas' => 'famas',
                                                'galil' => 'galil',
                                                'scout' => 'scout',
                                                'p90' => 'p90',
                                                'aug' => 'aug',
                                                'sg552' => 'sg552',
                                                'sg550' => 'sg550',
                                                'xm1014' => 'xm1014',
                                                'm3' => 'm3',
                                                'mac10' => 'mac10',
                                                'tmp' => 'tmp',
                                                'p228' => 'p228',
                                                'fiveseven' => 'fiveseven',
                                                'five-seven' => 'fiveseven',
                                                'elite' => 'elite',
                                                'elites' => 'elite',
                                                'dualelites' => 'elite',
                                                'knife' => 'knife',
                                                'grenade' => 'hegrenade',
                                                'hegrenade' => 'hegrenade',
                                                'flashbang' => 'flashbang',
                                                'smokegrenade' => 'smokegrenade',
                                            ];
                                            $iconFile = $iconMapping[$weaponCode] ?? $iconMapping[$weaponName] ?? null;
                                        }
                                    @endphp
                                    @if($iconFile && file_exists(public_path("images/games/weapons/{$iconFile}.webp")))
                                        <img src="{{ asset("images/games/weapons/{$iconFile}.webp") }}" alt="{{ $weapon['name'] }}" class="h-24 w-auto">
                                    @else
                                        <span class="text-zinc-400">{{ $weapon['name'] }}</span>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                        
                        <!-- Additional weapons (4-6) in compact format -->
                        @if(count($cs16TopWeapons) > 3)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @foreach(array_slice($cs16TopWeapons, 3, 3) as $weaponIndex => $weapon)
                                <div class="bg-zinc-800/30 border border-zinc-700/50 rounded-lg p-3">
                                    <div class="flex items-center gap-3">
                                        @php
                                            // Debug the weapon data
                                            $weaponCode = strtolower($weapon['icon'] ?? '');
                                            $weaponName = strtolower($weapon['name'] ?? '');
                                            
                                            // Special cases for MP5 Navy and Desert Eagle
                                            if (strpos($weaponName, 'mp5') !== false || strpos($weaponName, 'navy') !== false) {
                                                $iconFile = 'mp5';
                                            } elseif (strpos($weaponName, 'desert') !== false || strpos($weaponName, 'deagle') !== false || $weaponName === 'desert eagle') {
                                                $iconFile = 'deagle';
                                            } else {
                                                // General mapping for other weapons
                                                $iconMapping = [
                                                    'ak-47' => 'ak-47',
                                                    'm4a1' => 'm4',
                                                    'awp' => 'awp',
                                                    'deagle' => 'deagle',
                                                    'desert eagle' => 'deagle',
                                                    'usp' => 'usp',
                                                    'mp5 navy' => 'mp5',
                                                    'mp5navy' => 'mp5',
                                                    'mp5' => 'mp5',
                                                    'glock' => 'glock',
                                                    'glock18' => 'glock',
                                                    'famas' => 'famas',
                                                    'galil' => 'galil',
                                                    'scout' => 'scout',
                                                    'p90' => 'p90',
                                                    'aug' => 'aug',
                                                    'sg552' => 'sg552',
                                                    'sg550' => 'sg550',
                                                    'xm1014' => 'xm1014',
                                                    'm3' => 'm3',
                                                    'mac10' => 'mac10',
                                                    'tmp' => 'tmp',
                                                    'p228' => 'p228',
                                                    'fiveseven' => 'fiveseven',
                                                    'five-seven' => 'fiveseven',
                                                    'elite' => 'elite',
                                                    'elites' => 'elite',
                                                    'dualelites' => 'elite',
                                                    'knife' => 'knife',
                                                    'grenade' => 'hegrenade',
                                                    'hegrenade' => 'hegrenade',
                                                    'flashbang' => 'flashbang',
                                                    'smokegrenade' => 'smokegrenade',
                                                ];
                                                $iconFile = $iconMapping[$weaponCode] ?? $iconMapping[$weaponName] ?? null;
                                            }
                                            
                                            $actualIndex = $weaponIndex + 4; // This will be 4, 5, 6
                                        @endphp
                                        <div class="w-8 h-8 flex-shrink-0 flex items-center justify-center">
                                            @if($iconFile && file_exists(public_path("images/games/weapons/{$iconFile}.webp")))
                                                <img src="{{ asset("images/games/weapons/{$iconFile}.webp") }}" alt="{{ $weapon['name'] }}" class="h-8 w-auto">
                                            @else
                                                <span class="material-icons text-zinc-400">view_in_ar</span>
                                            @endif
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-white text-sm truncate">{{ $weapon['name'] }}</div>
                                            <div class="flex items-center text-xs gap-2">
                                                <span class="text-orange-400">{{ number_format($weapon['kills']) }} kills</span>
                                                <span class="text-amber-400">{{ number_format($weapon['headshots'] / max(1, $weapon['kills']) * 100, 1) }}% HS</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @endif
                        
                        <!-- Desktop Weapon Table -->
                        <div class="mt-6 hidden lg:block overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-zinc-800">
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium text-sm">Rank</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium text-sm">Weapon</th>
                                        <th class="text-center py-3 px-4 text-zinc-400 font-medium text-sm">Kills</th>
                                        <th class="text-center py-3 px-4 text-zinc-400 font-medium text-sm">Headshots</th>
                                        <th class="text-right py-3 px-4 text-zinc-400 font-medium text-sm">HS %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cs16TopWeapons as $index => $weapon)
                                    <tr class="border-b border-zinc-800/50 hover:bg-zinc-800/30 transition-colors">
                                        <td class="py-3 px-4">
                                            @if($index < 3)
                                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full 
                                                    {{ $index == 0 ? 'bg-yellow-500/20 border border-yellow-500/30 text-yellow-300' : 
                                                      ($index == 1 ? 'bg-gray-500/20 border border-gray-500/30 text-gray-300' : 
                                                      'bg-amber-700/20 border border-amber-700/30 text-amber-400') }} font-bold">
                                                    {{ $index + 1 }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center justify-center w-6 h-6 bg-zinc-800 border border-zinc-700 rounded-full text-zinc-400 font-medium">
                                                    {{ $index + 1 }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-white">{{ $weapon['name'] }}</td>
                                        <td class="py-3 px-4 text-center text-orange-400">{{ number_format($weapon['kills']) }}</td>
                                        <td class="py-3 px-4 text-center text-amber-400">{{ number_format($weapon['headshots']) }}</td>
                                        <td class="py-3 px-4 text-right text-zinc-300">{{ number_format($weapon['headshots'] / max(1, $weapon['kills']) * 100, 1) }}%</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                    
                    @if($server->game_type === 'minecraft')
                    <!-- Minecraft Server Analytics Dashboard -->
                    
                    <!-- Server Analytics Cards -->
                    @if(!empty($planCards))
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        @foreach($planCards as $card)
                        <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-4 hover:border-{{ $card['color'] }}-500/30 transition-all">
                            <div class="flex items-center justify-between mb-2">
                                <span class="material-icons text-{{ $card['color'] }}-400 text-lg">{{ $card['icon'] }}</span>
                                <div class="w-2 h-2 bg-{{ $card['color'] }}-400 rounded-full animate-pulse"></div>
                            </div>
                            <h3 class="text-white font-semibold text-lg">{{ $card['value'] }}</h3>
                            <p class="text-zinc-400 text-sm">{{ $card['title'] }}</p>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <!-- Current World Info -->
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-orange-400 mr-2">explore</span>
                            Current World
                        </h3>
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center">
                                    <span class="material-icons text-blue-400 text-2xl mr-3">public</span>
                                    <div>
                                        <h4 class="text-white font-medium text-lg">{{ $live['map'] ?? 'world' }}</h4>
                                        <p class="text-zinc-400 text-sm">Minecraft World</p>
                                    </div>
                                </div>
                                <div class="text-orange-400 font-medium">
                                    <span class="material-icons text-sm mr-1">people</span>
                                    {{ $live['players'] ?? 0 }}/{{ $live['max_players'] ?? 0 }} players
                                </div>
                            </div>
                            
                            @if(!empty($live['players_list']))
                            <div class="border-t border-zinc-700 pt-4">
                                <h5 class="text-white text-sm font-medium mb-3">Online Players</h5>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($live['players_list'] as $player)
                                    <span class="bg-orange-900/30 border border-orange-600/30 text-orange-300 px-3 py-1 rounded-full text-sm">
                                        {{ $player['name'] }}
                                    </span>
                                    @endforeach
                                </div>
                            </div>
                            @else
                            <div class="border-t border-zinc-700 pt-4">
                                <p class="text-zinc-500 text-sm">No players currently online</p>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Plan Analytics Section -->
                    @if(!empty($planData['top_players']))
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-amber-400 mr-2">leaderboard</span>
                            Top Players
                        </h3>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-zinc-800">
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">#</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Player</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Rank</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Playtime</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Sessions</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Join Version</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Last Seen</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($planData['top_players'] as $index => $player)
                                    <tr class="border-b border-zinc-800/50 hover:bg-zinc-800/30 transition-colors">
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center justify-center w-8 h-8 bg-amber-500/20 border border-amber-500/30 rounded-xl text-amber-400 font-bold text-sm">
                                                {{ $index + 1 }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center">
                                                @if(!empty($player['avatar']))
                                                <img src="{{ $player['avatar'] }}" alt="{{ $player['name'] }}" class="w-8 h-8 rounded-lg mr-3">
                                                @else
                                                <div class="w-8 h-8 bg-zinc-700 rounded-lg mr-3 flex items-center justify-center">
                                                    <span class="material-icons text-zinc-400 text-sm">person</span>
                                                </div>
                                                @endif
                                                <span class="text-white font-medium">{{ $player['name'] }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            @php
                                                $primaryGroup = $player['primary_group'] ?? 'default';
                                                $groupColors = [
                                                    'default' => 'bg-zinc-500/20 border-zinc-500/30 text-zinc-300',
                                                    'member' => 'bg-blue-500/20 border-blue-500/30 text-blue-300',
                                                    'vip' => 'bg-purple-500/20 border-purple-500/30 text-purple-300',
                                                    'moderator' => 'bg-green-500/20 border-green-500/30 text-green-300',
                                                    'admin' => 'bg-red-500/20 border-red-500/30 text-red-300',
                                                    'owner' => 'bg-yellow-500/20 border-yellow-500/30 text-yellow-300'
                                                ];
                                                $groupStyle = $groupColors[strtolower($primaryGroup)] ?? 'bg-orange-500/20 border-orange-500/30 text-orange-300';
                                            @endphp
                                            <span class="px-2 py-1 border rounded-md text-xs font-medium {{ $groupStyle }}">
                                                {{ ucfirst($primaryGroup) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-orange-400 font-medium">{{ $player['playtime'] }}</td>
                                        <td class="py-3 px-4 text-zinc-300">{{ $player['session_count'] ?? 0 }}</td>
                                        <td class="py-3 px-4 text-blue-300 text-sm">{{ $player['join_version'] ?? 'Unknown' }}</td>
                                        <td class="py-3 px-4 text-zinc-400 text-sm">{{ $player['last_seen']?->diffForHumans() ?? 'Unknown' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    <!-- Player Activity Chart -->
                    @if(!empty($planData['activity_chart']))
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-blue-400 mr-2">trending_up</span>
                            Activity Overview (30 Days)
                        </h3>
                        <div class="h-32 flex items-end justify-between bg-zinc-800/50 rounded-lg p-4 gap-1">
                            @foreach($planData['activity_chart'] as $day)
                            <div class="flex-1 bg-gradient-to-t from-orange-500 to-orange-400 rounded-t hover:from-orange-400 hover:to-orange-300 transition-colors"
                                 style="height: {{ max(4, ($day['players'] / max(1, collect($planData['activity_chart'])->max('players'))) * 100) }}%"
                                 title="{{ $day['date'] }}: {{ $day['players'] }} players">
                            </div>
                            @endforeach
                        </div>
                        <div class="flex justify-between text-xs text-zinc-400 mt-2">
                            <span>{{ collect($planData['activity_chart'])->first()['date'] ?? '' }}</span>
                            <span>{{ collect($planData['activity_chart'])->last()['date'] ?? '' }}</span>
                        </div>
                    </div>
                    @endif

                    <!-- Enhanced Player Analytics (Plan is configured) -->
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-orange-400 mr-2">analytics</span>
                            Server Performance & Statistics
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Server Status -->
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="material-icons text-orange-400">dns</span>
                                    <span class="text-orange-400 text-sm">Online</span>
                                </div>
                                <h4 class="text-white font-medium">Server Status</h4>
                                <p class="text-zinc-400 text-sm">Running Plan v5.6 build 2965</p>
                            </div>
                            
                            <!-- Database Stats -->
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="material-icons text-blue-400">storage</span>
                                    <span class="text-blue-400 text-sm">{{ $planData['overview']['total_players'] ?? 0 }}</span>
                                </div>
                                <h4 class="text-white font-medium">Registered Players</h4>
                                <p class="text-zinc-400 text-sm">In analytics database</p>
                            </div>
                            
                            <!-- Peak Activity -->
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="material-icons text-amber-400">trending_up</span>
                                    <span class="text-amber-400 text-sm">{{ $planData['overview']['peak_players'] ?? 0 }}</span>
                                </div>
                                <h4 class="text-white font-medium">Peak Players</h4>
                                <p class="text-zinc-400 text-sm">Maximum concurrent</p>
                            </div>
                        </div>
                    </div>

                    <!-- Server Performance Metrics -->
                    @if(!empty($planData['server_performance']))
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-purple-400 mr-2">speed</span>
                            Live Performance Metrics
                        </h3>
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                <div class="text-2xl font-bold {{ $planData['server_performance']['tps'] >= 19 ? 'text-orange-400' : ($planData['server_performance']['tps'] >= 15 ? 'text-amber-400' : 'text-red-400') }}">
                                    {{ $planData['server_performance']['tps'] }}
                                </div>
                                <div class="text-zinc-400 text-sm">TPS</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                <div class="text-2xl font-bold text-blue-400">{{ $planData['server_performance']['cpu_usage'] }}%</div>
                                <div class="text-zinc-400 text-sm">CPU Usage</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                <div class="text-2xl font-bold text-purple-400">{{ $planData['server_performance']['ram_usage'] }}</div>
                                <div class="text-zinc-400 text-sm">RAM Usage</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                <div class="text-2xl font-bold text-amber-400">{{ $planData['server_performance']['entities'] }}</div>
                                <div class="text-zinc-400 text-sm">Entities</div>
                            </div>
                        </div>
                        <div class="text-center mt-4">
                            <p class="text-zinc-500 text-sm">Last updated: {{ $planData['server_performance']['last_updated'] }}</p>
                        </div>
                    </div>
                    @endif

                    <!-- Playtime Leaderboard -->
                    @if(!empty($planData['playtime_leaderboard']))
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-amber-400 mr-2">emoji_events</span>
                            Playtime Leaderboard
                        </h3>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-zinc-800">
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">#</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Player</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Total Playtime</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Sessions</th>
                                        <th class="text-left py-3 px-4 text-zinc-400 font-medium">Last Seen</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($planData['playtime_leaderboard'] as $player)
                                    <tr class="border-b border-zinc-800/50 hover:bg-zinc-800/30 transition-colors">
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center justify-center w-8 h-8 {{ $player['rank'] <= 3 ? 'bg-amber-500/20 border border-amber-500/30 text-amber-400' : 'bg-zinc-700/50 border border-zinc-600/30 text-zinc-400' }} rounded-xl font-bold text-sm">
                                                {{ $player['rank'] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 bg-zinc-700 rounded-lg mr-3 flex items-center justify-center">
                                                    <span class="material-icons text-zinc-400 text-sm">person</span>
                                                </div>
                                                <span class="text-white font-medium">{{ $player['name'] }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-orange-400 font-medium">{{ $player['total_playtime'] }}</td>
                                        <td class="py-3 px-4 text-zinc-300">{{ number_format($player['session_count']) }}</td>
                                        <td class="py-3 px-4 text-zinc-400 text-sm">{{ $player['last_seen'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    <!-- Player Extension Data Summary -->
                    @if(!empty($planData['top_players']) && count($planData['top_players']) > 0)
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-cyan-400 mr-2">analytics</span>
                            Detailed Player Statistics
                        </h3>
                        @php $topPlayer = $planData['top_players'][0]; @endphp
                        @if(!empty($topPlayer['extension_data']))
                            <div class="mb-4">
                                <h4 class="text-white font-medium mb-3">{{ $topPlayer['name'] }} - Extended Stats</h4>
                                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                                    @foreach($topPlayer['extension_data'] as $key => $data)
                                        @if($data['value'] !== null && $data['value'] !== '' && $data['value'] !== 'None' && $data['value'] !== '-')
                                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                            <div class="text-zinc-400 text-xs mb-1">{{ $data['display_name'] }}</div>
                                            <div class="text-white font-medium">
                                                @if($key === 'balance')
                                                    ${{ number_format($data['value'], 2) }}
                                                @elseif($key === 'getClaimBlocks')
                                                    {{ number_format($data['value']) }} blocks
                                                @elseif($key === 'getHomeCount')
                                                    {{ $data['value'] }} homes
                                                @elseif(is_bool($data['value']))
                                                    {{ $data['value'] ? 'Yes' : 'No' }}
                                                @elseif(is_numeric($data['value']))
                                                    {{ number_format($data['value']) }}
                                                @else
                                                    {{ $data['value'] }}
                                                @endif
                                            </div>
                                        </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                    @endif

                    <!-- Recent Activity -->
                    @if(!empty($planData['recent_activity']))
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">
                            <span class="material-icons text-green-400 mr-2">history</span>
                            Recent Activity
                        </h3>
                        <div class="space-y-3">
                            @foreach($planData['recent_activity'] as $activity)
                            <div class="flex items-center justify-between p-3 bg-zinc-800/50 border border-zinc-700 rounded-xl">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-zinc-700 rounded-lg mr-3 flex items-center justify-center">
                                        <span class="material-icons text-zinc-400">person</span>
                                    </div>
                                    <div>
                                        <div class="text-white font-medium">{{ $activity['name'] }}</div>
                                        <div class="text-zinc-400 text-sm">
                                            {{ $activity['is_online'] ? 'Currently online' : 'Joined ' . $activity['joined_at'] . ', left ' . $activity['left_at'] }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-orange-400 font-medium">{{ $activity['duration'] }}</div>
                                    <div class="text-zinc-500 text-sm">Session time</div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @else
                    <!-- Maps Section (for non-Minecraft servers) -->
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6">
                        <h3 class="text-lg font-semibold text-white mb-4">Most Played Maps</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            @foreach($topMaps as $map)
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl overflow-hidden hover:border-orange-500/50 transition-all">
                                <!-- Map image would go here -->
                                <div class="h-24 bg-zinc-700/50 flex items-center justify-center">
                                    <span class="text-zinc-400">[{{ $map['image'] }} image]</span>
                                </div>
                                
                                <div class="p-4">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-white font-medium text-sm sm:text-base">{{ $map['name'] }}</h4>
                                        <div class="text-xs bg-zinc-700 px-2 py-1 rounded text-zinc-300">
                                            {{ number_format($map['rounds']) }} rounds
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3 w-full bg-zinc-700 h-2 rounded-full overflow-hidden">
                                        <div class="bg-orange-500 h-full" style="width: {{ ($map['rounds'] / 5000) * 100 }}%"></div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @endif
                        
                        <!-- Mobile More Maps List -->
                        <div class="mt-4 block md:hidden">
                            <button class="w-full py-2 border border-zinc-700 rounded-lg text-zinc-400 hover:text-white hover:bg-zinc-800/30 transition-colors text-center text-sm">
                                <span class="material-icons !text-sm align-middle mr-1">add</span>Show More Maps
                            </button>
                        </div>
                    </div>
                    @endif
                    
                    @if($server->game_type === 'cs2' && !empty($cs2TopPlayers))
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-zinc-800">
                                        <th class="text-left py-4 px-6 text-zinc-400 font-medium">#</th>
                                        <th class="text-left py-4 px-6 text-zinc-400 font-medium">Player</th>
                                        <th class="text-left py-4 px-6 text-zinc-400 font-medium">Kills</th>
                                        <th class="text-left py-4 px-6 text-zinc-400 font-medium">K/D</th>
                                        <th class="text-left py-4 px-6 text-zinc-400 font-medium">Playtime</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cs2TopPlayers as $i => $p)
                                        <tr class="border-b border-zinc-800/50 hover:bg-zinc-800/30 transition-colors">
                                            <td class="py-4 px-6">
                                                <span class="inline-flex items-center justify-center w-8 h-8 bg-orange-500/20 border border-orange-500/30 rounded-xl text-orange-400 font-bold">
                                                    {{ $i + 1 }}
                                                </span>
                                            </td>
                                            <td class="py-4 px-6">
                                                <div class="flex items-center">
                                                    @if($p['user'] ?? null)
                                                        <x-user-link :user="$p['user']" class="font-medium hover:underline" />
                                                        <span class="text-zinc-500 text-sm ml-2">({{ $p['name'] }})</span>
                                                    @else
                                                        <span class="text-white font-medium">{{ $p['name'] ?? 'Unknown' }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-4 px-6 text-orange-400 font-medium">{{ $p['kills'] }}</td>
                                            <td class="py-4 px-6 text-orange-400 font-medium">{{ number_format($p['kd'], 2) }}</td>
                                            <td class="py-4 px-6 text-zinc-300 font-medium">{{ gmdate('H\h i\m', $p['playtime_seconds'] ?? 0) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                <span class="material-icons text-zinc-600 text-2xl">military_tech</span>
                            </div>
                            <p class="text-zinc-400">No player statistics available yet</p>
                        </div>
                    @endif
                </div>

                <!-- Activity Tab (Recent Activity, Stats, Rules, Actions) -->

                <!-- Activity Tab (Recent Activity, Stats, Rules, Actions) -->
                <div x-show="tab==='activity'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-6">Activity & Info</h2>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Recent Activity -->
                        <div class="lg:col-span-2">
                            <div class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-white flex items-center"><span class="material-icons text-blue-400 mr-2">schedule</span>Recent Activity</h3>
                                </div>
                                <div class="space-y-3">
                                    @forelse(($recentActivity ?? []) as $activity)
                                        <div class="flex items-center bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-zinc-600 transition-colors">
                                            <div class="w-10 h-10 bg-orange-500/20 border border-orange-500/30 rounded-xl flex items-center justify-center mr-4">
                                                <span class="material-icons text-orange-400">chat</span>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-zinc-300 font-medium">{{ $activity['message'] }}</p>
                                                <p class="text-zinc-500 text-sm">{{ $activity['time'] }}</p>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-center py-8 text-zinc-400">No recent activity</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                            <!-- Checks History -->
                            <div class="mt-6 bg-zinc-900/60 border border-zinc-800 rounded-xl p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold text-white flex items-center"><span class="material-icons text-zinc-400 mr-2">history</span>Checks History</h3>
                                    <span class="text-zinc-500 text-xs">Last {{ min(($server->stats->count() ?? 0), 24) }} checks</span>
                                </div>
                                <div class="space-y-2 max-h-72 overflow-y-auto pr-2">
                                    @forelse(($server->stats ?? collect()) as $s)
                                        <div class="flex items-center justify-between text-sm bg-zinc-800/50 border border-zinc-700 rounded-lg px-3 py-2">
                                            <div class="flex items-center gap-3">
                                                <span class="inline-flex w-2 h-2 rounded-full {{ $s->is_online ? 'bg-orange-400' : 'bg-red-400' }}"></span>
                                                <span class="text-zinc-300">{{ $s->queried_at->diffForHumans() }}</span>
                                            </div>
                                            <div class="text-zinc-400">
                                                {{ $s->players }}/{{ $s->max_players }}
                                                @if($s->map)
                                                    <span class="ml-2 text-zinc-500">• {{ $s->map }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-zinc-500 text-sm">No history yet</div>
                                    @endforelse
                                </div>
                            </div>


                        <!-- Right Column: Quick Stats, Rules, Actions -->
                        <div class="space-y-6">
                            <!-- Quick Stats -->
                            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                                <h3 class="text-white font-semibold mb-4">Quick Stats</h3>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="text-zinc-400">Uptime (last 24 checks)</span>
                                        <span class="text-orange-400">{{ number_format($uptime ?? 0, 1) }}%</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-zinc-400">Peak Players (last 24 checks)</span>
                                        <span class="text-white">{{ $peakPlayers ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Server Rules -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                                <h3 class="text-white font-semibold mb-4 flex items-center"><span class="material-icons text-red-400 mr-2">gavel</span>Server Rules</h3>
                                <div class="space-y-3">
                                    <div class="flex items-start gap-3 p-3 bg-zinc-800/50 border border-zinc-700 rounded-xl">
                                        <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded-lg flex items-center justify-center mt-0.5">
                                            <span class="material-icons text-orange-400 text-xs">check</span>
                                        </div>
                                        <span class="text-zinc-300 font-medium">No cheating or exploiting</span>
                                    </div>
                                    <div class="flex items-start gap-3 p-3 bg-zinc-800/50 border border-zinc-700 rounded-xl">
                                        <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded-lg flex items-center justify-center mt-0.5">
                                            <span class="material-icons text-orange-400 text-xs">check</span>
                                        </div>
                                        <span class="text-zinc-300 font-medium">Respect other players</span>
                                    </div>
                                    <div class="flex items-start gap-3 p-3 bg-zinc-800/50 border border-zinc-700 rounded-xl">
                                        <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded-lg flex items-center justify-center mt-0.5">
                                            <span class="material-icons text-orange-400 text-xs">check</span>
                                        </div>
                                        <span class="text-zinc-300 font-medium">No spam or advertising</span>
                                    </div>
                                    <div class="flex items-start gap-3 p-3 bg-zinc-800/50 border border-zinc-700 rounded-xl">
                                        <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded-lg flex items-center justify-center mt-0.5">
                                            <span class="material-icons text-orange-400 text-xs">check</span>
                                        </div>
                                        <span class="text-zinc-300 font-medium">Follow admin instructions</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                                <h3 class="text-white font-semibold mb-4 flex items-center"><span class="material-icons text-purple-400 mr-2">sports_esports</span>Actions</h3>
                                <div class="space-y-3">
                                    @if($server->connect_url)
                                        <a href="{{ $server->connect_url }}" class="w-full inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                                            <span class="material-icons mr-2">play_arrow</span>Connect to Server
                                        </a>
                                    @endif
                                    <a href="{{ route('servers.index') }}" class="w-full inline-flex items-center justify-center px-6 py-3 border border-zinc-700 text-zinc-300 hover:bg-zinc-800/50 hover:border-zinc-600 rounded-xl font-medium transition-all duration-200">
                                        <span class="material-icons mr-2">arrow_back</span>Back to Servers
                                    </a>
                                    @auth
                                        @if(auth()->user()->hasRole('Admin'))
                                            <a href="{{ route('servers.edit', $server) }}" class="w-full inline-flex items-center justify-center px-6 py-3 border border-blue-700 text-blue-400 hover:bg-blue-500/10 hover:border-blue-600 rounded-xl font-medium transition-all duration-200">
                                                <span class="material-icons mr-2">edit</span>Edit Server
                                            </a>
                                        @endif
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Link Account Tab (Minecraft Only) -->
                @if($server->game_type === 'minecraft')
                <div x-show="tab==='link-account'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-6">
                        <span class="material-icons text-orange-400 mr-3 align-middle">link</span>
                        Link Your Minecraft Account
                    </h2>
                    
                    @auth
                        @if(auth()->user()->minecraft_uuid)
                            <!-- Already Linked -->
                            <div class="bg-orange-900/20 border border-orange-600/30 rounded-xl p-6 mb-6">
                                <div class="flex items-start">
                                    <span class="material-icons text-orange-400 mr-3 mt-1">check_circle</span>
                                    <div>
                                        <h3 class="text-white font-semibold mb-2">Account Successfully Linked!</h3>
                                        <p class="text-orange-200 mb-4">Your Minecraft account is connected to your website profile.</p>
                                        <div class="bg-zinc-900/50 rounded-lg p-4 text-sm text-zinc-300">
                                            <p><strong>Minecraft UUID:</strong> {{ auth()->user()->minecraft_uuid }}</p>
                                            @if(auth()->user()->minecraft_username)
                                                <p><strong>Minecraft Username:</strong> {{ auth()->user()->minecraft_username }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <!-- Not Linked Yet -->
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                                <!-- Benefits -->
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                                    <h3 class="text-white font-semibold mb-4">
                                        <span class="material-icons text-purple-400 mr-2 align-middle">star</span>
                                        Benefits of Linking
                                    </h3>
                                    <div class="space-y-3">
                                        <div class="flex items-start gap-3">
                                            <span class="material-icons text-orange-400 text-sm mt-1">check</span>
                                            <span class="text-zinc-300">View your detailed playtime statistics</span>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="material-icons text-orange-400 text-sm mt-1">check</span>
                                            <span class="text-zinc-300">Access Minecraft Connected achievement badge</span>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="material-icons text-orange-400 text-sm mt-1">check</span>
                                            <span class="text-zinc-300">Sync your in-game progress with website profile</span>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="material-icons text-orange-400 text-sm mt-1">check</span>
                                            <span class="text-zinc-300">Enhanced forum integration and recognition</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- How to Link -->
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                                    <h3 class="text-white font-semibold mb-4">
                                        <span class="material-icons text-blue-400 mr-2 align-middle">help</span>
                                        How to Link Your Account
                                    </h3>
                                    <div class="space-y-4">
                                        <div class="flex items-start gap-3">
                                            <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded-full flex items-center justify-center mt-0.5">
                                                <span class="text-orange-400 text-xs font-bold">1</span>
                                            </div>
                                            <div>
                                                <p class="text-zinc-300 font-medium">Join the Minecraft server</p>
                                                <p class="text-zinc-400 text-sm">Connect to {{ $server->ip }}:{{ $server->port }}</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded-full flex items-center justify-center mt-0.5">
                                                <span class="text-orange-400 text-xs font-bold">2</span>
                                            </div>
                                            <div>
                                                <p class="text-zinc-300 font-medium">Get your Minecraft UUID</p>
                                                <p class="text-zinc-400 text-sm">Visit <span class="font-mono bg-zinc-900/50 px-1 rounded">namemc.com</span> or check the Plan web interface for your UUID</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded-full flex items-center justify-center mt-0.5">
                                                <span class="text-orange-400 text-xs font-bold">3</span>
                                            </div>
                                            <div>
                                                <p class="text-zinc-300 font-medium">Click "Verify Account" below</p>
                                                <p class="text-zinc-400 text-sm">Enter your UUID and we'll automatically link your account!</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- UUID Lookup Helper -->
                            <div class="bg-purple-900/20 border border-purple-600/30 rounded-xl p-6 mb-6">
                                <h3 class="text-white font-semibold mb-4">
                                    <span class="material-icons text-purple-400 mr-2 align-middle">search</span>
                                    Find Your Minecraft UUID
                                </h3>
                                <p class="text-purple-200 text-sm mb-4">Enter your Minecraft username to find your UUID:</p>
                                
                                <div class="flex gap-3">
                                    <input type="text" id="minecraft-username-lookup" placeholder="Enter Minecraft username..." 
                                           class="flex-1 px-4 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:border-purple-500 focus:outline-none">
                                    <button onclick="lookupMinecraftUUID()" class="px-4 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-lg font-medium transition-all">
                                        <span class="material-icons mr-1 align-middle">search</span>
                                        Lookup
                                    </button>
                                </div>
                                
                                <div id="uuid-lookup-result" class="mt-4 hidden">
                                    <!-- Results will be displayed here -->
                                </div>
                            </div>

                            <!-- Manual Link Button -->
                            <div class="bg-amber-900/20 border border-amber-600/30 rounded-xl p-6">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-white font-semibold mb-2">Link Your Account</h3>
                                        <p class="text-amber-200 text-sm">Click below to automatically link or manually enter your UUID.</p>
                                    </div>
                                    <button onclick="linkMinecraftAccount()" class="px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-medium transition-all">
                                        <span class="material-icons mr-2 align-middle">link</span>
                                        Link Account
                                    </button>
                                </div>
                            </div>
                        @endif
                    @else
                        <!-- Not Logged In -->
                        <div class="bg-blue-900/20 border border-blue-600/30 rounded-xl p-6 text-center">
                            <span class="material-icons text-blue-400 text-3xl mb-4 block">login</span>
                            <h3 class="text-white font-semibold mb-2">Login Required</h3>
                            <p class="text-blue-200 mb-6">You need to be logged in to link your Minecraft account.</p>
                            <div class="flex gap-4 justify-center">
                                <a href="{{ route('login') }}" class="px-6 py-3 bg-blue-500 hover:bg-blue-600 text-white rounded-xl font-medium transition-all">
                                    <span class="material-icons mr-2 align-middle">login</span>
                                    Login
                                </a>
                                <a href="{{ route('register') }}" class="px-6 py-3 border border-blue-600 text-blue-400 hover:bg-blue-500/10 rounded-xl font-medium transition-all">
                                    <span class="material-icons mr-2 align-middle">person_add</span>
                                    Register
                                </a>
                            </div>
                        </div>
                    @endauth
                </div>
                @endif

            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mt-8">






            <!-- Sidebar -->
            <div class="space-y-6">


                @if(!empty($cs2Bans))
                <!-- CS2 Ban List -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <h3 class="text-white font-semibold mb-4">Current Bans</h3>
                    <div class="space-y-3">
                        @foreach($cs2Bans as $ban)
                            <div class="text-sm">
                                <div class="flex justify-between">
                                    <div>
                                        @if($ban['user'] ?? null)
                                            <x-user-link :user="$ban['user']" class="font-medium hover:underline" />
                                        @else
                                            <span class="text-white">{{ $ban['steam_id'] }}</span>
                                        @endif
                                        <span class="text-zinc-500">— {{ $ban['reason'] ?? 'No reason' }}</span>
                                    </div>
                                    <div class="text-zinc-500">
                                        {{ $ban['expires_at'] ? ('Until ' . \Illuminate\Support\Carbon::parse($ban['expires_at'])->diffForHumans()) : 'Permanent' }}
                                    </div>
                                </div>
                                @if(!empty($ban['admin_name']))
                                    <div class="text-zinc-500 text-xs">By {{ $ban['admin_name'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                @if(!empty($cs2Staff))
                <!-- CS2 Server Staff -->
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-white flex items-center">
                            <span class="material-icons text-blue-400 mr-3">manage_accounts</span>Server Staff
                        </h3>
                    </div>

                    <div class="space-y-3">
                        @foreach($cs2Staff as $s)
                            <div class="flex items-center justify-between bg-zinc-800/50 border border-zinc-700 rounded-xl p-3 hover:border-zinc-600 transition-colors">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 bg-blue-500/20 border border-blue-500/30 rounded-lg flex items-center justify-center">
                                        <span class="material-icons text-blue-400 text-sm">security</span>
                                    </div>
                                    <div>
                                        @if($s['user'] ?? null)
                                            <x-user-link :user="$s['user']" class="font-medium hover:underline" />
                                            <div class="text-zinc-500 text-xs">{{ $s['name'] }}</div>
                                        @else
                                            <span class="text-white font-medium">{{ $s['name'] ?? $s['steam_id'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="px-2 py-1 bg-blue-500/20 border border-blue-500/30 text-blue-400 text-xs font-medium rounded-lg">{{ $s['role'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>
</div>

@push('scripts')
<!-- Load Chart.js with error handling -->
<script>
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const safeColor = (v) => /^(#[0-9a-fA-F]{3,8}|[a-z_]+)$/.test(String(v)) ? String(v).replace(/_/g, '') : '#ffffff';
    // Load Chart.js dynamically with error handling
    function loadChartJs() {
        return new Promise((resolve, reject) => {
            if (typeof Chart !== 'undefined') {
                resolve();
                return;
            }
            
            const script = document.createElement('script');
            script.type = 'module';
            script.src = @json(\Illuminate\Support\Facades\Vite::asset('resources/js/charts.js'));
            script.onload = () => resolve();
            script.onerror = () => reject(new Error('Failed to load Chart.js'));
            document.head.appendChild(script);
        });
    }
</script>

<script src="{{ asset('js/activity-graph-chartjs.js') }}"></script>
<script src="{{ asset('js/activity-graph-fallback.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Try to initialize graph after a delay to ensure DOM is fully ready
        setTimeout(() => {
            const container = document.getElementById('server-activity-graph');
            if (!container) return;
            
            // Prepare container with explicit dimensions
            container.style.height = '200px';
            container.style.display = 'block';
            
            // Log container dimensions for debugging
            console.log('Server activity graph container:', {
                width: container.offsetWidth || container.clientWidth,
                height: container.offsetHeight || container.clientHeight,
                visible: container.offsetParent !== null
            });
            
            // Try to load Chart.js and create the graph
            loadChartJs()
                .then(() => {
                    console.log('Chart.js loaded successfully');
                    createActivityGraph('server-activity-graph');
                })
                .catch(error => {
                    console.warn('Falling back to basic canvas graph:', error);
                    // Use fallback if Chart.js fails to load
                    if (window.activityGraphFallback) {
                        window.activityGraphFallback('server-activity-graph');
                    }
                });
                
            // Set a fallback timer in case both approaches fail
            setTimeout(() => {
                if (container.childElementCount === 0) {
                    console.warn('Graph still not rendered, attempting final fallback');
                    container.innerHTML = '<div style="text-align:center;padding:20px;color:#94a3b8;font-size:14px;">Activity data visualization unavailable</div>';
                }
            }, 2000);
        }, 800); // Increased timeout for better reliability
    });
</script>

@if($server->game_type === 'minecraft')
<script>
    // Check if user is authenticated
    const isAuthenticated = @auth true @else false @endauth;
    const userId = @auth {{ auth()->id() }} @else null @endauth;
    
    // Minecraft Account Linking Functions
    function linkMinecraftAccount() {
        // Check if user is authenticated first
        if (!isAuthenticated || !userId) {
            alert('Please log in to your account first before linking your Minecraft account.');
            window.location.href = '/login';
            return;
        }
        
        console.log('User authenticated, proceeding with link...');
        // Check linking status first
        console.log('Checking account status...');
        fetch('/api/minecraft/status', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
            .then(response => {
                console.log('Status response:', response.status, response.statusText);
                if (!response.ok) {
                    if (response.status === 401) {
                        throw new Error('Authentication failed. Please refresh the page and try again.');
                    }
                    throw new Error('Failed to check account status: ' + response.status + ' ' + response.statusText);
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }
                
                if (data.is_linked) {
                    alert('Your account is already linked!');
                    return;
                }
                
                if (!data.can_link) {
                    alert('Cannot link account: ' + data.link_reasons.join(', '));
                    return;
                }
                
                // Try auto-linking first
                fetch('/api/minecraft/auto-link', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.message) {
                        alert(data.message);
                        location.reload();
                    } else if (data.error) {
                        // Auto-link failed, show helper
                        alert('Auto-link failed: ' + data.error + '\n\nTip: Use the UUID lookup tool above to find your UUID, then try linking again.');
                        
                        // Still offer manual UUID input
                        const uuid = prompt('Enter your Minecraft UUID (use the lookup tool above to find it):');
                        if (uuid) {
                            manualLinkAccount(uuid);
                        }
                    }
                })
                .catch(error => {
                    console.error('Auto-link error:', error);
                    alert('Auto-link failed. Please use the UUID lookup tool to find your UUID, then enter it manually.');
                });
            })
            .catch(error => {
                console.error('Status check error:', error);
                alert(error.message || 'Failed to check account status. Please make sure you are logged in.');
            });
    }

    function manualLinkAccount(uuid) {
        fetch('/api/minecraft/link', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                minecraft_uuid: uuid
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.message) {
                alert(data.message);
                location.reload();
            } else {
                alert('Failed to link account: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Manual link error:', error);
            alert('Failed to link account');
        });
    }

    function unlinkMinecraftAccount() {
        if (!confirm('Are you sure you want to unlink your Minecraft account?')) {
            return;
        }

        fetch('/api/minecraft/unlink', {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.message) {
                alert(data.message);
                location.reload();
            } else {
                alert('Failed to unlink account: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Unlink error:', error);
            alert('Failed to unlink account');
        });
    }

    // UUID Lookup Function
    function lookupMinecraftUUID() {
        const username = document.getElementById('minecraft-username-lookup').value.trim();
        const resultDiv = document.getElementById('uuid-lookup-result');
        
        if (!username) {
            alert('Please enter a Minecraft username');
            return;
        }

        // Show loading
        resultDiv.innerHTML = '<div class="text-blue-400"><span class="material-icons animate-spin mr-2 align-middle">refresh</span>Looking up UUID...</div>';
        resultDiv.classList.remove('hidden');

        fetch('/api/minecraft/lookup-uuid', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ username: username })
        })
        .then(response => response.json())
        .then(data => {
            if (data.uuid) {
                resultDiv.innerHTML = `
                    <div class="bg-green-900/20 border border-green-600/30 rounded-lg p-4">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="text-green-400 font-semibold">UUID Found!</h4>
                                <p class="text-white mt-2"><strong>Username:</strong> ${esc(data.username)}</p>
                                <p class="text-white"><strong>UUID:</strong> <code class="bg-zinc-800 px-2 py-1 rounded text-green-300">${esc(data.uuid)}</code></p>
                                <p class="text-green-300 text-sm mt-1">Source: ${esc(data.source)}</p>
                                ${data.last_seen ? '<p class="text-zinc-400 text-sm">Last seen: ' + esc(data.last_seen) + '</p>' : ''}
                            </div>
                            <button onclick="quickLinkWithUUID(${esc(JSON.stringify(String(data.uuid)))})" class="px-3 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg text-sm font-medium transition-all">
                                <span class="material-icons mr-1 align-middle text-sm">link</span>
                                Link Now
                            </button>
                        </div>
                    </div>
                `;
            } else {
                resultDiv.innerHTML = `
                    <div class="bg-red-900/20 border border-red-600/30 rounded-lg p-4">
                        <h4 class="text-red-400 font-semibold">Player Not Found</h4>
                        <p class="text-red-300 mt-2">No player found with username "${esc(username)}".</p>
                        <p class="text-zinc-400 text-sm mt-2">Make sure you've joined the server at least once, or try a different username.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('UUID lookup error:', error);
            resultDiv.innerHTML = `
                <div class="bg-red-900/20 border border-red-600/30 rounded-lg p-4">
                    <h4 class="text-red-400 font-semibold">Lookup Failed</h4>
                    <p class="text-red-300 mt-2">Failed to lookup UUID. Please try again later.</p>
                </div>
            `;
        });
    }

    // Quick link with found UUID
    function quickLinkWithUUID(uuid) {
        manualLinkAccount(uuid);
    }
</script>
@endif

<!-- Player Statistics Modal -->
<div id="playerModal" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center p-2 sm:p-4 z-[99999999999999999999]" onclick="closePlayerModal(event)">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-4 sm:p-6 w-full max-w-7xl max-h-[95vh] sm:max-h-[90vh] overflow-y-auto z-[999]" onclick="event.stopPropagation()">
        <!-- Modal Header -->
        <div class="flex items-center justify-between mb-4 sm:mb-6">
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="w-12 h-12 sm:w-16 sm:h-16 bg-zinc-800 rounded-2xl flex items-center justify-center">
                    <span id="playerHead" class="material-icons text-zinc-400 text-xl sm:text-2xl">person</span>
                </div>
                <div>
                    <h2 id="playerName" class="text-xl sm:text-2xl font-bold text-white">Loading...</h2>
                    <div id="playerStatus" class="text-orange-400 font-medium text-sm sm:text-base">Online</div>
                </div>
            </div>
            <button onclick="closePlayerModal()" class="text-zinc-400 hover:text-white transition-colors p-1">
                <span class="material-icons text-xl sm:text-2xl">close</span>
            </button>
        </div>

        <div id="playerStatsContent" class="text-center py-8">
            <div class="animate-spin w-8 h-8 border-2 border-orange-500 border-t-transparent rounded-full mx-auto"></div>
            <p class="text-zinc-400 mt-4">Loading player statistics...</p>
        </div>
    </div>
</div>

<script>
async function openPlayerModal(uuid, playerName) {
    const modal = document.getElementById('playerModal');
    const nameEl = document.getElementById('playerName');
    const contentEl = document.getElementById('playerStatsContent');
    
    // Show modal and loading state
    modal.classList.remove('hidden');
    nameEl.textContent = playerName;
    
    try {
        const response = await fetch(`/api/plan/player/${uuid}`);
        if (!response.ok) {
            throw new Error('Failed to fetch player data');
        }
        
        const data = await response.json();
        displayPlayerStats(data);
    } catch (error) {
        console.error('Error fetching player stats:', error);
        contentEl.innerHTML = `
            <div class="text-center py-8">
                <span class="material-icons text-red-400 text-4xl mb-4">error</span>
                <p class="text-red-400">Failed to load player statistics</p>
                <p class="text-zinc-500 text-sm mt-2">Please try again later</p>
            </div>
        `;
    }
}

function displayPlayerStats(data) {
    const contentEl = document.getElementById('playerStatsContent');
    const statusEl = document.getElementById('playerStatus');
    
    // Update online status
    statusEl.textContent = data.session_stats?.activity_status === 'Active' ? 'Active' : 'Inactive';
    statusEl.className = data.session_stats?.activity_status === 'Active' ? 'text-orange-400 font-medium' : 'text-zinc-400 font-medium';
    
    // Function to parse Minecraft JSON colors
    function parseMinecraftJSON(jsonString) {
        try {
            const parsed = JSON.parse(jsonString);
            if (parsed.extra && Array.isArray(parsed.extra)) {
                return parsed.extra.map(part => {
                    const color = part.color || '#ffffff';
                    const text = part.text || '';
                    const bold = part.bold ? 'font-bold' : '';
                    return `<span class="${bold}" style="color: ${safeColor(color)}">${esc(text)}</span>`;
                }).join('');
            } else if (parsed.text) {
                const color = parsed.color || '#ffffff';
                return `<span style="color: ${safeColor(color)}">${esc(parsed.text)}</span>`;
            }
            return esc(jsonString);
        } catch (e) {
            return esc(jsonString);
        }
    }
    
    contentEl.innerHTML = `
        <!-- Player Basic Information -->
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6 mb-4 sm:mb-6">
            <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                <span class="material-icons text-blue-400 mr-2 text-lg sm:text-xl">person</span>
                Basic Information
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Player Name</div>
                    <div class="text-white font-medium text-sm sm:text-base">${esc(data.basic_info?.name || 'Unknown')}</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Registered</div>
                    <div class="text-white text-sm sm:text-base">${data.basic_info?.registered ? new Date(data.basic_info.registered).toLocaleDateString() : 'Unknown'}</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Times Kicked</div>
                    <div class="text-white font-bold text-sm sm:text-base">${esc(data.basic_info?.times_kicked || 0)}</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Operator Status</div>
                    <div class="text-white flex items-center text-sm sm:text-base">
                        <span class="material-icons text-sm mr-1 ${data.basic_info?.opped ? 'text-green-400' : 'text-red-400'}">${data.basic_info?.opped ? 'verified' : 'cancel'}</span>
                        ${data.basic_info?.opped ? 'Yes' : 'No'}
                    </div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Banned Status</div>
                    <div class="text-white flex items-center text-sm sm:text-base">
                        <span class="material-icons text-sm mr-1 ${data.basic_info?.banned ? 'text-red-400' : 'text-green-400'}">${data.basic_info?.banned ? 'block' : 'check_circle'}</span>
                        ${data.basic_info?.banned ? 'Banned' : 'Not Banned'}
                    </div>
                </div>
            </div>
        </div>

        <!-- Session & Activity Statistics -->
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6 mb-4 sm:mb-6">
            <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                <span class="material-icons text-orange-400 mr-2 text-lg sm:text-xl">schedule</span>
                Session & Activity Statistics
            </h4>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4">
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4 text-center">
                    <div class="text-orange-400 text-lg sm:text-2xl font-bold">${esc(data.session_stats?.total_playtime || '0s')}</div>
                    <div class="text-zinc-400 text-xs sm:text-sm">Total Playtime</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4 text-center">
                    <div class="text-blue-400 text-lg sm:text-2xl font-bold">${esc(data.session_stats?.total_active || '0s')}</div>
                    <div class="text-zinc-400 text-xs sm:text-sm">Active Time</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4 text-center">
                    <div class="text-yellow-400 text-lg sm:text-2xl font-bold">${esc(data.session_stats?.total_afk || '0s')}</div>
                    <div class="text-zinc-400 text-xs sm:text-sm">AFK Time</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4 text-center">
                    <div class="text-purple-400 text-lg sm:text-2xl font-bold">${esc(data.session_stats?.activity_index || 0)}</div>
                    <div class="text-zinc-400 text-xs sm:text-sm">Activity Index</div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Total Sessions</div>
                    <div class="text-white text-lg sm:text-xl font-bold">${esc(data.session_stats?.session_count || 0)}</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Longest Session</div>
                    <div class="text-white text-sm sm:text-lg font-medium">${esc(data.session_stats?.longest_session || '0s')}</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Session Median</div>
                    <div class="text-white text-sm sm:text-lg font-medium">${esc(data.session_stats?.median_session || '0s')}</div>
                </div>
            </div>
        </div>

        <!-- Combat Statistics -->
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6 mb-4 sm:mb-6">
            <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                <span class="material-icons text-red-400 mr-2 text-lg sm:text-xl">local_fire_department</span>
                Combat Statistics
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4 text-center">
                    <div class="text-red-400 text-lg sm:text-2xl font-bold">${esc(data.combat_stats?.player_kills || 0)}</div>
                    <div class="text-zinc-400 text-xs sm:text-sm">Player Kills</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4 text-center">
                    <div class="text-green-400 text-lg sm:text-2xl font-bold">${esc(data.combat_stats?.mob_kills || 0)}</div>
                    <div class="text-zinc-400 text-xs sm:text-sm">Mob Kills</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4 text-center">
                    <div class="text-orange-400 text-lg sm:text-2xl font-bold">${esc(data.combat_stats?.deaths || 0)}</div>
                    <div class="text-zinc-400 text-xs sm:text-sm">Deaths</div>
                </div>
            </div>
            ${data.combat_stats?.player_kills > 0 || data.combat_stats?.deaths > 0 ? `
                <div class="mt-4 bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-2">K/D Ratio</div>
                    <div class="text-white text-lg sm:text-xl font-bold">
                        ${data.combat_stats?.deaths > 0 ? (data.combat_stats.player_kills / data.combat_stats.deaths).toFixed(2) : (data.combat_stats?.player_kills || 0)}
                    </div>
                </div>
            ` : ''}
        </div>

        <!-- Network Statistics -->
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6 mb-4 sm:mb-6">
            <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                <span class="material-icons text-cyan-400 mr-2 text-lg sm:text-xl">wifi</span>
                Network Statistics
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Average Ping</div>
                    <div class="text-cyan-400 text-lg sm:text-xl font-bold">${data.network_stats?.average_ping?.toFixed(2) || 0} ms</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Best Ping</div>
                    <div class="text-green-400 text-lg sm:text-xl font-bold">${esc(data.network_stats?.best_ping || 0)} ms</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-1">Worst Ping</div>
                    <div class="text-red-400 text-lg sm:text-xl font-bold">${esc(data.network_stats?.worst_ping || 0)} ms</div>
                </div>
            </div>
            <div class="mt-4 bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                <div class="text-zinc-400 text-xs sm:text-sm mb-1">Last Seen</div>
                <div class="text-white text-sm sm:text-base">${data.network_stats?.last_seen ? new Date(data.network_stats.last_seen).toLocaleString() : 'Unknown'}</div>
            </div>
        </div>

        <!-- Extension Data (Economy, Permissions, etc.) -->
        ${data.extension_data && Object.keys(data.extension_data).length > 0 ? `
            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6 mb-4 sm:mb-6">
                <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                    <span class="material-icons text-purple-400 mr-2 text-lg sm:text-xl">extension</span>
                    Plugin Data & Extensions
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    ${Object.entries(data.extension_data).map(([key, ext]) => {
                        if (!ext.value || ext.value === 'None' || ext.value === '-') return '';
                        let displayValue = ext.value;
                        let valueClass = 'text-white';
                        let icon = 'info';
                        
                        // Check if it's a JSON string for prefix/suffix
                        if (typeof ext.value === 'string' && (ext.value.startsWith('{') || key.toLowerCase().includes('prefix') || key.toLowerCase().includes('suffix'))) {
                            displayValue = parseMinecraftJSON(ext.value);
                            valueClass = 'text-white';
                            icon = key.toLowerCase().includes('prefix') ? 'label' : (key.toLowerCase().includes('suffix') ? 'label_important' : 'palette');
                        } else if (key === 'balance' || (typeof ext.value === 'number' && key.toLowerCase().includes('money'))) {
                            displayValue = '$' + parseFloat(ext.value).toFixed(2);
                            valueClass = 'text-green-400';
                            icon = 'attach_money';
                        } else if (key === 'primary_group' || key.includes('group')) {
                            valueClass = 'text-blue-400';
                            icon = 'group';
                        } else if (typeof ext.value === 'boolean') {
                            displayValue = ext.value ? 'Yes' : 'No';
                            valueClass = ext.value ? 'text-green-400' : 'text-red-400';
                            icon = ext.value ? 'check_circle' : 'cancel';
                        }
                        
                        return `
                            <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                                <div class="text-zinc-400 text-xs sm:text-sm mb-1 flex items-center">
                                    <span class="material-icons text-xs mr-1">${icon}</span>
                                    ${ext.display_name}
                                </div>
                                <div class="${valueClass} font-medium text-sm sm:text-base">${displayValue}</div>
                            </div>
                        `;
                    }).filter(Boolean).join('')}
                </div>
            </div>
        ` : ''}

        <!-- Server & Connection Information -->
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6 mb-4 sm:mb-6">
            <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                <span class="material-icons text-amber-400 mr-2 text-lg sm:text-xl">dns</span>
                Server & Connection Information
            </h4>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-2">Favorite Server</div>
                    <div class="text-white font-medium text-sm sm:text-base">${esc(data.favorite_server || 'Unknown')}</div>
                </div>
                ${data.join_addresses?.length > 0 ? `
                    <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                        <div class="text-zinc-400 text-xs sm:text-sm mb-2">Join Addresses</div>
                        <div class="space-y-1">
                            ${data.join_addresses.slice(0, 3).map(addr => `
                                <div class="flex justify-between items-center text-xs sm:text-sm">
                                    <span class="text-white truncate mr-2">${addr.address}</span>
                                    <span class="text-zinc-400 flex-shrink-0">${new Date(addr.last_used).toLocaleDateString()}</span>
                                </div>
                            `).join('')}
                            ${data.join_addresses.length > 3 ? `<div class="text-zinc-500 text-xs">+ ${data.join_addresses.length - 3} more</div>` : ''}
                        </div>
                    </div>
                ` : ''}
            </div>
        </div>

        <!-- Player Nicknames -->
        ${data.nicknames?.length > 0 ? `
            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6 mb-4 sm:mb-6">
                <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                    <span class="material-icons text-pink-400 mr-2 text-lg sm:text-xl">badge</span>
                    Player Nicknames History
                </h4>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 max-h-60 overflow-y-auto">
                    ${data.nicknames.map(nick => `
                        <div class="bg-zinc-900/50 rounded-lg p-3 flex justify-between items-center">
                            <div class="nickname-display text-white font-medium text-sm sm:text-base truncate mr-2">${nick.nickname}</div>
                            <div class="text-zinc-400 text-xs sm:text-sm flex-shrink-0">${new Date(nick.last_seen).toLocaleDateString()}</div>
                        </div>
                    `).join('')}
                </div>
            </div>
        ` : ''}

        <!-- Activity Status Summary -->
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 sm:p-6">
            <h4 class="text-white font-semibold mb-4 flex items-center text-sm sm:text-base">
                <span class="material-icons text-indigo-400 mr-2 text-lg sm:text-xl">analytics</span>
                Activity Summary
            </h4>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4">
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-2">Current Activity Status</div>
                    <div class="${data.session_stats?.activity_status === 'Active' ? 'text-green-400' : 'text-orange-400'} text-lg sm:text-xl font-bold">
                        ${esc(data.session_stats?.activity_status || 'Inactive')}
                    </div>
                    <div class="text-zinc-500 text-xs mt-1">Based on recent activity patterns</div>
                </div>
                <div class="bg-zinc-900/50 rounded-lg p-3 sm:p-4">
                    <div class="text-zinc-400 text-xs sm:text-sm mb-2">Activity Rating</div>
                    <div class="flex items-center space-x-2">
                        <div class="flex-1 bg-zinc-700 rounded-full h-3">
                            <div class="bg-gradient-to-r from-red-500 via-yellow-500 to-green-500 h-3 rounded-full" 
                                 style="width: ${Math.min(100, (data.session_stats?.activity_index || 0) * 100)}%"></div>
                        </div>
                        <span class="text-white font-medium text-sm sm:text-base">${Math.round((data.session_stats?.activity_index || 0) * 100)}%</span>
                    </div>
                    <div class="text-zinc-500 text-xs mt-1">Activity index over last 30 days</div>
                </div>
            </div>
        </div>
    `;
}

function closePlayerModal(event) {
    if (event && event.target !== event.currentTarget) return;
    document.getElementById('playerModal').classList.add('hidden');
}

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePlayerModal();
    }
});
</script>
@endpush
@endsection
