@props(['active'])

@php
$classes = ($active ?? false)
            ? 'ec-nav-link-active'
            : 'ec-nav-link';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
