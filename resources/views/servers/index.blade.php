@extends('layouts.app')

@section('title', 'Game Servers - ' . config('product.community.name'))
@section('description', 'Browse and monitor game servers on ' . config('product.community.name') . ' with live player counts and status.')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header Section with Enhanced Stats -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8 mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6 mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-white mb-2 flex items-center">
                        <span class="material-icons text-orange-400 mr-3">dns</span>Game Servers
                    </h1>
                    <p class="text-zinc-400">Monitor and connect to our active game servers across multiple platforms</p>
                </div>
                @auth
                    <a href="{{ route('servers.create') }}" class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 shadow-lg hover:shadow-orange-500/25">
                        <span class="material-icons mr-2">add</span>Add New Server
                    </a>
                @endauth
            </div>

            <!-- Enhanced Statistics Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-zinc-800/50 border border-zinc-700/50 rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-zinc-400 text-sm uppercase tracking-wide">Total Servers</p>
                            <p class="text-white text-2xl font-bold">{{ $totalServers }}</p>
                        </div>
                        <div class="w-12 h-12 bg-blue-500/20 rounded-xl flex items-center justify-center">
                            <span class="material-icons text-blue-400">dns</span>
                        </div>
                    </div>
                </div>

                <div class="bg-zinc-800/50 border border-zinc-700/50 rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-zinc-400 text-sm uppercase tracking-wide">Online</p>
                            <p class="text-orange-400 text-2xl font-bold">{{ $onlineServers }}</p>
                        </div>
                        <div class="w-12 h-12 bg-orange-500/20 rounded-xl flex items-center justify-center">
                            <span class="material-icons text-orange-400">wifi</span>
                        </div>
                    </div>
                </div>

                <div class="bg-zinc-800/50 border border-zinc-700/50 rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-zinc-400 text-sm uppercase tracking-wide">Total Players</p>
                            <p class="text-purple-400 text-2xl font-bold">{{ $totalPlayers }}</p>
                        </div>
                        <div class="w-12 h-12 bg-purple-500/20 rounded-xl flex items-center justify-center">
                            <span class="material-icons text-purple-400">people</span>
                        </div>
                    </div>
                </div>

                <div class="bg-zinc-800/50 border border-zinc-700/50 rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-zinc-400 text-sm uppercase tracking-wide">Capacity</p>
                            <p class="text-orange-400 text-2xl font-bold">{{ $maxCapacity }}</p>
                        </div>
                        <div class="w-12 h-12 bg-orange-500/20 rounded-xl flex items-center justify-center">
                            <span class="material-icons text-orange-400">storage</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Chart Section -->
            <div class="bg-zinc-800/30 border border-zinc-700/50 rounded-xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-white flex items-center">
                        <span class="material-icons text-orange-400 mr-2">show_chart</span>
                        Network Activity (24 Hours)
                    </h3>
                    <div class="flex items-center text-xs text-zinc-400">
                        <div class="w-2 h-2 bg-orange-400 rounded-full mr-2"></div>
                        Total Players
                    </div>
                </div>
                <div class="relative">
                    <canvas id="networkActivityChart" class="chart-lazy" style="height: 192px !important;" width="800" height="192"></canvas>
                    <div id="networkActivityChart-loading" class="absolute inset-0 flex items-center justify-center bg-zinc-800/50 rounded">
                        <div class="text-zinc-400 text-sm">Loading chart...</div>
                    </div>
                </div>
            </div>

            <!-- Game Types Filter -->
            <div class="flex flex-wrap gap-2 mt-6">
                <span class="text-zinc-400 text-sm mr-2">Filter by game:</span>
                <button class="px-3 py-1 text-xs bg-orange-500 text-white rounded-lg font-medium" data-filter="all">
                    All Games
                </button>
                @foreach($gameTypes as $gameType)
                    <button class="px-3 py-1 text-xs bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded-lg font-medium transition-colors" data-filter="{{ $gameType }}">
                        {{ ucfirst($gameType) }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Enhanced Servers Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @forelse($servers as $server)
                <div class="group bg-zinc-900/50 border border-zinc-800 rounded-2xl overflow-hidden hover:border-zinc-700 transition-all duration-300 " data-game-type="{{ $server->game_type }}">
                    <!-- Server Header with Image -->
                    @if($server->image)
                        <div class="relative h-32 bg-zinc-800 overflow-hidden">
                            <img src="{{ asset('storage/' . $server->image) }}" 
                                 alt="{{ $server->name }}" 
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <div class="absolute inset-0 bg-gradient-to-t from-zinc-900 to-transparent"></div>
                            <!-- Status Badge on Image -->
                            <div class="absolute top-3 right-3 flex items-center px-2 py-1 rounded-lg backdrop-blur-sm {{ ($server->latestStat->is_online ?? false) ? 'bg-orange-500/20 border border-orange-500/30' : 'bg-red-500/20 border border-red-500/30' }}">
                                <div class="w-2 h-2 {{ ($server->latestStat->is_online ?? false) ? 'bg-orange-400' : 'bg-red-400' }} rounded-full mr-1 {{ ($server->latestStat->is_online ?? false) ? 'animate-pulse' : '' }}"></div>
                                <span class="text-xs font-medium {{ ($server->latestStat->is_online ?? false) ? 'text-orange-400' : 'text-red-400' }}">
                                    {{ ($server->latestStat->is_online ?? false) ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                        </div>
                    @endif

                    <div class="p-6">
                        <!-- Server Title and Description -->
                        <div class="mb-4">
                            <div class="flex items-start justify-between mb-2">
                                <h3 class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors">
                                    {{ $server->name }}
                                </h3>
                                @if(!$server->image)
                                    <div class="flex items-center">
                                        <div class="w-3 h-3 {{ ($server->latestStat->is_online ?? false) ? 'bg-orange-400' : 'bg-red-400' }} rounded-full {{ ($server->latestStat->is_online ?? false) ? 'animate-pulse' : '' }}"></div>
                                        <span class="text-xs font-medium {{ ($server->latestStat->is_online ?? false) ? 'text-orange-400' : 'text-red-400' }} ml-2">
                                            {{ ($server->latestStat->is_online ?? false) ? 'Online' : 'Offline' }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <p class="text-zinc-400 text-sm leading-relaxed line-clamp-2">{!! Str::limit(app(\App\Services\BbcodeService::class)->parse($server->description ?? ''), 120) !!}</p>
                        </div>

                        <!-- Enhanced Stats Grid -->
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <div class="bg-zinc-800/50 rounded-lg p-3 border border-zinc-700/50">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="text-xs text-zinc-400 uppercase tracking-wide mb-1">Game</div>
                                        <div class="text-white font-medium">{{ ucfirst($server->game_type) }}</div>
                                    </div>
                                    <div class="w-8 h-8 bg-zinc-700 rounded-lg flex items-center justify-center">
                                        @switch($server->game_type)
                                            @case('cs2')
                                            @case('cs16')
                                                <span class="material-icons text-orange-400 text-sm">sports_esports</span>
                                                @break
                                            @case('minecraft')
                                                <span class="material-icons text-green-400 text-sm">grass</span>
                                                @break
                                            @case('samp')
                                            @case('fivem')
                                            @case('ragemp')
                                                <span class="material-icons text-blue-400 text-sm">directions_car</span>
                                                @break
                                            @default
                                                <span class="material-icons text-zinc-400 text-sm">videogame_asset</span>
                                        @endswitch
                                    </div>
                                </div>
                            </div>

                            <div class="bg-zinc-800/50 rounded-lg p-3 border border-zinc-700/50">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="text-xs text-zinc-400 uppercase tracking-wide mb-1">Players</div>
                                        <div class="text-orange-400 font-bold">{{ $server->latestStat->players ?? 0 }}/{{ $server->latestStat->max_players ?? 0 }}</div>
                                    </div>
                                    <div class="text-right">
                                        @php
                                            $playerCount = $server->latestStat->players ?? 0;
                                            $maxPlayers = $server->latestStat->max_players ?? 1;
                                            $percentage = $maxPlayers > 0 ? ($playerCount / $maxPlayers) * 100 : 0;
                                        @endphp
                                        <div class="w-12 h-2 bg-zinc-700 rounded-full overflow-hidden">
                                            <div class="h-full bg-gradient-to-r from-orange-500 to-orange-400 rounded-full transition-all duration-300" 
                                                 style="width: {{ $percentage }}%"></div>
                                        </div>
                                        <div class="text-xs text-zinc-400 mt-1">{{ number_format($percentage, 0) }}%</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Connection Info -->
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <div class="bg-zinc-800/50 rounded-lg p-3 border border-zinc-700/50">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="text-xs text-zinc-400 uppercase tracking-wide mb-1">IP Address</div>
                                        <div class="text-white font-medium text-sm truncate">{{ $server->ip }}</div>
                                    </div>
                                    <button onclick="navigator.clipboard.writeText('{{ $server->ip }}:{{ $server->port }}')" 
                                            class="p-1.5 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-zinc-300 hover:text-white transition-colors">
                                        <span class="material-icons text-sm">content_copy</span>
                                    </button>
                                </div>
                            </div>

                            <div class="bg-zinc-800/50 rounded-lg p-3 border border-zinc-700/50">
                                <div class="text-xs text-zinc-400 uppercase tracking-wide mb-1">Port</div>
                                <div class="text-white font-medium">{{ $server->port }}</div>
                            </div>
                        </div>

                        @if($server->latestStat && $server->latestStat->map)
                            <div class="bg-zinc-800/50 rounded-lg p-3 mb-4 border border-zinc-700/50">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="text-xs text-zinc-400 uppercase tracking-wide mb-1">Current Map</div>
                                        <div class="text-white font-medium">{{ $server->latestStat->map }}</div>
                                    </div>
                                    <div class="w-8 h-8 bg-zinc-700 rounded-lg flex items-center justify-center">
                                        <span class="material-icons text-zinc-400 text-sm">map</span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Quick Activity Preview (if available) -->
                        @if($server->stats->count() > 0)
                            <div class="bg-zinc-800/30 rounded-lg p-3 mb-4 border border-zinc-700/30">
                                <div class="text-xs text-zinc-400 uppercase tracking-wide mb-2">Recent Activity</div>
                                <div class="relative">
                                    <canvas id="serverChart{{ $server->id }}" class="chart-lazy" style="height: 64px !important;" width="200" height="64"></canvas>
                                    <div id="serverChart{{ $server->id }}-loading" class="absolute inset-0 flex items-center justify-center bg-zinc-700/50 rounded text-xs text-zinc-500">
                                        Loading...
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Action Buttons -->
                        <div class="flex gap-3">
                            <a href="{{ route('servers.show', $server) }}" class="flex-1 inline-flex items-center justify-center px-4 py-2.5 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 ">
                                <span class="material-icons mr-2">visibility</span>View Details
                            </a>
                            @if(in_array($server->game_type, ['cs2', 'cs16']))
                                <a href="steam://connect/{{ $server->ip }}:{{ $server->port }}" class="inline-flex items-center px-4 py-2.5 border border-orange-400 text-orange-400 hover:bg-orange-400 hover:text-zinc-950 rounded-xl font-medium transition-all duration-200">
                                    <span class="material-icons mr-2">play_arrow</span>Connect
                                </a>
                            @elseif($server->connect_url)
                                <a href="{{ $server->connect_url }}" class="inline-flex items-center px-4 py-2.5 border border-orange-400 text-orange-400 hover:bg-orange-400 hover:text-zinc-950 rounded-xl font-medium transition-all duration-200">
                                    <span class="material-icons mr-2">play_arrow</span>Connect
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full">
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-12 text-center">
                        <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <span class="material-icons text-zinc-600 text-2xl">dns</span>
                        </div>
                        <h3 class="text-xl font-bold text-zinc-400 mb-2">No Servers Available</h3>
                        <p class="text-zinc-500 mb-6">Check back later for active game servers, or add your own!</p>
                        @auth
                            <a href="{{ route('servers.create') }}" class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                                <span class="material-icons mr-2">add</span>Add First Server
                            </a>
                        @endauth
                    </div>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($servers->hasPages())
            <div class="mt-8 flex justify-center">
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4">
                    {{ $servers->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Load Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Lazy loading with Intersection Observer
    const chartElements = document.querySelectorAll('.chart-lazy');
    const networkActivityData = @json($activityData);
    const serverIds = [@foreach($servers as $server){{ $server->id }},@endforeach];
    
    const chartsLoaded = new Set(); // Track loaded charts to prevent duplicates
    
    // Create intersection observer for lazy loading
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !chartsLoaded.has(entry.target.id)) {
                chartsLoaded.add(entry.target.id);
                loadChart(entry.target);
                observer.unobserve(entry.target); // Stop observing after loading
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '50px'
    });
    
    // Observe all chart elements
    chartElements.forEach(chart => {
        observer.observe(chart);
    });
    
    function loadChart(canvas) {
        setTimeout(() => {
            if (typeof Chart === 'undefined') {
                console.error('Chart.js failed to load');
                return;
            }
            
            const chartId = canvas.id;
            const loadingElement = document.getElementById(chartId + '-loading');
            
            if (chartId === 'networkActivityChart') {
                createNetworkActivityChart(canvas);
            } else if (chartId.startsWith('serverChart')) {
                const serverId = chartId.replace('serverChart', '');
                createServerChart(canvas, serverId);
            }
            
            // Hide loading indicator
            if (loadingElement) {
                loadingElement.style.display = 'none';
            }
        }, 100);
    }
    
    function createNetworkActivityChart(canvas) {
        try {
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: networkActivityData.map(d => d.hour + ':00'),
                    datasets: [{
                        label: 'Total Players',
                        data: networkActivityData.map(d => d.players),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.2)',
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: '#10b981',
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    aspectRatio: 4,
                    layout: {
                        padding: 0
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(16, 17, 27, 0.9)',
                            titleColor: '#fff',
                            bodyColor: '#e2e8f0',
                            borderColor: 'rgba(16, 185, 129, 0.3)',
                            borderWidth: 1,
                            padding: 10,
                            displayColors: false,
                            callbacks: {
                                title: function(tooltipItems) {
                                    return `${tooltipItems[0].label}`;
                                },
                                label: function(context) {
                                    return `Players: ${context.parsed.y}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: 'rgba(161, 161, 170, 0.1)',
                                drawBorder: false,
                            },
                            ticks: {
                                color: '#a1a1aa',
                                font: {
                                    size: 11
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(161, 161, 170, 0.1)',
                                drawBorder: false,
                            },
                            ticks: {
                                color: '#a1a1aa',
                                font: {
                                    size: 11
                                }
                            }
                        }
                    }
                }
            });
        } catch (error) {
            console.error('Error creating network activity chart:', error);
        }
    }
    
    function createServerChart(canvas, serverId) {
        try {
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: ['6h', '5h', '4h', '3h', '2h', '1h'],
                    datasets: [{
                        data: [
                            Math.floor(Math.random() * 32),
                            Math.floor(Math.random() * 32),
                            Math.floor(Math.random() * 32),
                            Math.floor(Math.random() * 32),
                            Math.floor(Math.random() * 32),
                            Math.floor(Math.random() * 32)
                        ],
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 0,
                        borderWidth: 1.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    aspectRatio: 3,
                    layout: {
                        padding: 0
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false }
                    },
                    scales: {
                        x: { display: false },
                        y: { 
                            beginAtZero: true,
                            display: false 
                        }
                    }
                }
            });
        } catch (error) {
            console.error('Error creating server chart for server ' + serverId + ':', error);
        }
    }

    // Game Type Filter (independent of charts)
    const filterButtons = document.querySelectorAll('[data-filter]');
    const serverCards = document.querySelectorAll('[data-game-type]');

    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const filter = this.dataset.filter;
            
            // Update button states
            filterButtons.forEach(btn => {
                btn.classList.remove('bg-orange-500', 'text-white');
                btn.classList.add('bg-zinc-700', 'text-zinc-300');
            });
            this.classList.remove('bg-zinc-700', 'text-zinc-300');
            this.classList.add('bg-orange-500', 'text-white');
            
            // Filter server cards
            serverCards.forEach(card => {
                if (filter === 'all' || card.dataset.gameType === filter) {
                    card.style.display = 'block';
                    card.classList.remove('hidden');
                } else {
                    card.style.display = 'none';
                    card.classList.add('hidden');
                }
            });
        });
    });
});
</script>
@endsection
