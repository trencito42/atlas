@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full text-start text-base font-medium text-orange-400 bg-orange-500/20 border border-orange-500/30 focus:outline-none focus:text-orange-300 focus:bg-orange-500/30 transition duration-200 ease-in-out'
            : 'block w-full text-start text-base font-medium text-zinc-400 hover:text-white hover:bg-zinc-800/50 border border-transparent hover:border-zinc-700 focus:outline-none focus:text-white focus:bg-zinc-800/50 focus:border-zinc-700 transition duration-200 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
