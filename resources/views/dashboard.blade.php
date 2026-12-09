@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Modern Welcome Header -->
        <div class="relative bg-gradient-to-r from-zinc-900 via-zinc-800 to-zinc-900 border border-zinc-800 rounded-3xl p-8 mb-12 overflow-hidden">
            <!-- Subtle background pattern -->
            <div class="absolute inset-0 opacity-5">
                <div class="absolute top-4 right-4 w-24 h-24 border border-orange-400/20 rounded-full"></div>
                <div class="absolute bottom-4 left-4 w-16 h-16 border border-blue-400/20 rounded-full"></div>
            </div>

            <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between">
                <div class="mb-6 lg:mb-0">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl flex items-center justify-center mr-4">
                            <i class="material-icons text-white">person</i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-black text-white">Welcome back, {{ auth()->user()->name }}!</h1>
                            <p class="text-zinc-400 mt-1">Ready to level up your gaming experience?</p>
                        </div>
                    </div>

                    <!-- Quick Level/XP Display -->
                    @if(auth()->user()->level_id)
                        <div class="flex items-center space-x-4">
                            <div class="flex items-center bg-zinc-800/50 border border-zinc-700 rounded-lg px-3 py-2">
                                <i class="material-icons text-orange-400 mr-2">trending_up</i>
                                <span class="text-white font-semibold">Level {{ auth()->user()->level->sort_order ?? '1' }}</span>
                            </div>
                            <div class="flex items-center bg-zinc-800/50 border border-zinc-700 rounded-lg px-3 py-2">
                                <i class="material-icons text-blue-400 mr-2">stars</i>
                                <span class="text-white font-semibold">{{ number_format(auth()->user()->total_xp ?? 0) }} XP</span>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center space-x-4">
                            <div class="flex items-center bg-zinc-800/50 border border-zinc-700 rounded-lg px-3 py-2">
                                <i class="material-icons text-orange-400 mr-2">trending_up</i>
                                <span class="text-white font-semibold">Level 1</span>
                            </div>
                            <div class="flex items-center bg-zinc-800/50 border border-zinc-700 rounded-lg px-3 py-2">
                                <i class="material-icons text-blue-400 mr-2">stars</i>
                                <span class="text-white font-semibold">{{ number_format(auth()->user()->total_xp ?? 0) }} XP</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('profile.edit') }}" class="px-6 py-3 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 rounded-xl text-white font-medium transition-colors flex items-center">
                        <i class="material-icons mr-2">settings</i>
                        Edit Profile
                    </a>
                    <a href="{{ route('servers.index') }}" class="px-6 py-3 bg-orange-500 hover:bg-orange-600 rounded-xl text-white font-medium transition-colors flex items-center">
                        <i class="material-icons mr-2">play_arrow</i>
                        Play Now
                    </a>
                </div>
            </div>
        </div>

        <!-- Notifications -->
        @php
            // Use SiteNotification model (custom table) instead of built-in Laravel notifications table
            $notifications = \App\Models\SiteNotification::where('user_id', auth()->id())->latest()->take(5)->get();
            $unreadCount = \App\Models\SiteNotification::where('user_id', auth()->id())->unread()->count();
        @endphp
        @if($notifications->count() > 0)
        <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 mb-8">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-white flex items-center">
                    <i class="material-icons text-blue-400 mr-2">notifications</i>
                    Notifications
                    @if($unreadCount > 0)
                        <span class="ml-2 bg-blue-500 text-white text-xs px-2 py-1 rounded-full">{{ $unreadCount }}</span>
                    @endif
                </h2>
                <a href="#" onclick="markAllAsRead()" class="text-sm text-zinc-400 hover:text-orange-400">Mark all as read</a>
            </div>
            <div class="space-y-3">
                @foreach($notifications as $notification)
                    <div class="flex items-start p-3 rounded-lg {{ $notification->isRead() ? 'bg-zinc-800/50' : 'bg-blue-500/10 border border-blue-500/20' }}">
                        <div class="flex-shrink-0 mr-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center {{ $notification->type === 'error' ? 'bg-red-500/20' : ($notification->type === 'warning' ? 'bg-yellow-500/20' : ($notification->type === 'success' ? 'bg-green-500/20' : 'bg-blue-500/20')) }}">
                                <i class="material-icons text-sm {{ $notification->type === 'error' ? 'text-red-400' : ($notification->type === 'warning' ? 'text-yellow-400' : ($notification->type === 'success' ? 'text-green-400' : 'text-blue-400')) }}">
                                    {{ $notification->type === 'error' ? 'error' : ($notification->type === 'warning' ? 'warning' : ($notification->type === 'success' ? 'check_circle' : 'info')) }}
                                </i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-white">{{ $notification->title }}</p>
                            <p class="text-sm text-zinc-400 mt-1">{{ $notification->message }}</p>
                            <p class="text-xs text-zinc-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                        @if(!$notification->isRead())
                            <button class="text-xs text-blue-400 hover:text-blue-300 ml-2" onclick="markAsRead({{ $notification->id }})">Mark read</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Enhanced Account Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-6 mb-12">
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-center hover:border-orange-500/50 transition-all duration-200 group">
                <div class="w-12 h-12 bg-orange-500/20 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:bg-orange-500/30 transition-colors">
                    <i class="material-icons text-orange-400">forum</i>
                </div>
                <div class="text-2xl font-black text-orange-400 mb-1">{{ $postsCount }}</div>
                <div class="text-sm text-zinc-400 font-medium">Posts</div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-center hover:border-blue-500/50 transition-all duration-200 group">
                <div class="w-12 h-12 bg-blue-500/20 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:bg-blue-500/30 transition-colors">
                    <i class="material-icons text-blue-400">list</i>
                </div>
                <div class="text-2xl font-black text-blue-400 mb-1">{{ $topicsCount }}</div>
                <div class="text-sm text-zinc-400 font-medium">Topics</div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-center hover:border-purple-500/50 transition-all duration-200 group">
                <div class="w-12 h-12 bg-purple-500/20 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:bg-purple-500/30 transition-colors">
                    <i class="material-icons text-purple-400">message</i>
                </div>
                <div class="text-2xl font-black text-purple-400 mb-1">{{ $messagesSent }}</div>
                <div class="text-sm text-zinc-400 font-medium">Messages</div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-center hover:border-orange-500/50 transition-all duration-200 group">
                <div class="w-12 h-12 bg-orange-500/20 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:bg-orange-500/30 transition-colors">
                    <i class="material-icons text-orange-400">calendar_today</i>
                </div>
                <div class="text-lg font-bold text-orange-400 mb-1">{{ $joinDate->format('M j, Y') }}</div>
                <div class="text-sm text-zinc-400 font-medium">Joined</div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-center hover:border-pink-500/50 transition-all duration-200 group">
                <div class="w-12 h-12 bg-pink-500/20 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:bg-pink-500/30 transition-colors">
                    <i class="material-icons text-pink-400">access_time</i>
                </div>
                <div class="text-lg font-bold text-pink-400 mb-1">{{ $lastActivity ? $lastActivity->diffForHumans() : 'Unknown' }}</div>
                <div class="text-sm text-zinc-400 font-medium">Last Active</div>
            </div>

            <!-- Reputation card removed -->
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Enhanced Quick Actions -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-8 flex items-center">
                        <i class="material-icons text-orange-400 mr-3">bolt</i>
                        Quick Actions
                    </h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                        <a href="{{ route('conversations.create') }}" class="group flex flex-col items-center p-6 bg-zinc-900 border border-zinc-800 hover:border-orange-500/50 rounded-2xl transition-all duration-200 hover:bg-zinc-800/50">
                            <div class="w-14 h-14 bg-orange-500/20 rounded-xl flex items-center justify-center mb-4 group-hover:bg-orange-500/30 transition-colors">
                                <i class="material-icons text-orange-400 text-2xl group-hover:scale-110 transition-transform">add</i>
                            </div>
                            <span class="text-white font-semibold text-center">New Message</span>
                        </a>

                        <a href="{{ route('forums.index') }}" class="group flex flex-col items-center p-6 bg-zinc-900 border border-zinc-800 hover:border-blue-500/50 rounded-2xl transition-all duration-200 hover:bg-zinc-800/50">
                            <div class="w-14 h-14 bg-blue-500/20 rounded-xl flex items-center justify-center mb-4 group-hover:bg-blue-500/30 transition-colors">
                                <i class="material-icons text-blue-400 text-2xl group-hover:scale-110 transition-transform">forum</i>
                            </div>
                            <span class="text-white font-semibold text-center">Browse Forums</span>
                        </a>

                        <a href="{{ route('servers.index') }}" class="group flex flex-col items-center p-6 bg-zinc-900 border border-zinc-800 hover:border-purple-500/50 rounded-2xl transition-all duration-200 hover:bg-zinc-800/50">
                            <div class="w-14 h-14 bg-purple-500/20 rounded-xl flex items-center justify-center mb-4 group-hover:bg-purple-500/30 transition-colors">
                                <i class="material-icons text-purple-400 text-2xl group-hover:scale-110 transition-transform">dns</i>
                            </div>
                            <span class="text-white font-semibold text-center">Game Servers</span>
                        </a>

                        <a href="{{ route('profile.edit') }}" class="group flex flex-col items-center p-6 bg-zinc-900 border border-zinc-800 hover:border-orange-500/50 rounded-2xl transition-all duration-200 hover:bg-zinc-800/50">
                            <div class="w-14 h-14 bg-orange-500/20 rounded-xl flex items-center justify-center mb-4 group-hover:bg-orange-500/30 transition-colors">
                                <i class="material-icons text-orange-400 text-2xl group-hover:scale-110 transition-transform">manage_accounts</i>
                            </div>
                            <span class="text-white font-semibold text-center">Edit Profile</span>
                        </a>
                    </div>
                </div>

                <!-- Recent Activity Feed -->
                                <!-- Personalized Feed (merged former /feed) -->
                                @php
                                    // Get feed items from the controller
                                    $feedPosts = $feedItems->filter(fn($item) => $item->feed_type === 'post');
                                    $feedTopics = $feedItems->filter(fn($item) => $item->feed_type === 'topic');
                                    $feedStatuses = $feedItems->filter(fn($item) => $item->feed_type === 'status');
                                @endphp
                                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                                    <h2 class="text-2xl font-bold text-white mb-8 flex items-center">
                                        <i class="material-icons text-orange-400 mr-3">dynamic_feed</i>
                                        Your Network Feed
                                    </h2>
                                    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
                                        <div class="space-y-4 xl:col-span-2">
                                            <h3 class="text-sm font-semibold uppercase tracking-wide text-zinc-400">Recent Posts</h3>
                                            <div class="space-y-4">
                                            @forelse($feedPosts as $p)
                                                <div class="p-4 bg-zinc-800/50 border border-zinc-700 rounded-xl hover:bg-zinc-800/70 transition-colors">
                                                    <div class="flex items-center justify-between mb-1">
                                                        <a href="{{ route('posts.show', $p) }}" class="text-orange-400 hover:text-orange-300 font-medium line-clamp-1">{{ $p->topic->title }}</a>
                                                        <span class="text-xs text-zinc-500">{{ $p->created_at->diffForHumans() }}</span>
                                                    </div>
                                                    <div class="text-sm text-zinc-300 line-clamp-2">{!! Str::limit(strip_tags(app(\App\Services\BbcodeService::class)->parse($p->content)),150) !!}</div>
                                                    <div class="mt-2 text-xs text-zinc-500 flex items-center gap-2">
                                                        <x-user-link :user="$p->user" />
                                                        <span class="w-1 h-1 rounded-full bg-zinc-600"></span>
                                                        {{ $p->topic->forum->name ?? 'Forum' }}
                                                    </div>
                                                </div>
                                            @empty
                                                <p class="text-sm text-zinc-500">No recent posts yet.</p>
                                            @endforelse
                                            </div>
                                            <h3 class="text-sm font-semibold uppercase tracking-wide text-zinc-400 mt-8">Status Updates</h3>
                                            <div class="space-y-4">
                                            @forelse($feedStatuses as $st)
                                                <div class="p-4 bg-zinc-800/50 border border-zinc-700 rounded-xl hover:bg-zinc-800/70 transition-colors">
                                                    <div class="flex items-center justify-between mb-1">
                                                        <x-user-link :user="$st->user" class="font-medium" />
                                                        <span class="text-xs text-zinc-500">{{ $st->created_at->diffForHumans() }}</span>
                                                    </div>
                                                    <a href="{{ route('profile.public', $st->user) }}#status-{{ $st->id }}" class="block">
                                                        <div class="text-sm text-zinc-300 hover:text-orange-300 transition-colors"><x-bbcode.render :content="$st->content" /></div>
                                                    </a>
                                                </div>
                                            @empty
                                                <p class="text-sm text-zinc-500">No status updates.</p>
                                            @endforelse
                                            </div>
                                        </div>
                                        <aside class="space-y-6">
                                            <div>
                                                <h3 class="text-sm font-semibold uppercase tracking-wide text-zinc-400 mb-3">New Topics</h3>
                                                <div class="space-y-4">
                                                @forelse($feedTopics as $t)
                                                    <div class="p-3 bg-zinc-800/50 border border-zinc-700 rounded-lg hover:bg-zinc-800/70 transition-colors">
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
                                                    <p class="text-xs text-zinc-500">No new topics.</p>
                                                @endforelse
                                                </div>
                                            </div>
                                            <div>
                                                <h3 class="text-sm font-semibold uppercase tracking-wide text-zinc-400 mb-3">Following</h3>
                                                <div class="flex flex-wrap gap-2">
                                                    @forelse(auth()->user()->follows()->limit(15)->get() as $fu)
                                                        <div class="px-2 py-1 bg-zinc-800/70 rounded-lg text-xs text-zinc-300"><x-user-link :user="$fu" /></div>
                                                    @empty
                                                        <p class="text-xs text-zinc-500">Not following anyone.</p>
                                                    @endforelse
                                                </div>
                                            </div>
                                            <div>
                                                <h3 class="text-sm font-semibold uppercase tracking-wide text-zinc-400 mb-3">Followed Topics</h3>
                                                <ul class="space-y-1 text-sm">
                                                    @forelse(auth()->user()->followedTopics()->with('forum')->limit(10)->get() as $ft)
                                                        <li><a href="{{ route('topics.show',$ft) }}" class="text-orange-400 hover:text-orange-300 line-clamp-1">{{ $ft->title }}</a></li>
                                                    @empty
                                                        <li class="text-xs text-zinc-500">No followed topics.</li>
                                                    @endforelse
                                                </ul>
                                            </div>
                                        </aside>
                                    </div>
                                </div>

                                <!-- Enhanced Recent Activity (kept) -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-8 flex items-center">
                        <i class="material-icons text-cyan-400 mr-3">timeline</i>
                        Recent Activity
                    </h2>
                    <div class="space-y-4">
                        @forelse($recentActivity as $activity)
                            <div class="flex items-center p-4 bg-zinc-800/50 border border-zinc-700 rounded-xl hover:bg-zinc-800/70 transition-colors">
                                <div class="w-10 h-10 bg-gradient-to-br from-cyan-500 to-blue-600 rounded-lg flex items-center justify-center mr-4">
                                    <i class="material-icons text-white text-sm">{{ $activity['icon'] ?? 'activity' }}</i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-white font-medium">{{ $activity['message'] }}</p>
                                    <p class="text-zinc-400 text-sm">{{ $activity['time'] }}</p>
                                </div>
                                <div class="text-zinc-500 text-sm">
                                    {{ $activity['time'] }}
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-12">
                                <i class="material-icons text-zinc-600 text-4xl mb-4">inbox</i>
                                <p class="text-zinc-400">No recent activity to show</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Your Recent Posts -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-8 flex items-center">
                        <i class="material-icons text-pink-400 mr-3">article</i>
                        Your Recent Posts
                    </h2>
                    <div class="space-y-4">
                        @forelse($recentPosts as $post)
                            <div class="p-6 bg-zinc-800/50 border border-zinc-700 rounded-xl hover:bg-zinc-800/70 transition-colors">
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-gradient-to-br from-pink-500 to-rose-600 rounded-lg flex items-center justify-center mr-3">
                                            <i class="material-icons text-white text-xs">person</i>
                                        </div>
                                        <div>
                                            <p class="text-white font-semibold">{{ $post->user->name }}</p>
                                            <p class="text-zinc-500 text-sm">{{ $post->created_at->diffForHumans() }}</p>
                                        </div>
                                    </div>
                                    <a href="{{ route('topics.show', $post->topic) }}" class="text-orange-400 hover:text-orange-300 text-sm font-medium">
                                        View Topic →
                                    </a>
                                </div>
                                <h3 class="text-white font-semibold text-lg mb-2">{{ $post->topic->title }}</h3>
                                <p class="text-zinc-300 line-clamp-3">{!! Str::limit(strip_tags(app(\App\Services\BbcodeService::class)->parse($post->content)), 150) !!}</p>
                                <div class="flex items-center mt-4 text-zinc-500 text-sm">
                                    <i class="material-icons text-sm mr-1">forum</i>
                                    {{ $post->topic->forum->name }}
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-12">
                                <i class="material-icons text-zinc-600 text-4xl mb-4">article</i>
                                <p class="text-zinc-400">You haven't posted anything yet</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Your Recent Topics -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-8 flex items-center">
                        <i class="material-icons text-indigo-400 mr-3">list</i>
                        Your Recent Topics
                    </h2>
                    <div class="space-y-4">
                        @forelse($recentTopics as $topic)
                            <div class="p-6 bg-zinc-800/50 border border-zinc-700 rounded-xl hover:bg-zinc-800/70 transition-colors">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <a href="{{ route('topics.show', $topic) }}" class="text-white hover:text-orange-400 font-semibold text-lg mb-2 block">{{ $topic->title }}</a>
                                        <div class="flex items-center text-zinc-500 text-sm">
                                            <i class="material-icons text-sm mr-1">forum</i>
                                            {{ $topic->forum->name }}
                                            <span class="mx-2">•</span>
                                            <i class="material-icons text-sm mr-1">schedule</i>
                                            {{ $topic->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-12">
                                <i class="material-icons text-zinc-600 text-4xl mb-4">list</i>
                                <p class="text-zinc-400">No recent topics</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-8">
                <!-- Server Status -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                    <h3 class="text-xl font-bold text-white mb-8 flex items-center">
                        <i class="material-icons text-orange-400 mr-3">dns</i>
                        Live Servers
                    </h3>
                    <div class="space-y-4">
                        @forelse($liveServers ?? [] as $server)
                            <div class="flex items-center justify-between bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:bg-zinc-800/70 hover:border-orange-500/50 transition-all duration-200">
                                <div class="flex-1">
                                    <div class="text-white font-semibold mb-1">{{ $server->name }}</div>
                                    <div class="text-zinc-400 text-sm flex items-center">
                                        <i class="material-icons text-sm mr-1">groups</i>
                                        {{ $server->current_players ?? 0 }}/{{ $server->max_players ?? 0 }} players
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <div class="w-3 h-3 bg-orange-400 rounded-full animate-pulse mr-2"></div>
                                    <span class="text-orange-400 text-sm font-medium">Online</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-12">
                                <i class="material-icons text-zinc-600 text-4xl mb-4">dns</i>
                                <p class="text-zinc-400">No servers online</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Unread Messages -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                    <div class="flex items-center justify-between mb-8">
                        <h3 class="text-xl font-bold text-white flex items-center">
                            <i class="material-icons text-blue-400 mr-3">mail</i>
                            Messages
                        </h3>
                        <a href="{{ route('conversations.index') }}" class="text-orange-400 hover:text-orange-300 text-sm font-medium hover:underline transition-colors">
                            View All →
                        </a>
                    </div>
                    <div class="space-y-4">
                        @forelse($unreadMessages ?? [] as $message)
                            <div class="flex items-center bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:bg-zinc-800/70 hover:border-blue-500/50 transition-all duration-200">
                                <x-avatar :user="$message->user" size="lg" class="mr-4" />
                                <div class="flex-1 min-w-0">
                                    <div class="text-white font-semibold mb-1">{{ $message->conversation->subject }}</div>
                                    <div class="text-zinc-400 text-sm flex items-center">
                                        <i class="material-icons text-sm mr-1">person</i>
                                        from <x-user-link :user="$message->user" class="font-medium hover:underline mx-1 text-orange-400" />
                                    </div>
                                </div>
                                <div class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></div>
                            </div>
                        @empty
                            <div class="text-center py-12">
                                <i class="material-icons text-zinc-600 text-4xl mb-4">mail</i>
                                <p class="text-zinc-400">No unread messages</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Recent Achievements -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8">
                    <h3 class="text-xl font-bold text-white mb-8 flex items-center">
                        <i class="material-icons text-yellow-400 mr-3">emoji_events</i>
                        Recent Achievements
                    </h3>
                    <div class="space-y-4">
                        @forelse($recentAchievements ?? [] as $achievement)
                            <div class="flex items-center bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:bg-zinc-800/70 hover:border-yellow-500/50 transition-all duration-200">
                                <div class="w-12 h-12 bg-gradient-to-br from-yellow-500 to-orange-600 rounded-xl flex items-center justify-center mr-4">
                                    <i class="material-icons text-white text-lg">emoji_events</i>
                                </div>
                                <div class="flex-1">
                                    <div class="text-white font-semibold mb-1">{{ $achievement->name }}</div>
                                    <div class="text-zinc-400 text-sm flex items-center">
                                        <i class="material-icons text-sm mr-1">schedule</i>
                                        {{ $achievement->pivot->awarded_at->diffForHumans() }}
                                    </div>
                                </div>
                                <div class="text-yellow-400">
                                    <i class="material-icons text-2xl">stars</i>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-12">
                                <i class="material-icons text-zinc-600 text-4xl mb-4">emoji_events</i>
                                <p class="text-zinc-400">No achievements yet</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function markAsRead(notificationId) {
    fetch(`/notifications/${notificationId}/read`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
        },
    }).then(response => {
        if (response.ok) {
            location.reload();
        }
    });
}

function markAllAsRead() {
    fetch('/notifications/mark-all-read', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
        },
    }).then(response => {
        if (response.ok) {
            location.reload();
        }
    });
}
</script>
@endsection
