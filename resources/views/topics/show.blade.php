@extends('layouts.app')

@section('title', $topic->title)

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Topic Header -->
    <div class="backdrop-blur-md bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8 mb-8">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 lg:gap-6">
            <div class="flex-1 min-w-0">
                <!-- Topic Badges -->
                <div class="flex flex-wrap items-center gap-2 md:gap-3 mb-4">
                    @if($topic->is_sticky)
                        <span class="inline-flex items-center px-2 py-1 md:px-3 md:py-1.5 bg-orange-500/20 text-orange-400 border border-orange-500/30 rounded-lg md:rounded-xl text-xs md:text-sm font-medium">
                            <span class="material-icons mr-1 md:mr-2">push_pin</span>Pinned
                        </span>
                    @endif
                    @if($topic->is_locked)
                        <span class="inline-flex items-center px-2 py-1 md:px-3 md:py-1.5 bg-red-500/20 text-red-400 border border-red-500/30 rounded-lg md:rounded-xl text-xs md:text-sm font-medium">
                            <span class="material-icons mr-1 md:mr-2">lock</span>Locked
                        </span>
                    @endif
                </div>

                <!-- Topic Title -->
                <h1 class="text-xl md:text-2xl lg:text-3xl font-bold text-white mb-4 md:mb-6 leading-tight flex items-center gap-3">{{ $topic->title }}
                    @if($topic->best_post_id)
                        <span class="inline-flex items-center px-2 py-1 bg-orange-500/20 text-orange-300 border border-orange-500/30 rounded-lg text-xs font-medium" title="This topic has a best answer"><i class="material-icons !text-xs mr-1">check_circle</i>Answered</span>
                    @endif
                </h1>

                <!-- Topic Meta -->
                <div class="flex flex-wrap items-center gap-3 md:gap-6 text-xs md:text-sm text-zinc-400">
                    <div class="flex items-center gap-1 md:gap-2">
                        <span class="material-icons text-xs">person</span>
                        <span class="hidden sm:inline">Started by</span>
                        @if($topic->user)
                            <x-user-link :user="$topic->user" class="hover:underline" />
                        @endif
                    </div>
                    <div class="flex items-center gap-1 md:gap-2">
                        <span class="material-icons text-xs">schedule</span>
                        <span class="hidden md:inline">{{ $topic->created_at->format('M j, Y \a\t g:i A') }}</span>
                        <span class="md:hidden">{{ $topic->created_at->format('M j, Y') }}</span>
                    </div>
                    <div class="flex items-center gap-1 md:gap-2">
                        <span class="material-icons text-xs">forum</span>
                        <span>{{ ($topic->posts_count ?? 1) - 1 }}</span>
                        <span class="hidden sm:inline">replies</span>
                    </div>
                    <div class="flex items-center gap-1 md:gap-2">
                        <span class="material-icons text-xs">visibility</span>
                        <span>{{ $topic->views ?? 0 }}</span>
                        <span class="hidden sm:inline">views</span>
                    </div>
                </div>
            </div>

            <!-- Topic Actions -->
            <div class="flex md:flex-row sm:flex-col items-end gap-3">
            @auth
                <div>
                @if(!auth()->user()->isFollowingTopic($topic))
                    <form method="POST" action="{{ route('topics.follow',$topic) }}" class="inline">
                        @csrf
                        <button class="px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-200 rounded-xl text-sm inline-flex items-center"><i class="material-icons !text-base mr-1">bookmark_add</i>Follow</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('topics.unfollow',$topic) }}" class="inline">
                        @csrf
                        @method('DELETE')
                        <button class="px-4 py-2 bg-orange-600/20 hover:bg-orange-600/30 text-orange-300 border border-orange-500/30 rounded-xl text-sm inline-flex items-center"><i class="material-icons !text-base mr-1">bookmark_remove</i>Following</button>
                    </form>
                @endif
                </div>
            @endauth
            @if(auth()->user() && (auth()->user()->can('update', $topic) || auth()->user()->can('delete', $topic) || auth()->user()->can('moderate', $topic->forum)))
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open"
                            class="px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-xl font-medium transition-all duration-200 flex items-center">
                        <span class="material-icons mr-2">settings</span>Moderate
                        <span class="material-icons ml-2 text-xs">expand_more</span>
                    </button>

                    <div x-show="open" @click.away="open = false" x-transition
                         class="absolute right-0 mt-2 w-48 bg-zinc-800 border border-zinc-800 rounded-xl shadow-lg z-50">
                        @can('update', $topic)
                            <a href="{{ route('topics.edit', $topic) }}"
                               class="flex items-center px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors">
                                <span class="material-icons mr-3 w-4">edit</span>Edit Topic
                            </a>
                        @endcan

                        @can('moderate', $topic->forum)
                            @if(!$topic->is_locked)
                                <form method="POST" action="{{ route('topics.update', $topic) }}" class="block">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="title" value="{{ $topic->title }}">
                                    <input type="hidden" name="is_locked" value="1">
                                    <input type="hidden" name="is_sticky" value="{{ $topic->is_sticky ? 1 : 0 }}">
                                    <button type="submit" class="w-full flex items-center px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors text-left">
                                        <span class="material-icons mr-3 w-4">lock</span>Lock Topic
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('topics.update', $topic) }}" class="block">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="title" value="{{ $topic->title }}">
                                    <input type="hidden" name="is_locked" value="0">
                                    <input type="hidden" name="is_sticky" value="{{ $topic->is_sticky ? 1 : 0 }}">
                                    <button type="submit" class="w-full flex items-center px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors text-left">
                                        <i class="material-icons !text-base mr-3 w-4">lock_open</i>Unlock Topic
                                    </button>
                                </form>
                            @endif

                            @if(!$topic->is_sticky)
                                <form method="POST" action="{{ route('topics.update', $topic) }}" class="block">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="title" value="{{ $topic->title }}">
                                    <input type="hidden" name="is_sticky" value="1">
                                    <input type="hidden" name="is_locked" value="{{ $topic->is_locked ? 1 : 0 }}">
                                    <button type="submit" class="w-full flex items-center px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors text-left">
                                        <i class="material-icons !text-base mr-3 w-4">push_pin</i>Pin Topic
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('topics.update', $topic) }}" class="block">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="title" value="{{ $topic->title }}">
                                    <input type="hidden" name="is_sticky" value="0">
                                    <input type="hidden" name="is_locked" value="{{ $topic->is_locked ? 1 : 0 }}">
                                    <button type="submit" class="w-full flex items-center px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors text-left">
                                        <i class="material-icons !text-base mr-3 w-4">push_pin</i>Unpin Topic
                                    </button>
                                </form>
                            @endif
                        @endcan

                        @can('delete', $topic)
                            <div class="border-t border-zinc-800"></div>
                            <form method="POST" action="{{ route('topics.destroy', $topic) }}" class="block">
                                @csrf
                                @method('DELETE')
                                <button type="submit" onclick="return confirm('Are you sure you want to delete this topic?')"
                                        class="w-full flex items-center px-4 py-3 text-sm text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-colors text-left">
                                    <i class="material-icons !text-base mr-3 w-4">delete</i>Delete Topic
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endif
            </div>
        </div>
    </div>

    <!-- Posts -->
    <div class="space-y-6">
        @forelse($posts as $post)
            <div id="post-{{ $post->id }}" class="backdrop-blur-md bg-zinc-900/50 border border-zinc-800 rounded-2xl relative @if($post->is_best_answer) ring-2 ring-orange-500/60 shadow-[0_0_0_1px_rgba(16,185,129,0.3)] @endif">
                <div class="flex flex-col lg:flex-row">
                    <!-- User Info Panel (Left) -->
                    <div class="hidden lg:block lg:w-80 bg-zinc-800/30 border-b lg:border-b-0 lg:border-r border-zinc-800 p-3 md:p-4 lg:p-6">
                        <!-- Cover Image -->
                        @if(!empty($post->user->cover_image))
                            <div class="relative h-32 -mb-28 md:h-64 md:-mb-48 rounded-xl overflow-hidden">
                          <img src="{{ asset('' . $post->user->cover_image) }}"
                              alt="Cover"
                              class="w-full h-full object-cover">
                          <div class="absolute inset-0 bg-gradient-to-t from-zinc-900 to-transparent"></div>
                            </div>
                        @endif

                        <!-- Avatar and Basic Info -->
                        <div class="flex flex-col items-center text-center mb-6">
                                    @if($post->user->member_title)
                                        <div class="text-xs text-zinc-400 italic mb-1 z-[9000]">{{ $post->user->member_title }}</div>
                                    @endif
                            <div class="relative mb-4">
                                <x-avatar :user="$post->user" size="topic" />
                            </div>

                            <!-- Favorite Achievement and Badge -->



                            <div class="space-y-2">
                                <div class="flex flex-col items-center gap-2 z-[900] relative">
                                    <div class="flex items-center gap-2">
                                        <x-user-link :user="$post->user" class="text-base md:text-lg font-bold hover:underline" />
                                    </div>
                                    <!-- Grouped User Info: Badges, Rank, Group -->
                                    <div class="flex items-center gap-2 flex-wrap flex-col">
                                        @if($post->user->primaryGroup())
                                            {!! $post->user->primaryGroup()->styled_name !!}
                                        @endif
                                        
                                       @if($post->user->favoriteAchievement)
                                <div class="flex items-center flex-col justify-center gap-4 mb-3">
                                    <div class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-medium"
                                         style="background-color: {{ $post->user->favoriteAchievement->color }}20; color: {{ $post->user->favoriteAchievement->color }}; border: 1px solid {{ $post->user->favoriteAchievement->color }}40;"
                                         title="{{ $post->user->favoriteAchievement->description }}">
                                        @if($post->user->favoriteAchievement->icon)
                                            <i class="{{ $post->user->favoriteAchievement->icon }} mr-1"></i>
                                        @endif
                                        {{ $post->user->favoriteAchievement->name }}
                                    </div>
                                </div>
                            @endif 
                                        @if($post->user->favoriteBadge)
                                            <div class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-medium "
                                                 title="{{ $post->user->favoriteBadge->description }}">
                                                <img src="{{ $post->user->favoriteBadge->image_path }}" alt="{{ $post->user->favoriteBadge->name }}" class="h-[42px] mr-1 object-contain">
                                                
                                            </div>
                                        @endif
                                    </div>
                                    @if($post->user->playing_server)
                                        {{-- Playing server indicator moved into Steam box below --}}
                                    @endif

                                </div>
                            </div>
                        </div>
                        
                        <!-- Steam Integration -->
                        @if(!empty($post->user->steam_id))
                            <div class="bg-zinc-800/50 border border-zinc-800 rounded-lg p-2 mb-4">
                                <div class="flex items-center gap-2">
                                    <img src="{{ $post->user->steam_avatar ?? $post->user->avatar_url }}" alt="{{ $post->user->steam_username ?? $post->user->name }}" class="w-6 h-6 object-cover rounded border border-zinc-800 flex-shrink-0" />
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-medium text-white truncate">
                                            {{ $post->user->steam_username ?? $post->user->name }}
                                        </div>
                                        @if($post->user->playing_server_fresh && in_array($post->user->playing_server_fresh->game_type, ['cs16', 'cs2']))
                                            <div class="text-[11px] text-zinc-400 uppercase tracking-wide">Currently playing on:</div>
                                            <div class="mt-1">
                                                <x-playing-server :server="$post->user->playing_server_fresh" size="sm" />
                                            </div>
                                        @endif
                                    </div>
                                    <i class="fab fa-steam text-blue-400 text-sm"></i>
                                </div>
                            </div>
                        @endif

                        <!-- Minecraft Integration -->
                        @if(!empty($post->user->minecraft_uuid))
                            <div class="bg-zinc-800/50 border border-zinc-800 rounded-lg p-2 mb-4">
                                <div class="flex items-center gap-2">
                                    <img src="{{ $post->user->avatar_url }}" alt="{{ $post->user->minecraft_username ?? $post->user->name }}" class="w-6 h-6 object-cover rounded border border-zinc-800 flex-shrink-0" />
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-medium text-white truncate">
                                            {{ $post->user->minecraft_username ?? $post->user->name }}
                                        </div>
                                        @if($post->user->playing_server_fresh && $post->user->playing_server_fresh->game_type === 'minecraft')
                                            <div class="text-[11px] text-zinc-400 uppercase tracking-wide">Currently playing on:</div>
                                            <div class="mt-1">
                                                <x-playing-server :server="$post->user->playing_server_fresh" size="sm" />
                                            </div>
                                        @endif
                                    </div>
                                    <i class="material-icons text-green-400 text-sm">sports_esports</i>
                                </div>
                            </div>
                        @endif

                        <!-- User Stats -->
                        <div class="grid grid-cols-2 gap-3 text-center">
                            <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                <div class="text-lg font-bold text-white">{{ $post->user->posts()->count() }}</div>
                                <div class="text-xs text-zinc-400">Posts</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                <div class="text-lg font-bold text-white">{{ $post->user->topics()->count() }}</div>
                                <div class="text-xs text-zinc-400">Topics</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                <div class="text-lg font-bold text-white">{{ $post->user->achievements()->count() }}</div>
                                <div class="text-xs text-zinc-400">Achievements</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                <div class="text-lg font-bold text-white">{{ $post->user->created_at->format('M Y') }}</div>
                                <div class="text-xs text-zinc-400">Joined</div>
                            </div>
                        </div>

                        <!-- Level Card -->
                        @if($post->user->level)
                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-3 mt-3 min-w-[200px]">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-lg"
                                         style="background-color: {{ $post->user->level->color }}20; color: {{ $post->user->level->color }}; border: 1px solid {{ $post->user->level->color }}30;">
                                        <span class="material-icons mr-1 !text-xs">{{ $post->user->level->icon }}</span>
                                        {{ $post->user->level->name }}
                                    </span>
                                    <div class="text-right">
                                        <div class="text-white text-xs font-medium">{{ $post->user->total_xp ?? 0 }} XP</div>
                                        <div class="text-zinc-400 text-xs">Total</div>
                                    </div>
                                </div>
                                @php
                                    $nextLevel = \App\Models\Level::where('min_xp', '>', $post->user->level->min_xp)->orderBy('min_xp')->first();
                                    $currentLevelMin = $post->user->level->min_xp;
                                    $nextLevelMin = $nextLevel ? $nextLevel->min_xp : $post->user->level->max_xp ?? $currentLevelMin + 1000;
                                    $progressPercent = $nextLevelMin > $currentLevelMin ? min(100, (($post->user->total_xp - $currentLevelMin) / ($nextLevelMin - $currentLevelMin)) * 100) : 100;
                                @endphp
                                @if($nextLevel)
                                    <div class="mb-2">
                                        <div class="w-full bg-zinc-800 rounded-full h-1.5">
                                            <div class="bg-orange-500 h-1.5 rounded-full transition-all duration-300"
                                                 style="width: {{ $progressPercent }}%"></div>
                                        </div>
                                        <div class="flex justify-between text-xs text-zinc-500 mt-1">
                                            <span>{{ $currentLevelMin }}</span>
                                            <span>{{ $nextLevelMin }}</span>
                                        </div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-zinc-400 text-xs">Next: {{ $nextLevel->name }}</div>
                                        <div class="text-zinc-500 text-xs">{{ $nextLevelMin - $post->user->total_xp }} XP needed</div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Post Content (Right) -->
                    <div class="flex-1 flex flex-col">
                        <!-- Post Header -->
                        <div class="bg-zinc-800/30 border-b border-zinc-800 px-6 py-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="text-zinc-400 text-sm">{{ $post->created_at->format('M j, Y \\a\\t g:i A') }}</div>
                                    @if($loop->first)
                                        <span class="px-3 py-1 bg-orange-500/20 text-orange-400 border border-orange-500/30 rounded-lg text-xs font-medium">
                                            Original Post
                                        </span>
                                    @endif
                                    @if($post->is_best_answer)
                                        <span class="px-3 py-1 bg-orange-600/30 text-orange-300 border border-orange-500/40 rounded-lg text-xs font-medium flex items-center"><i class="material-icons !text-xs mr-1">check_circle</i>Best Answer</span>
                                    @endif
                                </div>
                                <a href="#post-{{ $post->id }}"
                                   class="text-zinc-500 hover:text-orange-400 text-sm transition-colors"
                                   onclick="copyPostLink({{ $post->id }})"
                                   title="Click to copy link to this post">
                                    #{{ $loop->iteration }}
                                </a>
                            </div>
                        </div>

                        <!-- Mobile Author Summary -->
                        <div class="lg:hidden px-6 py-4 border-b border-zinc-800/50">
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$post->user" size="post" shape="rounded-xl" />
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <x-user-link :user="$post->user" class="font-semibold text-white hover:underline" />
                                    </div>
                                    @if($post->user->member_title)
                                        <div class="text-xs text-zinc-400 italic truncate">{{ $post->user->member_title }}</div>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-3 space-y-2">
                                @if($post->user->primaryGroup())
                                    <div class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium"
                                         style="background-color: {{ $post->user->primaryGroup()->color }}20; color: {{ $post->user->primaryGroup()->color }}; border: 1px solid {{ $post->user->primaryGroup()->color }}40;">
                                        {{ $post->user->primaryGroup()->name }}
                                    </div>
                                @endif

                                @if($post->user->favoriteAchievement)
                                    <div class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium"
                                         style="background-color: {{ $post->user->favoriteAchievement->color }}20; color: {{ $post->user->favoriteAchievement->color }}; border: 1px solid {{ $post->user->favoriteAchievement->color }}40;"
                                         title="{{ $post->user->favoriteAchievement->description }}">
                                        @if($post->user->favoriteAchievement->icon)
                                            <i class="{{ $post->user->favoriteAchievement->icon }} mr-1"></i>
                                        @endif
                                        {{ $post->user->favoriteAchievement->name }}
                                    </div>
                                @endif
                                @if($post->user->favoriteBadge)
                                    <div>
                                        <img src="{{ $post->user->favoriteBadge->image_path }}" alt="{{ $post->user->favoriteBadge->name }}" title="{{ $post->user->favoriteBadge->name }}" />
                                    </div>
                                @endif

                                @if($post->user->playing_server)
                                    {{-- Playing server indicator moved into Steam box --}}
                                @endif

                                @if($post->user->level)
                                    <details class="mt-1">
                                        <summary class="text-xs text-zinc-400 cursor-pointer select-none">View level</summary>
                                        <div class="mt-2">
                                            <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-3 w-full">
                                                <div class="flex items-center justify-between mb-2">
                                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-lg"
                                                         style="background-color: {{ $post->user->level->color }}20; color: {{ $post->user->level->color }}; border: 1px solid {{ $post->user->level->color }}30;">
                                                        <span class="material-icons mr-1 !text-xs">{{ $post->user->level->icon }}</span>
                                                        {{ $post->user->level->name }}
                                                    </span>
                                                    <div class="text-right">
                                                        <div class="text-white text-xs font-medium">{{ $post->user->total_xp ?? 0 }} XP</div>
                                                        <div class="text-zinc-400 text-xs">Total</div>
                                                    </div>
                                                </div>
                                                @php
                                                    $nextLevel = \App\Models\Level::where('min_xp', '>', $post->user->level->min_xp)->orderBy('min_xp')->first();
                                                    $currentLevelMin = $post->user->level->min_xp;
                                                    $nextLevelMin = $nextLevel ? $nextLevel->min_xp : $post->user->level->max_xp ?? $currentLevelMin + 1000;
                                                    $progressPercent = $nextLevelMin > $currentLevelMin ? min(100, (($post->user->total_xp - $currentLevelMin) / ($nextLevelMin - $currentLevelMin)) * 100) : 100;
                                                @endphp
                                                @if($nextLevel)
                                                    <div class="mb-2">
                                                        <div class="w-full bg-zinc-800 rounded-full h-1.5">
                                                            <div class="bg-orange-500 h-1.5 rounded-full transition-all duration-300"
                                                                 style="width: {{ $progressPercent }}%"></div>
                                                        </div>
                                                        <div class="flex justify-between text-xs text-zinc-500 mt-1">
                                                            <span>{{ $currentLevelMin }}</span>
                                                            <span>{{ $nextLevelMin }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="text-center">
                                                        <div class="text-zinc-400 text-xs">Next: {{ $nextLevel->name }}</div>
                                                        <div class="text-zinc-500 text-xs">{{ $nextLevelMin - $post->user->total_xp }} XP needed</div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </details>
                                @endif

                                <details class="mt-1">
                                    <summary class="text-xs text-zinc-400 cursor-pointer select-none">View stats</summary>
                                    <div class="grid grid-cols-2 gap-3 text-center mt-2">
                                        <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                            <div class="text-lg font-bold text-white">{{ $post->user->posts()->count() }}</div>
                                            <div class="text-xs text-zinc-400">Posts</div>
                                        </div>
                                        <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                            <div class="text-lg font-bold text-white">{{ $post->user->topics()->count() }}</div>
                                            <div class="text-xs text-zinc-400">Topics</div>
                                        </div>
                                        <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                            <div class="text-lg font-bold text-white">{{ $post->user->achievements()->count() }}</div>
                                            <div class="text-xs text-zinc-400">Achievements</div>
                                        </div>
                                        <div class="bg-zinc-800/50 border border-zinc-800 rounded-xl p-3">
                                            <div class="text-lg font-bold text-white">{{ $post->user->created_at->format('M Y') }}</div>
                                            <div class="text-xs text-zinc-400">Joined</div>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        </div>

                        <!-- Post Content -->
                        @php
                            $bgCosmetic = $post->user->equippedCosmetic('profile_background');
                        @endphp
                        <div class="flex-1 p-6 break-all relative @if($bgCosmetic && !empty($bgCosmetic->data['style'])) has-cosmetic-bg @endif">
                            @if($bgCosmetic && !empty($bgCosmetic->data['style']))
                                <div class="absolute inset-0 opacity-10 pointer-events-none rounded-2xl" style="{!! e($bgCosmetic->data['style']) !!}"></div>
                            @endif
                            <div class="prose prose-invert max-w-none text-zinc-200 break-all relative z-10">
                                {!! app(\App\Services\BbcodeService::class)->parse($post->content) !!}
                            </div>

                            <!-- Post Attachments -->
                            @if($post->attachments->count() > 0)
                                <div class="mt-4 relative z-10">
                                    <x-attachments :attachments="$post->attachments" />
                                </div>
                            @endif
                        </div>

                        <!-- Post Actions -->
                        @auth
                            <div class="bg-zinc-800/30 border-t border-zinc-800 px-6 py-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-4">
                                        @if(!$topic->is_locked || auth()->user()->can('moderate', $topic->forum))
                                            <button type="button" onclick='quotePost({{ $post->id }}, @json($post->user->name), @json($post->content))'
                                                    class="text-zinc-400 hover:text-orange-400 text-sm transition-colors">
                                                <i class="material-icons !text-base mr-1">format_quote</i>Quote
                                            </button>
                                        @endif
                                            @php
                                                $canLike = false;
                                                if(auth()->check()){
                                                    $isOwn = ($post->user_id === auth()->id());
                                                    $canLike = $isOwn ? auth()->user()->hasGroupPermission('can_like_own_posts') : auth()->user()->hasGroupPermission('can_like_posts');
                                                }
                                            @endphp
                                            @if($canLike)
                                                <div x-data="{ liked: {{ auth()->check() && $post->relationLoaded('likes') && $post->likes->isNotEmpty() ? 'true' : 'false' }}, count: {{ (int)($post->like_count ?? 0) }}, busy: false }">
                                                    <button @click="if(busy) return; busy=true; fetch(liked ? '{{ route('posts.unlike', $post) }}' : '{{ route('posts.like', $post) }}', { method: liked ? 'DELETE' : 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } }).then(res => res.json()).then(data => { if(data && data.success){ liked = !liked; if(typeof data.like_count !== 'undefined'){ count = data.like_count; } else { count = Math.max(0, count + (liked ? 1 : -1)); } } }).catch(() => {}).finally(() => busy=false)"
                                                            class="inline-flex items-center text-sm transition-colors"
                                                            :class="liked ? 'text-orange-400 hover:text-orange-300' : 'text-zinc-400 hover:text-orange-400'">
                                                        <i class="material-icons !text-base" x-text="liked ? 'favorite' : 'favorite_border'"></i>
                                                        <span class="ml-2" x-text="count"></span>
                                                    </button>
                                                </div>
                                            @endif

                                    </div>
                                    <div class="flex items-center gap-3">
                                        @if(auth()->user() && (auth()->user()->can('update', $post) || auth()->user()->can('delete', $post)))
                                            <div class="relative" x-data="{ open: false }">
                                                <button @click="open = !open"
                                                        class="text-zinc-400 hover:text-white text-sm transition-colors flex items-center">
                                                    <i class="material-icons !text-base">more_vert</i>
                                                </button>

                                                <div x-show="open" @click.away="open = false" x-transition
                                                     class="absolute right-0 mt-2 w-40 bg-zinc-800 border border-zinc-800 rounded-xl shadow-lg z-[100]">
                                                    @can('update', $post)
                                                        <a href="{{ route('posts.edit', $post) }}"
                                                           class="flex items-center px-4 py-3 text-sm text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors">
                                                            <i class="material-icons !text-base mr-3 w-4">edit</i>Edit
                                                        </a>
                                                    @endcan
                                                    @can('delete', $post)
                                                        <form method="POST" action="{{ route('posts.destroy', $post) }}" class="block">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" onclick="return confirm('Are you sure?')"
                                                                    class="w-full flex items-center px-4 py-3 text-sm text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-colors text-left">
                                                                <i class="material-icons !text-base mr-3 w-4">delete</i>Delete
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </div>
                                        @endif
                                        @auth
                                            @php $canMarkBest = (auth()->id() === $topic->user_id) || auth()->user()->can('moderate',$topic->forum); @endphp
                                            @if(!$loop->first && $canMarkBest)
                                                @if(!$post->is_best_answer)
                                                    <form method="POST" action="{{ route('posts.best.mark',$post) }}" class="inline">
                                                        @csrf
                                                        <button class="text-orange-400 hover:text-orange-300 text-sm flex items-center" title="Mark as Best Answer"><i class="material-icons !text-base mr-1">check_circle</i>Best</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('posts.best.unmark',$post) }}" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="text-orange-400 hover:text-orange-300 text-sm flex items-center" title="Remove Best Answer"><i class="material-icons !text-base mr-1">cancel</i>Unmark</button>
                                                    </form>
                                                @endif
                                            @endif
                                        @endauth
                                    </div>
                                </div>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-12 text-center">
                <i class="material-icons text-zinc-500 !text-5xl mb-6">chat_bubble</i>
                <h3 class="text-2xl font-bold text-zinc-400 mb-3">No Posts Yet</h3>
                <p class="text-zinc-500 text-lg">Be the first to reply to this topic!</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($posts->hasPages())
        <div class="mt-8">
            {{ $posts->links('components.pagination') }}
        </div>
    @endif

    <!-- Reply Form -->
    @auth
        @if(!$topic->is_locked || auth()->user()->can('moderate', $topic->forum))
            <div class="mt-8 bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                @if($topic->is_locked && auth()->user()->can('moderate', $topic->forum))
                    <div class="mb-4 p-3 bg-amber-500/20 border border-amber-500/30 rounded-xl">
                        <p class="text-amber-300 text-sm flex items-center">
                            <i class="material-icons !text-base mr-2">lock</i>
                            This topic is locked, but you can reply as a moderator.
                        </p>
                    </div>
                @endif
                <h3 class="text-2xl font-bold text-white mb-6">Post a Reply</h3>
                <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="topic_id" value="{{ $topic->id }}">

                    <div class="mb-6">
                        <label class="block text-lg font-medium text-white mb-3">Your Reply</label>
                        <x-bbcode.toolbar :for="'reply-content'" />
                        <textarea name="content" id="reply-content" rows="8" required
                                  class="w-full bg-zinc-800 border border-zinc-800 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all resize-none"
                                  placeholder="Write your reply...">{{ old('content') }}</textarea>
                    </div>

                    <!-- Attachment Upload -->
                    @if(auth()->user() && auth()->user()->canUploadAttachments())
                        <div class="mb-6">
                            <label class="block text-lg font-medium text-white mb-3">
                                <i class="material-icons mr-1 align-middle">attach_file</i>Attachments
                            </label>
                            <x-attachments :attachments="null" :editable="true" />
                        </div>
                    @endif

                    <div class="flex justify-end">
                        <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                            <i class="material-icons !text-base mr-2">reply</i>Post Reply
                        </button>
                    </div>
                </form>
            </div>
        @else
            <div class="mt-8 bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8 text-center">
                <i class="material-icons text-zinc-500 !text-4xl mb-6">lock</i>
                <h3 class="text-xl font-bold text-zinc-400 mb-3">Topic Locked</h3>
                <p class="text-zinc-500 text-lg">This topic has been locked and no new replies can be posted.</p>
            </div>
        @endif
    @else
        <div class="mt-8 bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8 text-center">
            <h3 class="text-xl font-bold text-zinc-400 mb-3">Join the Discussion</h3>
            <p class="text-zinc-500 text-lg mb-6">You need to be logged in to post a reply.</p>
            <a href="{{ route('login') }}" class="inline-flex items-center px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                <i class="material-icons !text-base mr-2">login</i>Login to Reply
            </a>
        </div>
    @endauth
