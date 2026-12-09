@props(['user' => null, 'class' => '', 'showBadge' => false, 'badgeBelow' => false, 'center' => false, 'tag' => 'a', 'supporter' => true, 'multiplier' => true])
@php
    $name = $user->name ?? 'Unknown';
    $color = optional($user)->group_color ?? '#22c55e';
    $base = $center ? 'text-center ' : '';
    $classes = trim($base . 'inline-block align-middle ' . $class);
    $pg = ($user && method_exists($user, 'primaryGroup')) ? $user->primaryGroup() : null;
    
    // Get styled name HTML from primary group
    $styledName = $name; // fallback
    if ($pg && method_exists($pg, 'renderUserName')) {
        $styledName = $pg->renderUserName($name);
    } elseif ($pg) {
        // Fallback to simple color styling if method doesn't exist
        $styledName = '<span style="color: ' . e($pg->color ?? $color) . ';">' . e($name) . '</span>';
    } else {
        // No group, just use plain name with default color
        $styledName = '<span style="color: ' . e($color) . ';">' . e($name) . '</span>';
    }
@endphp
<span class="{{ $center ? 'flex flex-col items-center' : 'inline-flex items-center' }}">
    @if($user)
        <a href="{{ route('profile.public', ['username' => $user->name]) }}" class="{{ $classes }}">
            {!! $styledName !!}
        </a>
    @else
        <span class="{{ $classes }}">
            {!! $styledName !!}
        </span>
    @endif

    @if($showBadge && $pg)
        @if($badgeBelow)
            <span class="ec-pill block mt-1 text-[10px]" style="color: {{ $pg->color }};">
                {{ $pg->name }}
            </span>
        @else
            <span class="ec-pill ml-1 text-[10px] inline-block align-middle" style="color: {{ $pg->color }};">
                {{ $pg->name }}
            </span>
        @endif
    @endif




<!--
    @if($user && $supporter && method_exists($user,'isSupporter') && $user->isSupporter())
        <span class="ml-1 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full bg-orange-600/20 border border-orange-500/30 text-orange-300 text-[10px] font-semibold uppercase tracking-wide">
            <span class="material-icons !text-[13px]">diamond</span>
            S
        </span>
    @endif
    @if($user && $multiplier && method_exists($user,'xpMultiplier'))
        @php
            $m = $user->xpMultiplier();
        @endphp
        @if($m > 1)
            <span class="ml-1 inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-zinc-800/70 border border-zinc-600 text-[10px] text-orange-300 font-semibold" title="XP Multiplier x{{ $m }}">
                <span class="material-icons !text-[13px] text-orange-400">trending_up</span>
                x{{ rtrim(rtrim(number_format($m,2,'.',''), '0'), '.') }}
            </span>
        @endif
    @endif
--> 
</span>

