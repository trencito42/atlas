@extends('layouts.app')
@section('title','Your Feed')
@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">
  <h1 class="text-2xl font-bold text-white mb-6 flex items-center"><span class="material-icons mr-2">dynamic_feed</span>Your Personalized Feed</h1>
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 space-y-6">
      <div class="bg-zinc-900/60 border border-zinc-800 rounded-2xl p-5">
        <h2 class="text-lg font-semibold text-white mb-4 flex items-center"><span class="material-icons mr-2 text-orange-400">comment</span>Recent Posts</h2>
        @forelse($posts as $p)
          <div class="border-b border-zinc-800/70 last:border-0 py-4">
            <div class="flex items-center justify-between mb-1">
              <a href="{{ route('posts.show', $p) }}" class="text-orange-400 hover:text-orange-300 font-medium line-clamp-1">{{ $p->topic->title }}</a>
              <span class="text-xs text-zinc-500">{{ $p->created_at->diffForHumans() }}</span>
            </div>
            <div class="text-sm text-zinc-300 line-clamp-2">{!! Str::limit(strip_tags(app(\App\Services\BbcodeService::class)->parse($p->content)),180) !!}</div>
            <div class="mt-2 text-xs text-zinc-500 flex items-center gap-2">
              <x-user-link :user="$p->user" />
              <span class="w-1 h-1 rounded-full bg-zinc-600"></span>
              {{ $p->topic->forum->name ?? 'Forum' }}
            </div>
          </div>
        @empty
          <p class="text-sm text-zinc-500">No recent posts from your follows yet.</p>
        @endforelse
      </div>

      <div class="bg-zinc-900/60 border border-zinc-800 rounded-2xl p-5">
        <h2 class="text-lg font-semibold text-white mb-4 flex items-center"><span class="material-icons mr-2 text-orange-400">article</span>New Topics</h2>
        @forelse($topics as $t)
          <div class="border-b border-zinc-800/70 last:border-0 py-4">
            <div class="flex items-center justify-between mb-1">
              <a href="{{ route('topics.show',$t) }}" class="text-orange-400 hover:text-orange-300 font-medium line-clamp-1">{{ $t->title }}</a>
              <span class="text-xs text-zinc-500">{{ $t->created_at->diffForHumans() }}</span>
            </div>
            <div class="text-xs text-zinc-500 flex items-center gap-2">
              <x-user-link :user="$t->user" />
              <span class="w-1 h-1 rounded-full bg-zinc-600"></span>
              {{ $t->forum->name ?? 'Forum' }}
            </div>
          </div>
        @empty
          <p class="text-sm text-zinc-500">No new topics yet.</p>
        @endforelse
      </div>

      <div class="bg-zinc-900/60 border border-zinc-800 rounded-2xl p-5">
        <h2 class="text-lg font-semibold text-white mb-4 flex items-center"><span class="material-icons mr-2 text-orange-400">rss_feed</span>Status Updates</h2>
        @forelse($statuses as $st)
          <div class="border-b border-zinc-800/70 last:border-0 py-4">
            <div class="flex items-center justify-between mb-1">
              <x-user-link :user="$st->user" class="font-medium" />
              <span class="text-xs text-zinc-500">{{ $st->created_at->diffForHumans() }}</span>
            </div>
            <div class="text-sm text-zinc-300"><x-bbcode.render :content="$st->content" /></div>
          </div>
        @empty
          <p class="text-sm text-zinc-500">No recent status updates.</p>
        @endforelse
      </div>
    </div>
    <aside class="space-y-6">
      <div class="bg-zinc-900/60 border border-zinc-800 rounded-2xl p-5">
        <h3 class="text-sm font-semibold text-zinc-300 mb-3 uppercase tracking-wide">Following</h3>
        <div class="flex flex-wrap gap-2">
          @forelse($user->follows()->limit(20)->get() as $fu)
            <div class="px-2 py-1 bg-zinc-800 rounded-lg text-xs text-zinc-300"><x-user-link :user="$fu" /></div>
          @empty
            <p class="text-xs text-zinc-500">You are not following anyone yet.</p>
          @endforelse
        </div>
      </div>
      <div class="bg-zinc-900/60 border border-zinc-800 rounded-2xl p-5">
        <h3 class="text-sm font-semibold text-zinc-300 mb-3 uppercase tracking-wide">Followed Topics</h3>
        <ul class="space-y-2 text-sm">
          @forelse($user->followedTopics()->with('forum')->limit(15)->get() as $ft)
            <li><a href="{{ route('topics.show',$ft) }}" class="text-orange-400 hover:text-orange-300 line-clamp-1">{{ $ft->title }}</a></li>
          @empty
            <li class="text-xs text-zinc-500">No followed topics.</li>
          @endforelse
        </ul>
      </div>
    </aside>
  </div>
</div>
@endsection