</div>

<script>
function quotePost(postId, username, content) {
    const textarea = document.getElementById('reply-content');
    const body = content ? `\n${content}\n` : '';
    const quote = `[quote="${username}"]${body}[/quote]\n\n`;
    // Prepend quote to existing text and focus
    textarea.value = quote + (textarea.value || '');
    textarea.focus();
    // Place cursor after the quote
    textarea.setSelectionRange(quote.length, quote.length);
}

function copyPostLink(postId) {
    const url = `${window.location.origin}/posts/${postId}`;
    navigator.clipboard.writeText(url).then(() => {
        // Show a brief success message
        const link = document.querySelector(`a[href="#post-${postId}"]`);
        const originalText = link.textContent;
        link.textContent = 'Copied!';
        link.classList.add('text-orange-400');
        setTimeout(() => {
            link.textContent = originalText;
            link.classList.remove('text-orange-400');
        }, 1000);
    }).catch(() => {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = url;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
    });
}

// Attach mentions dropdown to reply textarea
document.addEventListener('DOMContentLoaded', function(){
    try{
        const canMention = {{ auth()->check() ? 'true' : 'false' }};
        if (typeof attachMentionAutocomplete === 'function') {
            attachMentionAutocomplete('reply-content', { canMention });
        }
    }catch(e){}

    // Autosave reply draft per-topic
    const reply = document.getElementById('reply-content');
    if(reply){
        const key = 'draft.reply.topic.' + {{ $topic->id }};
        const saved = localStorage.getItem(key);
        if(saved && !reply.value){ reply.value = saved; }
        let t;
        reply.addEventListener('input', ()=>{ clearTimeout(t); t=setTimeout(()=>{ localStorage.setItem(key, reply.value); }, 300); });
        
        // Safely attach to form submit if the form exists
        const replyForm = reply.form;
        if (replyForm) {
            replyForm.addEventListener('submit', ()=>{ localStorage.removeItem(key); });
        }
    }

    // Handle post anchors - redirect to correct page if post is not on current page
    function handlePostAnchor() {
        const hash = window.location.hash;
        if (hash && hash.match(/^#post-\d+$/)) {
            const postId = hash.substring(6); // Remove '#post-'
            const postElement = document.getElementById('post-' + postId);
            
            // If post is not found on current page, redirect using the post route
            if (!postElement) {
                // Use the dedicated post route for better handling
                window.location.href = `${window.location.origin}/posts/${postId}`;
                return;
            } else {
                // Smooth scroll to the post
                postElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Add highlight effect
                postElement.classList.add('highlight-post');
                setTimeout(() => {
                    postElement.classList.remove('highlight-post');
                }, 3000);
            }
        }
    }

    // Check for post anchor on page load
    handlePostAnchor();

    // Handle post anchor when hash changes (for navigation within same page)
    window.addEventListener('hashchange', handlePostAnchor);
});
</script>

<style>
.highlight-post {
    animation: highlight 3s ease-in-out;
}

@keyframes highlight {
    0% { background-color: rgba(16, 185, 129, 0.2); }
    100% { background-color: transparent; }
}
</style>

@endsection
