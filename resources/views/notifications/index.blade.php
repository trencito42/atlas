@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white mb-2 flex items-center">
                <i class="fas fa-bell text-orange-400 mr-3"></i>
                Notifications
            </h1>
            <p class="text-zinc-400">Stay updated with your activity</p>
        </div>
        <form method="post" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="px-3 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                <i class="fas fa-check-double mr-2"></i>Read All
            </button>
        </form>
    </div>

    @if(session('status'))
        <div class="mb-6 p-4 bg-orange-500/20 text-orange-300 border border-orange-500/30 rounded-xl">
            <i class="fas fa-check-circle mr-2"></i>{{ session('status') }}
        </div>
    @endif

    @forelse($notifications as $n)
        @php
            $data = $n->data;
            $isUnread = !$n->read_at;
            $type = $data['type'] ?? $n->type;
        @endphp
        <div class="mb-4">
            <a href="{{ $data['url'] ?? '#' }}"
               class="block bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 hover:border-zinc-700 hover:bg-zinc-900/70 transition-all duration-200 {{ $isUnread ? 'border-orange-500/30 bg-orange-500/5' : '' }}">
                <div class="flex items-start gap-4">
                    <!-- Notification Icon -->
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center {{ $isUnread ? 'bg-orange-500/20 text-orange-400' : 'bg-zinc-800 text-zinc-500' }}">
                        @if($type === 'topic_replied')
                            <i class="fas fa-reply"></i>
                        @elseif($type === 'pm_received')
                            <i class="fas fa-envelope"></i>
                        @elseif($type === 'mention')
                            <i class="fas fa-at"></i>
                        @elseif($type === 'status_replied')
                            <i class="fas fa-comment"></i>
                        @elseif($type === 'status_liked')
                            <i class="fas fa-heart"></i>
                        @else
                            <i class="fas fa-bell"></i>
                        @endif
                    </div>

                    <!-- Notification Content -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-white font-medium mb-1">{{ $data['message'] ?? $n->type }}</p>
                                <p class="text-zinc-400 text-sm">{{ $n->created_at->diffForHumans() }}</p>
                            </div>
                            @if($isUnread)
                                <span class="w-3 h-3 bg-orange-500 rounded-full"></span>
                            @endif
                        </div>
                    </div>
                </div>
            </a>
        </div>
    @empty
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-12 text-center">
            <i class="fas fa-bell text-zinc-500 text-5xl mb-6"></i>
            <h3 class="text-2xl font-bold text-zinc-400 mb-3">No notifications yet</h3>
            <p class="text-zinc-500 text-lg">You'll see notifications here when there's activity on your content.</p>
        </div>
    @endforelse

    <!-- Pagination -->
    @if($notifications->hasPages())
        <div class="mt-8">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection

