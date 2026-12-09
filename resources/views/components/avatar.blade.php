@props([
    'user',
    'size' => 'md', // sm, md, lg, topic, post, members or custom numeric (e.g. 32) or tailwind class string
    'showStatus' => true,
    'class' => '',
    'frame' => true,
    'shape' => 'rounded-2xl', // rounded-2xl | rounded-full | rounded-lg | square (no rounding)
])
@php
    $dimension = match($size) {
        'sm' => 'w-6 h-6 max-h-[24px] max-w-[24px] aspect-[1/1]',
        'md' => 'w-10 h-10 max-h-[40px] max-w-[40px] aspect-[1/1]',
        'lg' => 'w-20 h-20 max-h-[80px] max-w-[80px] aspect-[1/1]',
        'topic' => 'md:max-h-[250px] md:max-w-[150px] aspect-[1/1] max-w-20 max-h-20 md:aspect-[3/5]', // Unlimited only in topics and posts
        'post' => 'md:max-h-[250px] md:max-w-[150px] aspect-[1/1] max-w-20 max-h-20 md:aspect-[3/5]', // Unlimited only in topics and posts
        'members' => 'w-20 h-20 max-h-[80px] max-w-[80px]', // Specific size for members page
        '' => 'w-20 h-20 max-h-[80px] max-w-[80px]',
        default => (preg_match('/^\\d+$/', (string)$size) ? 'w-['.$size.'px] h-['.$size.'px]' : $size),
    };
    $frameStyle = $frame ? ($user->avatar_frame_style ?? null) : null;
    $shapeClass = $shape === 'square' ? '' : $shape; // allow square to remove rounding
    $frameClasses = 'relative inline-block '.($shapeClass ?: '').' p-[3px]';
    $inlineStyle = null;
    if ($frameStyle) {
        if (str_contains($frameStyle,';')) {
            $inlineStyle = $frameStyle; // raw CSS
        } else {
            $frameClasses .= ' ' . $frameStyle;
        }
    }
@endphp
<span class="relative inline-block {{ $class }}">
    <span class="{{ $frameClasses }}" @if($inlineStyle) style="{{ $inlineStyle }}" @endif>
        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="{{ $dimension }} object-cover {{ $shapeClass ?: '' }} border border-zinc-800"  style="z-index:999"/>
    </span>
    @if($showStatus && $user->is_online)
        <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-orange-500 ring-2 ring-zinc-900"></span>
    @endif
</span>
