@php
    $recentTopics = \App\Models\Topic::with(['user', 'forum'])
        ->orderBy('updated_at', 'desc')
        ->limit(5)
        ->get();
@endphp

<x-widget-card title="{{ $widget['title'] }}">
    <div class="space-y-3">
        @forelse($recentTopics as $topic)
            <div>
                <a href="{{ route('topics.show', $topic) }}" class="text-sm text-white hover:text-orange-400 transition-colors">
                    {{ $topic->title }}
                </a>
                <div class="text-xs text-zinc-500 flex items-center mt-1">
                    <img src="{{ $topic->user->avatar }}" alt="{{ $topic->user->name }}" class="w-4 h-4 rounded-full mr-1">
                    {{ $topic->user->name }} · {{ $topic->created_at->diffForHumans() }}
                </div>
            </div>
        @empty
            <div class="text-center text-zinc-500 py-3">
                <i class="fas fa-comments mb-2 text-2xl"></i>
                <p class="text-sm">No topics yet</p>
            </div>
        @endforelse
    </div>
    
    <div class="mt-3 pt-3 border-t border-zinc-800">
        <a href="{{ route('forums.index') }}" class="text-xs text-orange-400 hover:text-orange-300 flex items-center justify-center">
            <i class="fas fa-comments mr-1"></i> Browse all forums
        </a>
    </div>
</x-widget-card>