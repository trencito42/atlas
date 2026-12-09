@php
    $servers = \App\Models\Server::withCount('onlinePlayers')
        ->orderByDesc('online_players_count')
        ->limit(5)
        ->get();
@endphp

<x-widget-card title="{{ $widget['title'] }}">
    <div class="space-y-3">
        @forelse($servers as $server)
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-lg bg-zinc-800 flex items-center justify-center mr-2">
                        @if($server->game_type === 'csgo')
                            <i class="fas fa-crosshairs text-orange-400"></i>
                        @elseif($server->game_type === 'css')
                            <i class="fas fa-bullseye text-orange-400"></i>
                        @elseif($server->game_type === 'tf2')
                            <i class="fas fa-hat-cowboy text-orange-400"></i>
                        @else
                            <i class="fas fa-gamepad text-orange-400"></i>
                        @endif
                    </div>
                    <div>
                        <a href="{{ route('servers.show', $server) }}" class="text-sm text-white hover:text-orange-400 transition-colors">
                            {{ $server->name }}
                        </a>
                        <div class="text-xs text-zinc-500">
                            {{ $server->ip }}:{{ $server->port }}
                        </div>
                    </div>
                </div>
                <div class="flex items-center">
                    <div class="text-sm font-medium {{ $server->online_players_count > 0 ? 'text-orange-400' : 'text-zinc-500' }}">
                        {{ $server->online_players_count }}/{{ $server->slots ?? '?' }}
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-zinc-500 py-3">
                <i class="fas fa-server mb-2 text-2xl"></i>
                <p class="text-sm">No servers configured</p>
            </div>
        @endforelse
    </div>
    
    <div class="mt-3 pt-3 border-t border-zinc-800">
        <a href="{{ route('servers.index') }}" class="text-xs text-orange-400 hover:text-orange-300 flex items-center justify-center">
            <i class="fas fa-server mr-1"></i> View all servers
        </a>
    </div>
</x-widget-card>