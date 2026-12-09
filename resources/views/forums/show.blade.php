@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4 md:p-6 mb-8">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start">
                    <a href="{{ $forum->server_id ? route('servers.show', $forum->server) : route('forums.index') }}" class="mr-3 md:mr-4 p-2 md:p-3 rounded-xl text-zinc-400 hover:text-orange-400 hover:border-orange-500 transition-all duration-200">
                        <span class="material-icons">arrow_back</span>
                    </a>
                    <div class="flex-1 min-w-0">
                        @if($forum->server_id)
                            <div class="flex flex-col sm:flex-row sm:items-center mb-2">
                                <span class="material-icons text-orange-400 mr-2">dns</span>
                                <span class="text-orange-400 text-xs md:text-sm">Forum for server: <a href="{{ route('servers.show', $forum->server) }}" class="hover:underline font-medium">{{ $forum->server->name }}</a></span>
                            </div>
                        @endif
                        <h1 class="text-xl md:text-2xl lg:text-3xl font-bold text-white flex items-center">
                            {!! $forum->getDefaultIconHtml('text-orange-400 mr-2 md:mr-3', 'text-lg') !!}
                            <span class="truncate">{{ $forum->name }}</span>
                        </h1>
                        @if($forum->description)
                            <p class="text-zinc-400 mt-2 text-sm md:text-base">{{ $forum->description }}</p>
                        @endif
                        @if(($forum->children_count ?? 0) > 0 && is_null($forum->parent_id))
                            <div class="mt-3 p-3 bg-blue-500/20 border border-blue-500/30 rounded-xl">
                                <p class="text-blue-300 text-xs md:text-sm flex items-start">
                                    <span class="material-icons mr-2 mt-0.5 flex-shrink-0">info</span>
                                    <span>Posting is disabled in this category. Please choose a subforum to create a topic.</span>
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                @auth
                    @if(($forum->children_count ?? 0) == 0 || !is_null($forum->parent_id))
                        @can('create-topic', $forum)
                            <a href="{{ route('forums.topics.create', $forum) }}" class="px-4 py-2 md:px-6 md:py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 text-sm md:text-base whitespace-nowrap">
                                <span class="material-icons mr-2">add</span>New Topic
                            </a>
                        @endcan
                    @endif
                @endauth
            </div>
        </div>

        @php
            function getUserRoleColorClass($user) {
                if (!$user || !isset($user->role_color)) return 'text-orange-400';
                return 'text-[' . $user->role_color . ']';
            }
        @endphp

        @if(($forum->children_count ?? 0) > 0 && is_null($forum->parent_id))
            <!-- Category view: show child forums, not topics -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                <h2 class="text-xl font-bold text-white mb-6 flex items-center">
                    <span class="material-icons text-orange-400 mr-3">folder</span>Subforums
                </h2>
                <div class="space-y-4">
                    @foreach($forum->children as $child)
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-orange-500/30 transition-all duration-200 group">
                            <div class="flex items-start justify-between">
                                <!-- Left: Forum info -->
                                <div class="flex items-start min-w-0 flex-1">
                                    <div class="w-12 h-12 bg-orange-500/20 border border-orange-500/30 rounded-xl flex items-center justify-center mr-4 flex-shrink-0 group-hover:bg-orange-500/30 transition-colors">
                                        {!! $child->getDefaultIconHtml('text-orange-400', 'text-base') !!}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-white font-bold text-lg mb-1 flex items-center">
                                            <a href="{{ route('forums.show', $child) }}" class="hover:text-orange-400 transition-colors">{{ $child->name }}</a>
                                            @if($child->children && $child->children->count() > 0)
                                                <span class="ml-2 px-1.5 py-0.5 bg-orange-500/20 text-orange-400 text-xs rounded-md font-medium">
                                                    {{ $child->children->count() }} subforum{{ $child->children->count() > 1 ? 's' : '' }}
                                                </span>
                                            @endif
                                        </h3>
                                        @if($child->description)
                                            <p class="text-zinc-400 text-sm mb-3">{{ $child->description }}</p>
                                        @endif

                                        <!-- Latest activity -->
                                        @if($child->latestTopic)
                                            <div class="flex items-center gap-3">
                                                @php $lp = $child->latestTopic->latestPost; @endphp
                                                @if($lp && $lp->user)
                                                    <x-avatar :user="$lp->user" size="sm" shape="rounded-lg" class="flex-shrink-0" />
                                                @endif
                                                <div class="text-xs min-w-0">
                                                    <div class="truncate max-w-[300px]">
                                                        <a href="{{ route('topics.show', $child->latestTopic) }}" class="text-orange-400 hover:text-orange-300 font-medium">{{ $child->latestTopic->title }}</a>
                                                    </div>
                                                    <div class="text-zinc-500 flex items-center mt-1">
                                                        @if($lp && $lp->user)
                                                            <span>by</span>
                                                            <x-user-link :user="$lp->user" class="font-semibold hover:underline mx-1" />
                                                        @endif
                                                        @if($child->latestTopic->updated_at)
                                                            <span>• {{ $child->latestTopic->updated_at->diffForHumans() }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="text-xs text-zinc-500 bg-zinc-700/50 border border-zinc-600 rounded-lg px-3 py-2 inline-flex items-center">
                                                <span class="material-icons mr-2">info</span>No topics yet
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Stats -->
                                <div class="text-center bg-zinc-700/50 border border-zinc-600 rounded-xl p-3 flex-shrink-0 ml-4">
                                    <div class="text-lg font-bold text-orange-400">{{ $child->getAllTopicsCount() }}</div>
                                    <div class="text-xs text-zinc-400">Topics</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(!is_null($forum->parent_id) && ($forum->children_count ?? 0) > 0)
            <!-- Forum with children: show both child forums and topics -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 mb-8">
                <h2 class="text-lg font-bold text-white mb-4 flex items-center">
                    <span class="material-icons text-orange-400 mr-2">folder_open</span>Subforums
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($forum->children as $child)
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-orange-500/30 hover:bg-zinc-800/70 transition-all duration-200 group">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="w-10 h-10 bg-orange-500/10 border border-orange-500/30 rounded-lg flex items-center justify-center group-hover:bg-orange-500/20 transition-colors">
                                    {!! $child->getDefaultIconHtml('text-orange-400', 'text-lg') !!}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-white font-semibold text-sm group-hover:text-orange-400 transition-colors flex items-center gap-2">
                                        <a href="{{ route('forums.show', $child) }}" class="block truncate">{{ $child->name }}</a>
                                        @if($child->children && $child->children->count() > 0)
                                            <span class="px-1.5 py-0.5 bg-orange-500/20 text-orange-400 text-[10px] rounded-md font-medium whitespace-nowrap">
                                                {{ $child->children->count() }} subforum{{ $child->children->count() > 1 ? 's' : '' }}
                                            </span>
                                        @endif
                                    </h3>
                                    <div class="text-xs text-orange-400 font-medium">{{ $child->getAllTopicsCount() }} topics</div>
                                </div>
                            </div>
                            
                            @if($child->description)
                                <p class="text-zinc-400 text-xs mb-3 line-clamp-2">{{ $child->description }}</p>
                            @endif

                            @if($child->latestTopic)
                                @php $lp = $child->latestTopic->latestPost; @endphp
                                <div class="border-t border-zinc-700/50 pt-3">
                                    <div class="text-xs text-zinc-500 mb-1">Latest activity:</div>
                                    <div class="text-xs">
                                        <a href="{{ route('topics.show', $child->latestTopic) }}" class="text-orange-400 hover:text-orange-300 font-medium truncate block">{{ \Illuminate\Support\Str::limit($child->latestTopic->title, 40) }}</a>
                                        @if($lp && $lp->user)
                                            <div class="text-zinc-500 mt-1">
                                                by <x-user-link :user="$lp->user" class="font-medium hover:underline" /> • {{ $child->latestTopic->updated_at->diffForHumans() }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="border-t border-zinc-700/50 pt-3">
                                    <div class="text-xs text-zinc-600 flex items-center">
                                        <span class="material-icons mr-1" style="font-size: 12px;">info</span>No topics yet
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        
        @if(is_null($forum->parent_id) && ($forum->children_count ?? 0) == 0 || !is_null($forum->parent_id))
            <!-- Topics List -->
            <div class="space-y-3">
                @forelse($topics as $topic)
                    <div class="bg-zinc-900/30 border border-zinc-800/50 rounded-xl p-4 hover:bg-zinc-900/50 hover:border-zinc-700 transition-all duration-200 group">
                        <div class="flex items-center justify-between gap-4">
                            <!-- Left Side: Topic Info -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-2">
                                    <!-- Status badges (more compact) -->
                                    @if($topic->is_sticky)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-orange-500/20 text-orange-300 text-xs font-medium">
                                            <span class="material-icons text-sm mr-1">push_pin</span>Pinned
                                        </span>
                                    @endif
                                    @if($topic->is_locked)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-500/20 text-rose-300 text-xs font-medium">
                                            <span class="material-icons text-sm mr-1">lock</span>Locked
                                        </span>
                                    @endif
                                    @if($topic->is_important)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-yellow-500/20 text-yellow-300 text-xs font-medium">
                                            <span class="material-icons text-sm mr-1">warning</span>Important
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-lg font-semibold text-white group-hover:text-orange-400 mb-1 transition-colors truncate">
                                    <a href="{{ route('topics.show', $topic) }}" class="hover:text-orange-400">{{ $topic->title }}</a>
                                </h3>

                                <div class="flex items-center gap-3 text-xs text-zinc-400">
                                    <div class="flex items-center gap-1">
                                        <span class="material-icons text-zinc-500" style="font-size: 14px;">person</span>
                                        @if($topic->user)
                                            <x-user-link :user="$topic->user" class="font-medium hover:text-orange-400" />
                                        @endif
                                    </div>
                                    <span>•</span>
                                    <span>{{ $topic->created_at->diffForHumans() }}</span>
                                </div>
                            </div>

                            <!-- Right Side: Stats & Latest Activity -->
                            <div class="flex items-center gap-6 text-center">
                                <!-- Compact Stats -->
                                <div class="hidden sm:flex items-center gap-4 text-xs">
                                    <div class="px-2 py-1 bg-zinc-800/50 rounded-lg">
                                        <div class="font-semibold text-white">{{ ($topic->posts_count ?? 1) - 1 }}</div>
                                        <div class="text-zinc-500 text-xs">replies</div>
                                    </div>
                                    <div class="px-2 py-1 bg-zinc-800/50 rounded-lg">
                                        <div class="font-semibold text-white">{{ $topic->views ?? 0 }}</div>
                                        <div class="text-zinc-500 text-xs">views</div>
                                    </div>
                                </div>

                                <!-- Latest Post Info (more compact) -->
                                @if($topic->latestPost && $topic->latestPost->user)
                                    <div class="hidden md:flex items-center gap-2 min-w-0">
                                        <img src="{{ $topic->latestPost->user->avatar_url }}" alt="{{ $topic->latestPost->user->name }}" class="w-8 h-8 rounded-lg border border-zinc-600">
                                        <div class="text-xs text-left min-w-0">
                                            <div class="font-medium text-zinc-300 truncate max-w-[120px]">
                                                <x-user-link :user="$topic->latestPost->user" class="hover:text-orange-400" />
                                            </div>
                                            <div class="text-zinc-500">{{ $topic->latestPost->created_at->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                @else
                                    <div class="hidden md:block text-xs text-zinc-500 w-32">
                                        No replies yet
                                    </div>
                                @endif

                                <!-- Arrow indicator -->
                                <span class="material-icons text-zinc-600 group-hover:text-orange-400 transition-colors">chevron_right</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-zinc-900/30 border border-zinc-800/50 rounded-xl px-6 py-12 text-center">
                        <span class="material-icons text-4xl text-zinc-500 mb-3">forum</span>
                        <h3 class="text-lg font-semibold text-zinc-400 mb-2">No topics yet</h3>
                        <p class="text-zinc-500 text-sm mb-4">Be the first to start a discussion!</p>
                        @auth
                            @can('create-topic', $forum)
                                <a href="{{ route('forums.topics.create', $forum) }}" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-all duration-200">
                                    <span class="material-icons mr-2 text-sm">add</span>Create First Topic
                                </a>
                            @endcan
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-all duration-200">
                                <span class="material-icons mr-2 text-sm">login</span>Login to Create Topic
                            </a>
                        @endauth
                    </div>
                @endforelse
            </div>


            <!-- Forum Stats -->
            <div class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-zinc-900/30 border border-zinc-800/50 rounded-xl p-4 text-center hover:border-orange-500/30 transition-all">
                    <div class="text-2xl font-bold text-orange-400 mb-1">{{ $forum->getAllTopicsCount() }}</div>
                    <div class="text-zinc-400 text-sm">Topics</div>
                </div>
                <div class="bg-zinc-900/30 border border-zinc-800/50 rounded-xl p-4 text-center hover:border-orange-500/30 transition-all">
                    <div class="text-2xl font-bold text-orange-400 mb-1">{{ $forum->getAllPostsCount() }}</div>
                    <div class="text-zinc-400 text-sm">Posts</div>
                </div>
                <div class="bg-zinc-900/30 border border-zinc-800/50 rounded-xl p-4 text-center hover:border-orange-500/30 transition-all">
                    <div class="text-2xl font-bold text-orange-400 mb-1">{{ $membersCount ?? 0 }}</div>
                    <div class="text-zinc-400 text-sm">Members</div>
                </div>
                <div class="bg-zinc-900/30 border border-zinc-800/50 rounded-xl p-4 text-center hover:border-orange-500/30 transition-all">
                    <div class="text-2xl font-bold text-orange-400 mb-1">{{ $onlineCount ?? 0 }}</div>
                    <div class="text-zinc-400 text-sm">Online</div>
                </div>
            </div>

            <!-- Pagination -->
            @if(isset($topics) && $topics->hasPages())
                <div class="mt-8">
                    {{ $topics->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
