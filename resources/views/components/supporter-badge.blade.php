@props(['user'])
@php
    $isSupporter = $user->isSupporter();
    $multiplier = $user->xpMultiplier();
@endphp
@if($isSupporter)
    <span class="bg-gradient-to-r from-orange-600/30 to-orange-400/20 border border-orange-500/40 text-orange-300 inline-flex items-center gap-1 px-3 py-1 rounded-lg text-[10px] font-semibold tracking-wide uppercase">
        <span class="material-icons !text-[14px]">diamond</span>
        Supporter
    </span>
@endif
@if($multiplier > 1)
    <span class="bg-zinc-800/70 border border-zinc-600 text-orange-300 inline-flex items-center gap-1 px-3 py-1 rounded-lg text-[10px] font-semibold tracking-wide uppercase" title="XP Multiplier">
        <span class="material-icons !text-[13px] text-orange-400">trending_up</span>
        x{{ rtrim(rtrim(number_format($multiplier, 2, '.', ''), '0'), '.') }}
    </span>
@endif
