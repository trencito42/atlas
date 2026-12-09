@php
    $user = $user ?? auth()->user();
    $bg = $user ? $user->equippedCosmetic('profile_background') : null;
@endphp
@if($user)
<div class="relative w-full">
    @if($bg)
        <div class="absolute -inset-4 -z-10 rounded-lg overflow-hidden" style="{!! e(data_get($bg->metadata,'style','')) !!}">
            @if(!empty($bg->image_path))
                <img src="{{ $bg->image_path }}" alt="{{ $bg->name }}" class="w-full h-full object-cover opacity-80">
            @endif
        </div>
    @endif
    <div class="flex items-center gap-4 p-4 rounded-lg @if($bg) bg-zinc-900/50 border border-zinc-700/50 @endif">
        <div class="relative">
            <x-avatar :user="$user" size="lg" />
            @if($frame = $user->equippedCosmetic('avatar_frame'))
                <div class="pointer-events-none absolute inset-0 {{ $frame->value }}" style="{!! e(data_get($frame->metadata,'style','')) !!}"></div>
            @endif
        </div>
        <div class="text-sm text-zinc-300">
            <div class="font-semibold text-white mb-1">{{ $user->name }}</div>
            <div class="text-xs opacity-80">
                @if($bg)
                    <span class="text-orange-400">{{ $bg->name }}</span>
                @else
                    <span class="text-zinc-500">No background equipped</span>
                @endif
                
                @if($frame)
                    <span class="mx-1 text-zinc-600">|</span>
                    <span class="text-amber-400">{{ $frame->name }}</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endif