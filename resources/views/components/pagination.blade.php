@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-center gap-1 py-4">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span class="px-3 py-2 rounded-lg bg-zinc-800 text-zinc-500 cursor-not-allowed">&laquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-800 text-white hover:bg-orange-500 hover:text-white transition-colors">&laquo;</a>
        @endif

        {{-- Pagination Elements --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-3 py-2 rounded-lg bg-zinc-800 text-zinc-500">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="px-3 py-2 rounded-lg bg-orange-500 text-white font-bold">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-800 text-white hover:bg-orange-500 hover:text-white transition-colors">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-3 py-2 rounded-lg bg-zinc-900 border border-zinc-800 text-white hover:bg-orange-500 hover:text-white transition-colors">&raquo;</a>
        @else
            <span class="px-3 py-2 rounded-lg bg-zinc-800 text-zinc-500 cursor-not-allowed">&raquo;</span>
        @endif
    </nav>
@endif
