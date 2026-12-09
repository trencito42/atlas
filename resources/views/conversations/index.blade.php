@extends('layouts.app')

@section('title', 'Messages - ' . config('product.community.name'))
@section('description', 'View and manage your private messages on ' . config('product.community.name') . '.')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Page Header -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8 mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white mb-2 flex items-center">
                        <i class="material-icons !text-base text-orange-400 mr-3">mail</i>
                        Messages
                    </h1>
                    <p class="text-zinc-400">Your private conversations with community members</p>
                </div>
                <div class="mt-4 sm:mt-0">
                    <a href="{{ route('conversations.create') }}"
                       class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 shadow-lg hover:shadow-orange-500/25">
                        <i class="material-icons !text-base mr-2">add</i>
                        New Message
                    </a>
                </div>
            </div>
        </div>

    <!-- Search and Filters -->
    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 mb-8">
        <form method="GET" class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <input type="text" name="q" value="{{ request('q') }}" 
                       placeholder="Search conversations..." 
                       class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-xl focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
            </div>
            <div class="flex gap-3">
                <button type="submit" class="px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                    <i class="material-icons !text-base mr-2">search</i>Search
                </button>
                <a href="{{ route('conversations.index', ['unread' => 1]) }}" 
                   class="px-6 py-3 {{ request('unread') ? 'bg-orange-500' : 'bg-zinc-700 hover:bg-zinc-600' }} text-white rounded-xl font-medium transition-all duration-200">
                    <i class="material-icons !text-base mr-2">circle</i>Unread
                </a>
            </div>
        </form>
    </div>

    @if($conversations->count() > 0)
        <!-- Conversations List -->
        <div class="grid grid-cols-1 gap-6">
            @foreach($conversations as $conversation)
                @php
                    $otherParticipant = $conversation->participants->where('id', '!=', auth()->id())->first();
                    $latestMessage = $conversation->latestMessage;
                    $currentParticipant = $conversation->participants->where('id', auth()->id())->first();
                    $isUnread = false;
                    if ($conversation->last_message_at && $currentParticipant) {
                        if ($currentParticipant->pivot->last_read_at === null || $currentParticipant->pivot->last_read_at < $conversation->last_message_at) {
                            $isUnread = true;
                        }
                    }
                @endphp
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 hover:border-zinc-700 hover:bg-zinc-900/70 transition-all duration-200 group cursor-pointer"
                     onclick="window.location.href='{{ route('conversations.show', $conversation) }}'">
                    <div class="flex items-center gap-6">
                        <!-- Avatar with online status -->
                        <div class="relative">
                                @if($otherParticipant)
                                    <x-avatar :user="$otherParticipant" size="md" />
                                @else
                                    <img src="{{ asset('images/avatar-default.png') }}" alt="Unknown user" class="w-16 h-16 rounded-2xl border-2 border-zinc-700 group-hover:border-zinc-600 transition-colors" />
                                @endif
                            @if($otherParticipant?->is_online)
                                <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-orange-400 border-2 border-zinc-900 rounded-full animate-pulse"></div>
                            @endif
                        </div>

                        <!-- Conversation Info -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="font-bold text-lg text-white truncate">{{ $conversation->subject }}</h3>
                                @if($isUnread)
                                    <span class="inline-flex items-center px-2 py-1 bg-orange-500/20 border border-orange-500/30 text-orange-400 text-xs font-medium rounded-full">
                                        <div class="w-1.5 h-1.5 bg-orange-400 rounded-full mr-1"></div>New
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 text-sm text-zinc-400 mb-3">
                                @if($otherParticipant)
                                    <x-user-link :user="$otherParticipant" class="hover:underline font-medium" />
                                @else
                                    <span class="font-medium text-zinc-300">Unknown user</span>
                                @endif
                                <span>•</span>
                                @if($latestMessage)
                                    <span>{{ $latestMessage->created_at->diffForHumans() }}</span>
                                @else
                                    <span>No messages</span>
                                @endif
                            </div>

                            @if($latestMessage)
                                <div class="bg-zinc-800/50 border border-zinc-700/50 rounded-xl p-3">
                                    <p class="text-zinc-300 text-sm leading-relaxed break-all truncate">
                                        <span class="font-medium text-orange-400">{{ $latestMessage->user->name }}:</span>
                                        @if(View::exists('components.bbcode.render'))
                                            {!! Str::limit(strip_tags(app(\App\Services\BbcodeService::class)->parse($latestMessage->content)), 120) !!}
                                        @else
                                            {{ Str::limit(strip_tags($latestMessage->content), 120) }}
                                        @endif
                                    </p>
                                </div>
                            @endif
                        </div>

                        <!-- Action indicator -->
                        <div class="flex items-center text-zinc-500 group-hover:text-orange-400 transition-colors">
                            <i class="material-icons !text-lg">chevron_right</i>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        
        <!-- Pagination -->
        @if($conversations->hasPages())
            <div class="mt-8">
                {{ $conversations->links() }}
            </div>
        @endif
    @else
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-12 text-center">
            <i class="material-icons text-zinc-500 !text-5xl mb-6">mail</i>
            <h3 class="text-2xl font-bold text-zinc-400 mb-3">No messages yet</h3>
            <p class="text-zinc-500 text-lg mb-8">Start a conversation with other community members!</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('conversations.create') }}" 
                   class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                    <i class="material-icons !text-base mr-2">add</i>
                    Send Your First Message
                </a>
                <a href="{{ route('members.index') }}" 
                   class="inline-flex items-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-xl font-medium transition-all duration-200">
                    <i class="material-icons !text-base mr-2">group</i>
                    Browse Members
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
