@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-white flex items-center">
                <i class="material-icons !text-orange-400 mr-3 align-middle">groups</i>Community Members
            </h1>
            <p class="text-zinc-400 mt-2">Meet our gaming community</p>
        </div>

        <!-- Search and Filters -->
        <div class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6 mb-10 shadow-lg">
            <form method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <i class="material-icons absolute left-3 top-1/2 transform -translate-y-1/2 text-zinc-500 align-middle">search</i>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search members..."
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-10 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-4">
                    <select name="status" class="bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                        <option value="">All Members</option>
                        <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                        <option value="admins" {{ request('status') === 'admins' ? 'selected' : '' }}>Admins</option>
                        <option value="moderators" {{ request('status') === 'moderators' ? 'selected' : '' }}>Moderators</option>
                    </select>
                    <select name="sort" class="bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                        <option value="join_date" {{ request('sort') === 'join_date' ? 'selected' : '' }}>Sort by Join Date</option>
                        <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Sort by Name</option>
                        <option value="posts" {{ request('sort') === 'posts' ? 'selected' : '' }}>Sort by Posts</option>
                        <option value="last_active" {{ request('sort') === 'last_active' ? 'selected' : '' }}>Sort by Last Active</option>
                    </select>
                    <button type="submit" class="px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                        <i class="material-icons mr-2 align-middle">filter_list</i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Members Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @forelse($members as $member)
                <div class="bg-zinc-900/70 border border-zinc-800 rounded-2xl overflow-hidden hover:border-orange-500/30 hover:shadow-lg hover:shadow-orange-500/10 transition-all duration-300 group cursor-pointer" role="link" onclick="window.location='{{ route('profile.public', ['username' => $member->name]) }}'">
                    <!-- User Card Header with Banner -->
                    <div class="h-24 bg-gradient-to-r from-zinc-800 to-zinc-700 relative ">
                        <!-- User Avatar -->
                        <div class="absolute -bottom-10 left-1/2 transform -translate-x-1/2">
                            <div class="relative inline-block"  style="z-index:999">
                                <x-avatar :user="$member" size="lg" />
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Info -->
                    <div class="pt-12 px-5 pb-5">
                        <div class="text-center mb-4">
                            <x-user-link :user="$member" class="text-lg font-bold hover:underline" :showBadge="true" :badgeBelow="true" :center="true" />
                            
                            @if($member->steam_username)
                                <div class="flex justify-center mt-2">
                                    <div class="inline-flex items-center px-2 py-1 bg-zinc-800 border border-zinc-700 rounded-lg text-xs">
                                        <img src="{{ $member->steam_avatar ?? $member->avatar_url }}" alt="Steam" class="w-4 h-4 rounded mr-1.5">
                                        <i class="fab fa-steam mr-1 text-blue-400"></i>
                                        <span class="text-white font-medium">{{ $member->steam_username }}</span>
                                        <a href="{{ $member->steam_profile_url ?? ('https://steamcommunity.com/profiles/' . $member->steam_id) }}" 
                                           target="_blank" rel="noopener" 
                                           class="ml-1 text-blue-400 hover:text-blue-300" 
                                           onclick="event.stopPropagation();">
                                            <i class="material-icons !text-xs align-middle">open_in_new</i>
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Stats -->
                        <div class="grid grid-cols-2 gap-2 mb-5">
                            <div class="bg-zinc-800/50 rounded-xl p-3 text-center">
                                <div class="text-orange-400 font-bold text-lg">{{ $member->posts_count ?? 0 }}</div>
                                <div class="text-zinc-400 text-xs">Posts</div>
                            </div>
                            <div class="bg-zinc-800/50 rounded-xl p-3 text-center">
                                <div class="text-orange-400 font-bold text-lg">{{ $member->created_at->format('M Y') }}</div>
                                <div class="text-zinc-400 text-xs">Joined</div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex gap-2 justify-center">
                            <a href="{{ route('profile.public', ['username' => $member->name]) }}"
                               onclick="event.stopPropagation();"
                               class="flex-1 px-4 py-2.5 bg-orange-500 hover:bg-orange-600 text-white text-sm rounded-xl font-medium transition-all duration-200 text-center">
                                <i class="material-icons mr-1 align-middle">person</i>View Profile
                            </a>
                            @auth
                                @if(auth()->id() !== $member->id)
                                    <a href="{{ route('conversations.create', ['recipient' => $member->id]) }}"
                                       onclick="event.stopPropagation();"
                                       class="px-3 py-2.5 border border-orange-500/50 text-orange-400 hover:bg-orange-500/20 text-sm rounded-xl font-medium transition-all duration-200">
                                        <i class="material-icons align-middle">mail</i>
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-16 bg-zinc-900/50 border border-zinc-800 rounded-2xl">
                    <i class="material-icons text-zinc-500 text-5xl mb-4 align-middle">groups</i>
                    <h3 class="text-xl font-bold text-zinc-400 mb-2">No Members Found</h3>
                    <p class="text-zinc-500 mb-4">Try adjusting your filters or search terms.</p>
                    <a href="{{ route('members.index') }}" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                        <i class="material-icons mr-2 align-middle">refresh</i>Reset Filters
                    </a>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if(method_exists($members, 'links'))
            <div class="mt-8">
                {{ $members->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
