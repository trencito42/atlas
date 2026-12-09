@if($user->is_site_banned)
    @php
        $sizeClasses = [
            'sm' => 'text-xs px-2 py-0.5',
            'md' => 'text-sm px-2 py-1',
            'lg' => 'text-base px-3 py-1.5',
        ];
        $badgeClass = $sizeClasses[$size] ?? $sizeClasses['md'];
    @endphp

    @if(!$showDetails)
        <span class="bg-red-900/60 text-red-200 rounded-md {{ $badgeClass }} flex items-center">
            <i class="material-icons !text-sm mr-1">gpp_bad</i> Banned
        </span>
    @else
        <div class="bg-red-900/30 border border-red-800/50 rounded-xl p-4">
            <div class="flex items-start">
                <div class="bg-red-800/80 rounded-full p-2 mr-4">
                    <i class="material-icons text-red-200">gpp_bad</i>
                </div>
                <div class="flex-1">
                    <h3 class="text-lg font-bold text-red-200 mb-2">Account Banned</h3>
                    <div class="text-zinc-300 text-sm grid grid-cols-2 gap-3">
                        @if($user->site_ban_reason)
                        <div>
                            <div class="text-zinc-400">Reason:</div>
                            <div class="font-medium">{{ $user->site_ban_reason }}</div>
                        </div>
                        @endif
                        <div>
                            <div class="text-zinc-400">Status:</div>
                            <div class="font-medium">{{ $user->site_banned_until ? 'Temporary' : 'Permanent' }}</div>
                        </div>
                        @if($user->site_banned_until)
                        <div>
                            <div class="text-zinc-400">Until:</div>
                            <div class="font-medium">{{ $user->site_banned_until->format('M d, Y') }}</div>
                        </div>
                        @endif
                        <div>
                            <div class="text-zinc-400">Since:</div>
                            <div class="font-medium">{{ $user->site_banned_at ? $user->site_banned_at->format('M d, Y') : 'Unknown' }}</div>
                        </div>
                    </div>
                    @if($showAppealLink && auth()->check() && auth()->id() === $user->id)
                    <div class="mt-4">
                        <a href="{{ route('appeals.create') }}" class="px-4 py-2 bg-red-800/50 hover:bg-red-700/60 text-red-200 text-sm rounded-lg flex items-center w-fit">
                            <i class="material-icons !text-sm mr-1.5">gavel</i> Submit Unban Appeal
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endif