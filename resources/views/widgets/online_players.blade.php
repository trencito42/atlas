@php
    $onlinePlayers = \App\Models\ServerPresence::where('is_online', true)
        ->with(['user', 'server'])
        ->orderBy('last_seen_at', 'desc')
        ->get()
        ->groupBy('server.name');
@endphp

<x-widget-card title="{{ $widget['title'] }}">
    @if($onlinePlayers->isEmpty())
        <div class="text-center text-zinc-400 py-3">
            <div class="text-zinc-500 mb-1">
                <i class="fas fa-user-slash text-2xl"></i>
            </div>
            <p class="text-sm">No players currently online</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($onlinePlayers as $serverName => $players)
                <div>
                    <h4 class="text-sm font-medium text-orange-400 mb-2">{{ $serverName }} ({{ $players->count() }})</h4>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($players->take(6) as $presence)
                            <a href="{{ route('profile.show', $presence->user) }}" 
                               class="flex items-center p-2 rounded-lg bg-zinc-800/50 hover:bg-zinc-800 transition-colors">
                                <img src="{{ $presence->user->avatar }}" alt="{{ $presence->user->name }}" class="w-6 h-6 rounded-full mr-2">
                                <span class="text-xs text-white truncate">{{ $presence->user->name }}</span>
                            </a>
                        @endforeach
                    </div>
                    @if($players->count() > 6)
                        <div class="mt-2 text-center">
                            <a href="{{ route('servers.show', $players->first()->server) }}" class="text-xs text-zinc-500 hover:text-orange-400 transition-colors">
                                +{{ $players->count() - 6 }} more players
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-widget-card>