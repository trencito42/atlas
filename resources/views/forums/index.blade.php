@extends('layouts.app')

@section('title', 'Forums - ' . config('product.community.name'))
@section('description', 'Join the conversation on ' . config('product.community.name') . ' forums. Discuss games, share strategies, and connect with other players in our gaming community.')

@section('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "DiscussionForumPosting",
  "headline": "{{ config('product.community.name') }} Forums",
  "datePublished": "{{ now()->toIso8601String() }}",
  "description": "Join the conversation on {{ config('product.community.name') }} forums. Discuss games, share strategies, and connect with other players."
}
</script>
@endsection

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">        
        <!-- Header Section -->
        <div class="backdrop-blur-md bg-zinc-900/30 border border-zinc-800/50 rounded-xl p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-white mb-2 flex items-center">
                        <span class="material-icons text-orange-400 mr-3">forum</span>Community Forums
                    </h1>
                    <p class="text-zinc-400 text-sm">Engage in discussions about games, servers, and community topics with fellow members</p>
                </div>
                @auth
                    @role('Admin')
                        <a href="{{ route('admin.forums.create') }}" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-all duration-200">
                            <span class="material-icons mr-2 text-sm">add</span>Create New Forum
                        </a>
                    @endrole
                @endauth
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-9">
                <!-- Chat Box -->
        <div class="mb-8 bg-zinc-900/50 border border-zinc-800 rounded-2xl overflow-hidden">
            <div class="px-6 py-5 border-b border-zinc-800 bg-zinc-800/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-blue-500/20 border border-blue-500/30 rounded-xl flex items-center justify-center">
                        <span class="material-icons text-blue-400 text-lg">chat</span>
                    </div>
                    <h2 class="text-2xl font-bold text-white">Community Chat</h2>
                </div>
            </div>
            <div class="p-4 md:p-6">
                <x-chat-box />
            </div>
        </div>


                <!-- Forums: Categories with Subforums -->
                <div class="space-y-6">
                    @foreach($categories as $category)
                        <div class="backdrop-blur-md bg-zinc-900/30 border border-zinc-800/50 rounded-xl overflow-hidden">
                            <!-- Category Header -->
                            <div class="px-4 py-3 border-b border-zinc-800 bg-zinc-800/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 bg-orange-500/20 rounded-lg flex items-center justify-center">
                                        {!! $category->getDefaultIconHtml('text-orange-400', 'text-base') !!}
                                    </div>
                                    <h2 class="text-lg font-semibold text-white">{{ $category->name }}</h2>
                                </div>
                            </div>

                            <!-- Forums List -->
                            <div class="divide-y divide-zinc-800/50">
                                @php 
                                    // Get properly sorted forums under this category
                                    $forums = $category->children
                                        ->filter(fn($f) => is_null($f->server_id))
                                        ->sortBy('sort_order'); 
                                @endphp
                                @foreach($forums as $forum)
                                    <div class="group hover:bg-zinc-800/20 transition-all duration-200">
                                        <div class="flex items-center justify-between p-4">
                                            <!-- Left: Forum Info -->
                                            <div class="flex items-center gap-3 flex-1 min-w-0">
                                                <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                                                    {!! $forum->getDefaultIconHtml('text-blue-400', 'text-base') !!}
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <h3 class="text-base font-semibold text-white mb-1 group-hover:text-orange-400 transition-colors">
                                                        <a href="{{ route('forums.show', $forum) }}" class="hover:underline">{{ $forum->name }}</a>
                                                    </h3>
                                                    @if($forum->description)
                                                        <p class="text-zinc-400 text-sm mb-2">{{ \Illuminate\Support\Str::limit($forum->description, 80) }}</p>
                                                    @endif
                                                    
                                                    <!-- Show subforums if any -->
                                                    @if($forum->children && $forum->children->count() > 0)
                                                        <div class="mt-3 pt-2 border-t border-zinc-700/30">
                                                            <h4 class="text-xs uppercase font-semibold text-zinc-500 tracking-wide flex items-center mb-2">
                                                                <span class="material-icons text-zinc-600 mr-1" style="font-size: 14px;">subdirectory_arrow_right</span>
                                                                Subforums
                                                            </h4>
                                                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-w-xl">
                                                                @foreach($forum->children->take(3) as $subforum)
                                                                    <a href="{{ route('forums.show', $subforum) }}" class="flex items-center gap-2 px-3 py-1.5 bg-zinc-800/70 rounded-lg hover:bg-zinc-700 transition-colors group">
                                                                        <div class="w-5 h-5 rounded bg-orange-500/20 flex items-center justify-center">
                                                                            {!! $subforum->getDefaultIconHtml('text-orange-400', '!text-[11px]') !!}
                                                                        </div>
                                                                        <span class="text-xs font-medium text-zinc-300 group-hover:text-orange-400 transition-colors truncate">{{ $subforum->name }}</span>
                                                                    </a>
                                                                @endforeach
                                                                @if($forum->children->count() > 3)
                                                                    <a href="{{ route('forums.show', $forum) }}" class="flex items-center justify-center px-3 py-1.5 bg-zinc-800/50 rounded-lg hover:bg-zinc-700 transition-colors">
                                                                        <span class="text-xs text-zinc-500 hover:text-orange-400 transition-colors">+{{ $forum->children->count() - 3 }} more subforums</span>
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Right: Stats & Latest Post (Lazy Loaded) -->
                                            <div class="flex items-center gap-6">
                                                <div class="text-center hidden sm:block">
                                                    <div class="text-base font-semibold text-orange-400" data-forum-topics="{{ $forum->id }}">{{ $forum->topics_count ?? 0 }}</div>
                                                    <div class="text-xs text-zinc-500">topics</div>
                                                </div>

                                                <div class="flex items-center gap-2 min-w-0 hidden md:flex" data-forum-latest="{{ $forum->id }}">
                                                    <div class="w-8 h-8 bg-zinc-700 rounded-lg animate-pulse"></div>
                                                    <div class="text-xs min-w-0">
                                                        <div class="h-3 bg-zinc-700 rounded animate-pulse mb-1 w-20"></div>
                                                        <div class="h-2 bg-zinc-700 rounded animate-pulse w-16"></div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Arrow indicator -->
                                                <span class="material-icons text-zinc-600 group-hover:text-orange-400 transition-colors">chevron_right</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

               
            </div>
            <aside class="lg:col-span-3 space-y-4">
                @php
                    $widgets = collect();
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('sidebar_widgets')) {
                            $widgets = \App\Models\SidebarWidget::query()
                                ->active()
                                ->forLocation('forums')
                                ->orderBy('position')
                                ->get();
                        }
                    } catch (\Throwable $e) {
                        $widgets = collect();
                    }
                @endphp
                @forelse($widgets as $w)
                    <div class="backdrop-blur-md bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 mb-6">
                        @if($w->title)
                            <h3 class="text-white font-bold mb-4 flex items-center">
                                <span class="material-icons text-orange-400 mr-2">star</span>{{ $w->title }}
                            </h3>
                        @endif
                        @switch($w->type)
                            @case('selected_topics')
                                @php $ids = collect($w->settings['topic_ids'] ?? [])->take($w->settings['limit'] ?? 5); @endphp
                                @php $topics = \App\Models\Topic::whereIn('id', $ids)->latest()->get(); @endphp
                                <div class="space-y-3">
                                    @foreach($topics as $t)
                                        <div class="rounded-xl p-3 hover:bg-zinc-800 transition-colors">
                                            <a class="hover:text-orange-300 font-medium hover:underline block" href="{{ route('topics.show', $t) }}">{{ $t->title }}</a>
                                            <div class="text-xs text-zinc-500 mt-1">by <x-user-link :user="$t->user" class="font-medium hover:underline"/> • {{ $t->created_at->diffForHumans() }}</div>
                                        </div>
                                    @endforeach
                                </div>
                                @break
                            @case('latest_topics')
                                @php $limit = (int)($w->settings['limit'] ?? 5); @endphp
                                @php $topics = \App\Models\Topic::latest()->take($limit)->get(); @endphp
                                <div class="space-y-3">
                                    @foreach($topics as $t)
                                        <div class="rounded-xl p-3 hover:bg-zinc-800 transition-colors">
                                            <a class="hover:text-orange-300 font-medium hover:underline block break-all" href="{{ route('topics.show', $t) }}">{{ $t->title }}</a>
                                            <div class="text-xs text-zinc-500 mt-1">by <x-user-link :user="$t->user" class="font-medium hover:underline"/> • {{ $t->created_at->diffForHumans() }}</div>
                                        </div>
                                    @endforeach
                                </div>
                                @break
                            @case('latest_posts')
                                @php $limit = (int)($w->settings['limit'] ?? 5); @endphp
                                @php $posts = \App\Models\Post::latest()->with('topic','user')->take($limit)->get(); @endphp
                                <div class="space-y-3">
                                    @foreach($posts as $p)
                                        <div class=" rounded-xl p-3 hover:bg-zinc-800 transition-colors">
                                            @php
                                                $snippet = \Illuminate\Support\Str::limit(app(\App\Services\BbcodeService::class)->toPlainText($p->content), 100);
                                            @endphp
                                            <div class="text-zinc-300 mb-2">
                                                <a class="hover:text-orange-300 hover:underline break-all" href="{{ route('posts.show', $p) }}">{{ $snippet }}</a>
                                            </div>
                                            <div class="text-xs text-zinc-500">by <x-user-link :user="$p->user" class="font-medium hover:underline"/> • {{ $p->created_at->diffForHumans() }}</div>
                                        </div>
                                    @endforeach
                                </div>
                                @break
                            @case('latest_status_updates')
                                @php $limit = (int)($w->settings['limit'] ?? 5); @endphp
                                @php $statuses = \App\Models\StatusUpdate::with('user')->latest()->take($limit)->get(); @endphp
                                <div class="space-y-3">
                                    @foreach($statuses as $st)
                                        <div class="rounded-xl p-3 hover:bg-zinc-800 transition-colors">
                                            <a href="{{ route('profile.public', $st->user) }}#status-{{ $st->id }}" class="block">
                                                @php
                                                    $plain = app(\App\Services\BbcodeService::class)->toPlainText($st->content);
                                                    $snippet = \Illuminate\Support\Str::limit($plain, 120);
                                                @endphp
                                                <div class="text-sm text-zinc-300 mb-1 break-words hover:text-orange-300 transition-colors">{{ $snippet }}</div>
                                            </a>
                                            <div class="text-xs text-zinc-500 flex items-center gap-1 mt-1">
                                                <x-user-link :user="$st->user" class="font-medium hover:underline"/> • {{ $st->created_at->diffForHumans() }}
                                                <a href="{{ route('profile.public', $st->user) }}#status-{{ $st->id }}" class="ml-auto hover:text-orange-400 transition-colors">
                                                    <span class="material-icons" style="font-size: 14px;">arrow_forward</span>
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @break
                            @case('custom_html')
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    {!! $w->settings['html'] ?? '' !!}
                                </div>
                                @break
                            @case('server_players')
                                @include('forums.widgets.server_players_async', ['w' => $w])
                                @break
                        @endswitch
                    </div>
                @empty
                    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                        <h3 class="text-white font-bold mb-3 flex items-center">
                            <span class="material-icons text-zinc-400 mr-2">settings</span>Forum Sidebar
                        </h3>
                        <p class="text-zinc-400">No widgets configured yet. Contact an admin to set up sidebar content.</p>
                    </div>
                @endforelse
            </aside>
        </div>
        
        
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Collect all forum IDs that need stats loaded
    const forumIds = [];
    document.querySelectorAll('[data-forum-topics]').forEach(el => {
        forumIds.push(parseInt(el.dataset.forumTopics));
    });
    
    if (forumIds.length === 0) return;
    
    // Lazy load forum stats
    const loadForumStats = async () => {
        try {
            const response = await fetch('/api/forum-stats', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ forum_ids: forumIds })
            });
            
            if (!response.ok) return;
            
            const stats = await response.json();
            
            // Update each forum's stats
            Object.keys(stats).forEach(forumId => {
                const forumStats = stats[forumId];
                
                // Update topics count
                const topicsEl = document.querySelector(`[data-forum-topics="${forumId}"]`);
                if (topicsEl && forumStats.topics_count !== undefined) {
                    topicsEl.textContent = forumStats.topics_count;
                }
                
                // Update latest post
                const latestEl = document.querySelector(`[data-forum-latest="${forumId}"]`);
                if (latestEl && forumStats.latest_topic) {
                    const topic = forumStats.latest_topic;
                    const latestPost = forumStats.latest_post || topic; // Use latest post if available, fallback to topic
                    const latestPostUrl = forumStats.latest_post ? `/posts/${forumStats.latest_post.id}` : topic.url;
                    
                    latestEl.innerHTML = `
                        <img src="${latestPost.user.avatar_url}" alt="${latestPost.user.name}" class="w-8 h-8 rounded-lg border border-zinc-600">
                        <div class="text-xs min-w-0">
                            <div class="truncate max-w-[120px]">
                                <a href="${latestPostUrl || '/topics/' + topic.id}" class="text-orange-400 hover:text-orange-300 font-medium">
                                    ${topic.title.length > 20 ? topic.title.substring(0, 20) + '...' : topic.title}
                                </a>
                            </div>
                            <div class="text-zinc-500 mt-1">
                                <span class="font-medium hover:text-orange-400" style="${latestPost.user.group_color ? 'color: ' + latestPost.user.group_color : ''}">${latestPost.user.name}</span>
                                <div>${latestPost.created_at}</div>
                            </div>
                        </div>
                    `;
                } else if (latestEl) {
                    // No latest topic
                    latestEl.innerHTML = `
                        <div class="w-8 h-8 bg-zinc-800 rounded-lg flex items-center justify-center">
                            <span class="material-icons text-zinc-600 !text-sm">forum</span>
                        </div>
                        <div class="text-xs text-zinc-500">No topics yet</div>
                    `;
                }
            });
        } catch (error) {
            console.error('Failed to load forum stats:', error);
        }
    };
    
    // Use Intersection Observer for better performance
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    loadForumStats();
                    observer.disconnect(); // Load once
                }
            });
        }, { threshold: 0.1 });
        
        // Observe the first forum element
        const firstForum = document.querySelector('[data-forum-topics]');
        if (firstForum) {
            observer.observe(firstForum);
        }
    } else {
        // Fallback for older browsers
        setTimeout(loadForumStats, 1000);
    }
});
</script>
@endsection
