{{-- Community logo: the uploaded logo (Admin → Appearance → Branding), or a neutral monogram. --}}
@php($logo = app(\App\Platform\Settings\CommunitySettings::class)->logoUrl())
@if ($logo)
    <img src="{{ $logo }}" alt="{{ config('product.community.name') }}" {{ $attributes->merge(['class' => 'object-contain select-none']) }} draggable="false">
@else
    <svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ config('product.community.name') }}" {{ $attributes->merge(['class' => 'select-none']) }}>
        <rect width="40" height="40" rx="10" fill="currentColor" opacity=".12"/>
        <text x="20" y="27" text-anchor="middle" font-family="inherit" font-weight="700" font-size="20" fill="currentColor">{{ mb_strtoupper(mb_substr(config('product.community.name'), 0, 1)) }}</text>
    </svg>
@endif