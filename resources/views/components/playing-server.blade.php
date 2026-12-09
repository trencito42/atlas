@props(['server' => null, 'size' => 'md', 'class' => ''])

@if($server)
    @php
        $base = 'inline-flex items-center rounded-lg border transition-all duration-200 ' . $class;
        if($size === 'sm'){
            $classes = 'px-2 py-0.5 text-[11px] bg-orange-500/10 border-orange-400/40 text-orange-300 hover:bg-orange-500/15';
            $dot = 'w-1.5 h-1.5';
            $icon = 'text-[10px]';
            $nameClass = 'font-semibold tracking-tight';
            $gapAfterIcon = 'mr-1';
        } else {
            $classes = 'px-3 py-1 text-xs bg-orange-500/10 border-orange-400/40 text-orange-300 hover:bg-orange-500/15';
            $dot = 'w-2 h-2';
            $icon = 'text-xs';
            $nameClass = 'font-semibold tracking-wide';
            $gapAfterIcon = 'mr-1.5';
        }
    @endphp

    <a href="{{ route('servers.show', $server, false) }}" class="{{ $base }} {{ $classes }}">
        <span class="relative mr-2">
            <span class="{{ $dot }} bg-orange-400/90 rounded-full inline-block"></span>
        </span>
        <i class="material-icons {{ $gapAfterIcon }} {{ $icon }} !text-base text-orange-400">sports_esports</i>
        <span class="{{ $nameClass }} truncate max-w-[14ch]">{{ $server->name }}</span>
    </a>
@endif
