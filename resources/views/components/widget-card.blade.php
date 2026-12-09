<div class="bg-zinc-900/30 border border-zinc-800/50 rounded-xl overflow-hidden divide-y divide-zinc-800/50">
    @if($title)
        <div class="px-4 py-3 bg-zinc-800/30 border-b border-zinc-800/50">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-white">{{ $title }}</h3>
            </div>
        </div>
    @endif

    <div class="p-4">
        {{ $slot }}
    </div>
</div>