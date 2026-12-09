@php
    // Get users that are currently online on servers
    if (auth()->check()) {
        $followedOnlineUsers = auth()->user()->followedUsersOnline()->get();
    } else {
        $followedOnlineUsers = collect();
    }
@endphp

<x-widget-card title="{{ $widget['title'] }}">
    @guest
        <div class="text-center text-zinc-400 py-3">
            <div class="text-zinc-500 mb-1">
                <i class="fas fa-lock text-2xl"></i>
            </div>
            <p class="text-sm">Log in to see which of your friends are online</p>
        </div>
    @else
        @if($followedOnlineUsers->isEmpty())
            <div class="text-center text-zinc-400 py-3">
                <div class="text-zinc-500 mb-1">
                    <i class="fas fa-users-slash text-2xl"></i>
                </div>
                <p class="text-sm">No followed users are currently online</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach($followedOnlineUsers as $followedUser)
                    <div class="flex items-center justify-between p-2 rounded-lg bg-zinc-800/50 hover:bg-zinc-800 transition-colors">
                        <div class="flex items-center">
                            <img src="{{ $followedUser->avatar }}" alt="{{ $followedUser->name }}" class="w-8 h-8 rounded-full mr-3">
                            <div>
                                <a href="{{ route('profile.show', $followedUser) }}" class="text-sm text-white hover:text-orange-400 transition-colors">
                                    {{ $followedUser->name }}
                                </a>
                                @if($followedUser->activeServerPresence->isNotEmpty() && $followedUser->activeServerPresence->first()->server)
                                    <div class="text-xs text-orange-400 flex items-center mt-1">
                                        <span class="material-icons text-xs mr-1">sports_esports</span>
                                        <span>{{ $followedUser->activeServerPresence->first()->server->name }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                        @if($followedUser->activeServerPresence->isNotEmpty() && $followedUser->activeServerPresence->first()->server)
                            <a href="{{ route('servers.show', $followedUser->activeServerPresence->first()->server) }}" class="text-xs bg-orange-500/20 text-orange-400 px-2 py-1 rounded hover:bg-orange-500/30 transition-colors">
                                Join
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endguest
</x-widget-card>