<nav aria-label="breadcrumb" class="w-full overflow-hidden">
    <div class="overflow-x-auto scrollbar-thin scrollbar-thumb-zinc-600 scrollbar-track-zinc-800">
        <ol class="flex items-center text-sm text-zinc-400 whitespace-nowrap min-w-max">
            <li class="flex items-center flex-shrink-0">
                <a href="{{ route('home') }}" class="hover:text-orange-500 transition flex items-center">
                    <span class="material-icons text-sm mr-1">home</span>
                    <span class="hidden sm:inline">Home</span>
                </a>
            </li>
            
            @foreach($items as $item)
                <li class="flex items-center flex-shrink-0">
                    <span class="mx-2 text-zinc-600">/</span>
                    @if(!empty($item['url']) && !$loop->last)
                        <a href="{{ $item['url'] }}" class="hover:text-orange-500 transition max-w-xs truncate flex items-center">
                            @if(!empty($item['icon']))
                                <span class="material-icons text-sm mr-1">{{ $item['icon'] }}</span>
                            @endif
                            {{ $item['title'] ?? $item['label'] }}
                        </a>
                    @else
                        <span class="text-orange-500 max-w-xs truncate flex items-center">
                            @if(!empty($item['icon']))
                                <span class="material-icons text-sm mr-1">{{ $item['icon'] }}</span>
                            @endif
                            {{ $item['title'] ?? $item['label'] }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</nav>

<style>
    /* Custom scrollbar for breadcrumbs */
    .scrollbar-thin {
        scrollbar-width: thin;
    }
    
    .scrollbar-thumb-zinc-600::-webkit-scrollbar-thumb {
        background-color: #52525b;
        border-radius: 6px;
    }
    
    .scrollbar-track-zinc-800::-webkit-scrollbar-track {
        background-color: #27272a;
    }
    
    .scrollbar-thin::-webkit-scrollbar {
        height: 6px;
    }
    
    /* Mobile optimizations */
    @media (max-width: 640px) {
        .scrollbar-thin::-webkit-scrollbar {
            height: 4px;
        }
        
        /* Add slight gradient fade on the right to indicate more content */
        nav[aria-label="breadcrumb"]::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 20px;
            height: 100%;
            background: linear-gradient(to right, transparent, var(--tw-bg-opacity, 1));
            pointer-events: none;
        }
    }
</style>

@if($jsonLd)
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        {
            "@type": "ListItem",
            "position": 1,
            "name": "Home",
            "item": "{{ route('home') }}"
        },
        @foreach($items as $index => $item)
        {
            "@type": "ListItem",
            "position": {{ $index + 2 }},
            "name": "{{ $item['label'] ?? $item['title'] ?? 'Unknown' }}",
            "item": "{{ !empty($item['url']) ? $item['url'] : url()->current() }}"
        }{{ !$loop->last ? ',' : '' }}
        @endforeach
    ]
}
</script>
@endif