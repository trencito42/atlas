@extends('layouts.app')
@section('title','Following')
@section('content')
<div class="max-w-7xl mx-auto px-4 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2 flex items-center gap-3"><span class="material-icons text-orange-400">rss_feed</span>Following</h1>
        <p class="text-zinc-400">Keep track of your favorite users and topics</p>
    </div>
    
    @if(session('status'))
        <div class="mb-6 bg-orange-500/15 border border-orange-500/30 text-orange-300 px-4 py-3 rounded-xl text-sm">{{ session('status') }}</div>
    @endif
    
    <div class="grid md:grid-cols-2 gap-8">
        <div>
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                <h2 class="text-xl font-semibold text-white mb-4 flex items-center gap-2"><span class="material-icons !text-base text-orange-400">group</span>Users</h2>
                <div class="space-y-4">
                    @forelse($followingUsers as $fu)
                        <div class="flex items-center justify-between bg-zinc-800/50 border border-zinc-700/50 rounded-xl p-4 hover:bg-zinc-800 transition-all">
                            <div class="flex items-center gap-4">
                                <x-avatar :user="$fu" size="md" shape="rounded-xl" />
                                <div>
                                    <a href="{{ route('profile.public',['username'=>$fu->name]) }}" class="text-white font-medium hover:text-orange-400 transition-colors">{{ $fu->name }}</a>
                                    <div class="text-xs text-zinc-500 flex items-center gap-2">
                                        <span class="flex items-center gap-1"><span class="material-icons !text-xs">group</span>{{ $fu->followers_count }} {{ \Illuminate\Support\Str::plural('follower', $fu->followers_count) }}</span>
                                        @if($fu->is_online)
                                            <span class="inline-flex items-center text-orange-400"><span class="w-1.5 h-1.5 bg-orange-400 rounded-full mr-1"></span>Online</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('following.users.unfollow',$fu) }}" onsubmit="return confirm('Unfollow this user?')">
                                @csrf
                                @method('DELETE')
                                <button class="px-4 py-2 text-xs rounded-lg bg-zinc-700/50 hover:bg-red-500/20 hover:text-red-400 text-zinc-300 transition-all border border-zinc-600 hover:border-red-500/30">
                                    <span class="material-icons !text-xs mr-1">person_remove</span>Unfollow
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="flex items-center justify-center py-10 text-zinc-500">
                            <div class="text-center">
                                <div class="w-16 h-16 bg-zinc-800 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <span class="material-icons text-zinc-600">person_off</span>
                                </div>
                                <p>You are not following any users yet.</p>
                            </div>
                        </div>
                    @endforelse
            </div>
            <div class="mt-6">{{ $followingUsers->onEachSide(0)->links() }}</div>
        </div>
        </div>
        <div>
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                <h2 class="text-xl font-semibold text-white mb-4 flex items-center gap-2"><span class="material-icons !text-base text-orange-400">bookmark</span>Topics</h2>
                <div class="space-y-4">
                    @forelse($followingTopics as $ft)
                        <div class="flex items-start justify-between bg-zinc-800/50 border border-zinc-700/50 rounded-xl p-4 gap-4 hover:bg-zinc-800 transition-all">
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('topics.show',$ft) }}" class="text-white font-medium hover:text-orange-400 transition-colors line-clamp-2">{{ $ft->title }}</a>
                                <div class="mt-2 text-xs text-zinc-500 flex items-center gap-2 flex-wrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-1 bg-zinc-700/50 rounded-lg border border-zinc-600/50">
                                        <span class="material-icons !text-xs">forum</span>{{ $ft->forum->name }}
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="material-icons !text-xs">person</span>by <x-user-link :user="$ft->user" />
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="material-icons !text-xs">schedule</span>{{ $ft->created_at->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('following.topics.unfollow',$ft) }}" onsubmit="return confirm('Unfollow this topic?')">
                                @csrf
                            @method('DELETE')
                            <button class="px-4 py-2 text-xs rounded-lg bg-zinc-700/50 hover:bg-red-500/20 hover:text-red-400 text-zinc-300 transition-all border border-zinc-600 hover:border-red-500/30">
                                <span class="material-icons !text-xs mr-1">bookmark_remove</span>Unfollow
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="flex items-center justify-center py-10 text-zinc-500">
                        <div class="text-center">
                            <div class="w-16 h-16 bg-zinc-800 rounded-full flex items-center justify-center mx-auto mb-4">
                                <span class="material-icons text-zinc-600">bookmark_border</span>
                            </div>
                            <p>You are not following any topics yet.</p>
                        </div>
                    </div>
                @endforelse
            </div>
            <div class="mt-6">{{ $followingTopics->onEachSide(0)->links() }}</div>
            </div>
        </div>
</div>
@endsection