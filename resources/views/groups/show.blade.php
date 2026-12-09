@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header Section with Hero Design -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl overflow-hidden mb-8">
            <!-- Top Banner with Group Color -->
            <div class="h-24 w-full" style="background-color: {{ $group->color }}15; 
                background-image: linear-gradient(to right, {{ $group->color }}10, {{ $group->color }}30);
                border-bottom: 1px solid {{ $group->color }}30;">
                <div class="h-full w-full bg-gradient-to-r from-transparent via-zinc-900/30 to-transparent"></div>
            </div>
            
            <div class="p-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                    <!-- Group Info -->
                    <div class="flex-1">
                        <div class="inline-flex items-center gap-2 text-xs text-zinc-500 uppercase tracking-wider mb-3">
                            <a href="{{ route('members.index') }}" class="hover:text-orange-400 transition-colors">Members</a>
                            <span class="text-zinc-700">/</span>
                            <span>Group</span>
                        </div>
                        <h1 class="text-2xl lg:text-3xl font-bold mb-2">
                            {!! $group->styled_name !!}
                            <span class="text-zinc-400 text-base font-normal ml-2">({{ $users->total() }} members)</span>
                        </h1>
                        @if($group->description)
                            <div class="prose prose-sm prose-invert max-w-2xl mt-4">
                                {!! app(\App\Services\BbcodeService::class)->parse($group->description) !!}
                            </div>
                        @endif
                    </div>
                    
                    <!-- Stats Card -->
                    <div class="flex flex-wrap gap-4 md:gap-6">
                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-xl p-4 text-center min-w-[120px]">
                            <div class="text-2xl lg:text-3xl font-bold" style="color: {{ $group->color }};">{{ $users->total() }}</div>
                            <div class="text-xs text-zinc-400 uppercase tracking-wide mt-1">Members</div>
                        </div>
                        @if($group->priority)
                            <div class="bg-zinc-800/80 border border-zinc-700 rounded-xl p-4 text-center min-w-[120px]">
                                <div class="text-2xl lg:text-3xl font-bold text-white">{{ $group->priority }}</div>
                                <div class="text-xs text-zinc-400 uppercase tracking-wide mt-1">Priority</div>
                            </div>
                        @endif
                    </div>
                </div>
                
                <!-- Group Perks & Features -->
                @if($group->perks && count($group->perks))
                    <div class="mt-6 pt-6 border-t border-zinc-800">
                        <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">star</span>
                            Group Perks
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                            @foreach($group->perks as $perk)
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg px-3 py-2 flex items-center">
                                    <span class="material-icons text-orange-400 mr-2">check_circle</span>
                                    <span class="text-zinc-200 text-sm">{{ $perk }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Members Section -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 md:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 pb-4 border-b border-zinc-800">
                <h2 class="text-xl font-bold text-white flex items-center">
                    <span class="material-icons text-orange-400 mr-2">people</span>
                    Group Members
                </h2>
                
                <!-- Search Form -->
                <div class="flex items-center gap-3">
                    <form method="GET" action="{{ route('groups.show', $group->slug) }}" class="relative w-full sm:w-auto">
                        <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search members..."
                              class="w-full sm:w-64 bg-zinc-800 border border-zinc-700 text-white rounded-xl pl-10 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/60 focus:border-transparent">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500">
                            <i class="fas fa-search"></i>
                        </div>
                    </form>
                    @if(($q ?? '') !== '')
                        <a href="{{ route('groups.show', $group->slug) }}" class="text-xs text-zinc-400 hover:text-white">
                            <span class="material-icons">close</span>
                        </a>
                    @endif
                </div>
            </div>
            
            <!-- Members List -->
            @if($users->count())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($users as $user)
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-zinc-600 transition-colors flex flex-col">
                            <div class="flex items-center gap-3 mb-3">
                                <!-- User Avatar with Status Indicator -->
                                <div class="relative">
                                    <img src="{{ $user->avatar_url }}" 
                                         alt="{{ $user->name }}" 
                                         class="w-14 h-14 rounded-xl border border-zinc-600 object-cover">
                                    @if($user->is_online)
                                        <div class="absolute bottom-0 right-0 w-3 h-3 bg-orange-400 rounded-full border-2 border-zinc-800"></div>
                                    @endif
                                </div>
                                
                                <!-- User Details -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col">
                                        <div class="flex items-center gap-2 mb-1">
                                            <x-user-link :user="$user" class="font-semibold text-white hover:text-orange-400 transition-colors" />
                                        </div>
                                        
                                        <!-- Primary Group Tag -->
                                        @if($user->primaryGroup() && $user->primaryGroup()->id !== $group->id)
                                            <div class="text-xs px-2 py-0.5 rounded-md inline-block max-w-fit"
                                                 style="background-color: {{ $user->primaryGroup()->color }}15; border: 1px solid {{ $user->primaryGroup()->color }}30; color: {{ $user->primaryGroup()->color }};">
                                                {{ $user->primaryGroup()->name }}
                                            </div>
                                        @endif
                                        
                                        <!-- Member Title -->
                                        @if($user->member_title)
                                            <div class="text-xs text-zinc-400 italic mt-1 truncate">{{ $user->member_title }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            <!-- User Stats -->
                            <div class="mt-auto grid grid-cols-3 gap-2 text-center">
                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg py-2 px-1">
                                    <div class="text-sm font-bold text-white">{{ $user->posts()->count() }}</div>
                                    <div class="text-xs text-zinc-500">Posts</div>
                                </div>
                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg py-2 px-1">
                                    <div class="text-sm font-bold text-white">{{ $user->topics()->count() }}</div>
                                    <div class="text-xs text-zinc-500">Topics</div>
                                </div>
                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg py-2 px-1">
                                    <div class="text-sm font-bold text-white">{{ $user->created_at->format('M Y') }}</div>
                                    <div class="text-xs text-zinc-500">Joined</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                @if($users->hasPages())
                    <div class="mt-8">
                        {{ $users->links() }}
                    </div>
                @endif
            @else
                <div class="text-center py-16">
                    <div class="w-20 h-20 bg-zinc-800/60 rounded-full flex items-center justify-center mx-auto mb-6">
                        <span class="material-icons text-zinc-600 text-3xl">people</span>
                    </div>
                    <h3 class="text-xl font-semibold text-white mb-2">No Members Found</h3>
                    @if(($q ?? '') !== '')
                        <p class="text-zinc-400">No members match your search criteria.</p>
                        <a href="{{ route('groups.show', $group->slug) }}" class="inline-flex items-center text-orange-400 hover:text-orange-300 mt-3">
                            <span class="material-icons mr-1 text-sm">arrow_back</span> 
                            Show all members
                        </a>
                    @else
                        <p class="text-zinc-400">This group doesn't have any members yet.</p>
                    @endif
                </div>
            @endif
        </div>
        
        <!-- Group Information Section -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Group Settings -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                    <span class="material-icons text-orange-400 mr-2">info</span>
                    Group Information
                </h3>
                
                <div class="space-y-4">
                    @if($group->xp_multiplier && $group->xp_multiplier != 1)
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-400">XP Multiplier</span>
                            <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-lg bg-purple-900/50 text-purple-300 border border-purple-700/50">
                                <span class="material-icons !text-sm mr-1">trending_up</span>
                                {{ number_format($group->xp_multiplier, 1) }}x
                            </span>
                        </div>
                    @endif
                    
                    <div class="flex items-center justify-between">
                        <span class="text-zinc-400">Group Priority</span>
                        <span class="font-semibold text-white">{{ $group->priority ?? 'N/A' }}</span>
                    </div>
                    
                    @if($group->is_supporter)
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-400">Supporter Group</span>
                            <span class="font-semibold text-orange-400">Yes</span>
                        </div>
                    @endif
                    
                    @if($group->show_in_legend)
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-400">Shown in Legend</span>
                            <span class="font-semibold text-orange-400">Yes</span>
                        </div>
                    @endif
                </div>
            </div>
            
            <!-- Group Stats -->
            <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                    <span class="material-icons text-orange-400 mr-2">analytics</span>
                    Group Statistics
                </h3>
                
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-zinc-400">Total Members</span>
                        <span class="font-semibold text-white">{{ $users->total() }}</span>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <span class="text-zinc-400">Active Members (last 24h)</span>
                        <span class="font-semibold text-white">
                            {{ $users->filter(fn($user) => $user->last_seen && $user->last_seen->gt(now()->subDay()))->count() }}
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <span class="text-zinc-400">Online Now</span>
                        <span class="font-semibold text-orange-400">
                            {{ $users->filter(fn($user) => $user->is_online)->count() }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection