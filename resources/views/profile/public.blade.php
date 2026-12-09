@extends('layouts.app')

@section('title', $user->name . ' - Player Profile - ' . config('product.community.name'))
@section('description', 'View ' . $user->name . '\'s profile on ' . config('product.community.name') . '. Check their stats, achievements, and activity in our gaming community.')

@section('structured_data')
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ProfilePage",
  "mainEntity": {
    "@type": "Person",
    "name": "{{ $user->name }}",
    "image": "{{ $user->avatar_url }}",
    "url": "{{ route('profile.public', ['username' => $user->name]) }}",
    "memberOf": {
      "@type": "Organization",
      "name": "{{ config('product.community.name') }}"
    }
  }
}
</script>
@endsection

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{ 
            tab: 'info',
            minecraftStatsLoaded: true,
            minecraftData: {},
            _switchProfileTab(tabName) {
                window.dispatchEvent(new CustomEvent('tab-changed', { detail: { tab: tabName } }));
                if (tabName === 'feed') {
                    history.pushState('', document.title, window.location.pathname + window.location.search);
                }
            }
        }" x-init="(() => {
            if(window.location.hash) {
                if(window.location.hash.startsWith('#status-')) {
                    tab = 'feed';
                    setTimeout(() => {
                        const statusEl = document.querySelector(window.location.hash);
                        if(statusEl) statusEl.scrollIntoView({ behavior: 'smooth' });
                    }, 100);
                } else if(window.location.hash.startsWith('#tab-')) {
                    const tabName = window.location.hash.replace('#tab-', '');
                    if(['info', 'feed', 'forum', 'servers', 'steam', 'minecraft'].includes(tabName)) {
                        tab = tabName;
                    }
                }
            }
            // Sync tab into a global-safe place and Alpine store so nested components can read it
            try {
                if (window.Alpine && Alpine.store) {
                    if (!Alpine.store('profileTabs')) {
                        Alpine.store('profileTabs', { tab });
                    } else {
                        Alpine.store('profileTabs').tab = tab;
                    }
                }
            } catch (e) {}
            window.tab = tab;
            $watch('tab', (v) => {
                try { if (window.Alpine && Alpine.store && Alpine.store('profileTabs')) Alpine.store('profileTabs').tab = v; } catch(e) {}
                window.tab = v;
            });
        })()">
        <!-- Profile Header -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl overflow-hidden mb-8">
            <!-- Cover Image Background -->
          @php
              $bgCosmetic = $user->equippedCosmetic('profile_background');
              $profileBgClass = '';
              $inlineBgStyle = '';
              if($bgCosmetic && is_array($bgCosmetic->data)) {
                  if(!empty($bgCosmetic->data['class'])) { $profileBgClass = $bgCosmetic->data['class']; }
                  if(!empty($bgCosmetic->data['image'])) { $inlineBgStyle = "background-image:url('".e(asset($bgCosmetic->data['image']))."');background-size:cover;background-position:center;"; }
                  if(!empty($bgCosmetic->data['gradient'])) { $inlineBgStyle .= 'background-image: '.$bgCosmetic->data['gradient'].';'; }
              }
              if($user->cover_image) {
                  $inlineBgStyle = "background-image:url('".e($user->cover_image)."');background-size:cover;background-position:center;";
              }
          @endphp
        <div class="relative h-48 md:h-64 rounded-t-2xl overflow-hidden bg-gradient-to-r from-zinc-800 to-zinc-700" style="{{ $inlineBgStyle }}">
            <!-- User uploaded cover sits at base; cosmetic background acts as watermark overlay if present -->
            @if($profileBgClass || str_contains($inlineBgStyle,'background-image'))
              <div class="absolute inset-0 pointer-events-none opacity-100 {{ $profileBgClass }}"></div>
            @endif
            <div class="absolute inset-0 bg-zinc-900/40"></div>
                                        
                                        @if($user->is_site_banned)
                                            <div class="absolute top-2 left-2 px-3 py-1.5 bg-red-600/90 text-white text-xs rounded-lg flex items-center gap-1 shadow">
                                                <i class="material-icons !text-xs">gpp_bad</i> Banned Account
                                            </div>
                                        @endif
                                        
                                        @auth
                                        @if(auth()->id() !== $user->id)
                                            @if(!auth()->user()->isFollowingUser($user))
                                                <form method="POST" action="{{ route('users.follow',$user) }}" class="inline">
                                                    @csrf
                                                    <button class="absolute top-2 right-2 px-3 py-1.5 bg-orange-500/90 hover:bg-orange-600 text-white text-xs rounded-lg flex items-center gap-1 shadow"> <i class="material-icons !text-xs">person_add</i> Follow</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('users.unfollow',$user) }}" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="absolute top-2 right-2 px-3 py-1.5 bg-orange-600/30 border border-orange-500/50 hover:bg-orange-600/40 text-orange-300 text-xs rounded-lg flex items-center gap-1 shadow"><i class="material-icons !text-xs">person_remove</i> Following</button>
                                                </form>
                                            @endif
                                        @endif
                                    @endauth
                <!-- Cover overlay with user info preview -->
                <div class="absolute bottom-4 left-6 right-6">
                    
                        <div class="flex items-end gap-4">
                        <!-- Avatar positioned over cover -->
                        <div class="flex flex-col items-center">
                            @if($user->member_title)
                                <div class="text-xs text-zinc-200/90 italic mb-1 drop-shadow">{{ $user->member_title }}</div>
                            @endif
                            <div class="relative">
                                <x-avatar :user="$user" size="lg" class="shadow-xl" />
                               
                            </div>
                        </div>

                        <!-- User name and basic info on cover -->
                        <div class="flex-1 min-w-0 pb-2 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                            <div class="min-w-0">
                                <h1 class="text-xl md:text-2xl font-bold mb-1 truncate drop-shadow-lg flex items-center gap-2">
                                    {!! $user->styled_name !!}
                                   
                                </h1>
                            </div>
                            @if($user->steam_username)
                                <div class="flex items-center gap-2 mb-1">
                                    <div class="inline-flex items-center px-2 py-1 bg-zinc-900/80 border border-zinc-700/50 rounded-lg text-xs">
                                        <img src="{{ $steam['summary']['avatarfull'] ?? $user->avatar_url }}" alt="Steam" class="w-4 h-4 rounded mr-1.5">
                                        <i class="fab fa-steam mr-1 text-blue-400"></i>
                                        <span class="text-white font-medium">{{ $user->steam_username }}</span>
                                        <a href="{{ $user->steam_profile_url ?? ('https://steamcommunity.com/profiles/' . $user->steam_id) }}" target="_blank" rel="noopener" class="ml-1 text-blue-400 hover:text-blue-300">
                                            <i class="material-icons !text-xs align-middle">open_in_new</i>
                                        </a>
                                    </div>
                                </div>
                            @endif
                            
                        </div>
                    </div>

                    
                </div>
            </div>

            <!-- Profile Content -->
            <div class="px-6 py-6">
                <div class="flex flex-col lg:flex-row gap-6">
                    <!-- Left Column - User Details -->
                    <div class="flex-1">
                        <!-- Status Badges -->
                        <div class="flex flex-wrap items-center gap-2 mb-4">
                           <!--
                            @if($user->hasRole('Admin'))
                                <span class="inline-flex items-center px-2.5 py-1 bg-orange-500/20 border border-orange-500/30 text-orange-400 text-xs font-medium rounded-full">
                                    <i class="material-icons !text-base mr-1.5 align-middle">shield</i>Administrator
                                </span>
                            @elseif($user->hasRole('Moderator'))
                                <span class="inline-flex items-center px-2.5 py-1 bg-blue-500/20 border border-blue-500/30 text-blue-400 text-xs font-medium rounded-full">
                                    <i class="material-icons !text-base mr-1.5 align-middle">gavel</i>Moderator
                                </span>
                            @endif
                            -->
 @if($user->hasActiveSubscription())
                                        <x-premium-badge :user="$user" size="md" />
                                    @endif
                            <x-supporter-badge :user="$user" />

                            @if($user->is_online)
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-gradient-to-r from-orange-600/30 to-orange-400/20 border border-orange-500/40 text-orange-300 text-[10px] font-semibold tracking-wide uppercase">
                                    <div class="w-2 h-2 bg-orange-400 rounded-full mr-1.5 animate-pulse"></div>Online
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-lg border border-orange-500/40 text-orange-300 text-[10px] font-semibold tracking-wide uppercase bg-zinc-700/50 border border-zinc-600 text-zinc-400">
                                    <div class="w-2 h-2 bg-zinc-500 rounded-full mr-1.5"></div>Offline
                                </span>
                            @endif
                            
                            @if(isset($currentlyPlaying) && $currentlyPlaying)
                                <a href="{{ route('servers.show', $currentlyPlaying['server']) }}" 
   class="inline-flex items-center gap-1 px-3 py-1 rounded-lg text-[10px] border border-purple-600/30 font-semibold tracking-wide uppercase bg-purple-600/30 text-purple-300 hover:bg-purple-600/40 transition-all">
    Playing right now on 
    <span class="font-extrabold text-purple-300 bg-purple-600/40 px-1 rounded">
      {{ $currentlyPlaying['server']->name }}
    </span>
</a>

                            @endif
                            

                        </div>

                        @if($user->bio)
                            <div class="mb-6">
                                <h3 class="text-sm font-medium text-zinc-400 mb-2 uppercase tracking-wide">About</h3>
                                <div class="text-zinc-300 text-sm leading-relaxed bg-zinc-800/30 rounded-xl p-4 border border-zinc-700/50 prose prose-invert max-w-none">
                                    {!! \App\Services\BbcodeService::parse($user->bio) !!}
                                </div>
                            </div>
                        @endif

                        <!-- Custom User Stats -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-2xl font-bold text-orange-400 mb-1">{{ $user->posts_count ?? 0 }}</div>
                                <div class="text-xs text-zinc-400 font-medium">Posts</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-2xl font-bold text-orange-400 mb-1">{{ $user->topics_count ?? 0 }}</div>
                                <div class="text-xs text-zinc-400 font-medium">Topics</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-2xl font-bold text-orange-400 mb-1">{{ $user->reputation ?? 0 }}</div>
                                <div class="text-xs text-zinc-400 font-medium">Reputation</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-2xl font-bold text-orange-400 mb-1">{{ $user->created_at->format('M Y') }}</div>
                                <div class="text-xs text-zinc-400 font-medium">Joined</div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Action Buttons -->
                    @auth
                        @if(auth()->id() !== $user->id)
                            <div class="flex flex-col gap-3 lg:w-48">
                                <a href="{{ route('conversations.create', ['recipient' => $user->id]) }}"
                                   class="inline-flex items-center justify-center px-4 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 shadow-lg hover:shadow-orange-500/25">
                                    
                                        <i class="material-icons !text-base mr-2">mail</i>Send Message
                                </a>
                                @if($user->steam_id)
                                    <a href="{{ $user->steam_profile_url ?? ('https://steamcommunity.com/profiles/' . $user->steam_id) }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center justify-center px-4 py-3 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 rounded-xl font-medium transition-all duration-200 border border-zinc-700">
                                        <i class="fab fa-steam mr-2"></i>Steam Profile
                                    </a>
                                @endif
                            </div>
                        @endif
                    @endauth
                </div>
            </div>
        </div>


        <script>
        // Helper functions for Minecraft text formatting
        
        // Helper function to get Minecraft color CSS class
        window.getMinecraftColorClass = function(color) {
            const colorMap = {
                'black': 'text-black',
                'dark_blue': 'text-blue-800',
                'dark_green': 'text-green-800',
                'dark_aqua': 'text-cyan-700',
                'dark_red': 'text-red-800',
                'dark_purple': 'text-purple-800',
                'gold': 'text-amber-500',
                'gray': 'text-gray-400',
                'dark_gray': 'text-gray-600',
                'blue': 'text-blue-500',
                'green': 'text-green-500',
                'aqua': 'text-cyan-400',
                'red': 'text-red-500',
                'light_purple': 'text-purple-400',
                'yellow': 'text-yellow-400',
                'white': 'text-white'
            };
            return colorMap[color] || 'text-white';
        };
        
        // Helper function to get Minecraft style CSS classes
        window.getMinecraftStyleClasses = function(textData) {
            let classes = '';
            if (textData.bold) classes += 'font-bold ';
            if (textData.italic) classes += 'italic ';
            if (textData.underlined) classes += 'underline ';
            return classes.trim();
        };
        
        // Helper function to escape HTML
        window.escapeHtml = function(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        };
        </script>

        <!-- Navigation Tabs -->
        <div class="mb-8">
            <!-- Mobile Tabs (pill style) -->
            <div class="lg:hidden relative mb-8">
                <div class="overflow-x-auto hide-scrollbar">
                    <div class="flex bg-zinc-900/50 border border-zinc-800 rounded-xl p-1 min-w-max">
                        <button data-tab="info" @click="tab='info'; _switchProfileTab('info')"
                                :class="tab==='info' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                                class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap">
                            <i class="material-icons !text-base mr-1 align-middle">person</i>Info
                        </button>
                        <button data-tab="feed" @click="tab='feed'; _switchProfileTab('feed')"
                                :class="tab==='feed' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                                class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                            <i class="material-icons !text-base mr-1 align-middle">rss_feed</i>Feed
                        </button>
                        <button data-tab="forum" @click="tab='forum'; _switchProfileTab('forum')"
                                :class="tab==='forum' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                                class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                            <i class="material-icons !text-base mr-1 align-middle">forum</i>Posts
                        </button>
                        @if(!empty($cs16ServerStats))
                        <button data-tab="servers" @click="tab='servers'; _switchProfileTab('servers')"
                                :class="tab==='servers' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                                class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                            <i class="material-icons !text-base mr-1 align-middle">games</i>Stats
                        </button>
                        @endif
                        @if(!empty($steam))
                        <button data-tab="steam" @click="tab='steam'; _switchProfileTab('steam')"
                                :class="tab==='steam' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                                class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                            <i class="fab fa-steam !text-base mr-1 align-middle"></i>Steam
                        </button>
                        @endif
                        @if(!empty($minecraft['has_minecraft']))
                        <button data-tab="minecraft" @click="tab='minecraft'; _switchProfileTab('minecraft')"
                                :class="tab==='minecraft' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                                class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                            <i class="material-icons !text-base mr-1 align-middle">sports_esports</i>Minecraft
                        </button>
                        @endif
                    </div>
                </div>
            </div>
            
            <style>
                .hide-scrollbar::-webkit-scrollbar {
                    display: none;
                }
                .hide-scrollbar {
                    -ms-overflow-style: none;
                    scrollbar-width: none;
                }
            </style>

                <!-- Mobile Tab Content -->
                <div class="lg:hidden space-y-6">
                    <!-- Info Tab (Mobile) -->
                    <div x-show="tab==='info'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                        @if($user->is_site_banned)
                        <x-ban-status-badge :user="$user" :showDetails="true" :showAppealLink="true" size="md" />
                            @if(auth()->check() && auth()->id() === $user->id)
                            <div class="mt-3">
                                <a href="{{ route('appeals.create') }}" class="text-sm text-red-300 hover:text-red-200 flex items-center">
                                    <i class="material-icons !text-sm mr-1">gavel</i> Submit Unban Appeal
                                </a>
                            </div>
                            @endif
                        </div>
                        @endif
                        
                        <h2 class="text-xl font-bold text-white mb-6 flex items-center">
                            <i class="material-icons !text-base text-orange-400 mr-3 align-middle">emoji_events</i>Achievements & Stats
                        </h2>

                        <!-- Badges Section -->
                        @if(($user->badges ?? collect())->isNotEmpty())
                            <div class="mb-6">
                                <h3 class="text-sm font-medium text-zinc-400 mb-3 uppercase tracking-wide">Badges</h3>
                                <div class="flex flex-wrap items-center gap-2">
                                    @foreach($user->badges as $badge)
                                        <img src="{{ $badge->image_path }}" alt="{{ $badge->name }}" title="{{ $badge->name }}" class="h-8"/>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Level Section -->
                        @if($user->level)
                            <div class="mb-6">
                                <h3 class="text-sm font-medium text-zinc-400 mb-3 uppercase tracking-wide">Level</h3>
                                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-3">
                                        <div class="flex flex-col sm:flex-row items-center sm:items-center gap-3 sm:gap-4">
                                            <span class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-xl self-center sm:self-auto"
                                                 style="background-color: {{ $user->level->color }}20; color: {{ $user->level->color }}; border: 1px solid {{ $user->level->color }}30;">
                                                <span class="material-icons mr-2 !text-base">{{ $user->level->icon ?? 'grade' }}</span>
                                                <span class="tracking-wide">{{ $user->level->name }}</span>
                                            </span>
                                            <div class="text-center sm:text-left">
                                                <div class="text-white font-medium">{{ $user->total_xp ?? 0 }} XP</div>
                                                <div class="text-zinc-400 text-sm">Total Experience</div>
                                                @if($user->xpMultiplier() > 1.0)
                                                    @php $multiplierInfo = $user->getActiveXpMultiplierSource(); @endphp
                                                    <div class="mt-1 flex items-center justify-center sm:justify-start gap-1">
                                                        <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-purple-900/50 text-purple-300 border border-purple-700/50">
                                                            <span class="material-icons !text-xs mr-1">trending_up</span>
                                                            {{ number_format($user->xpMultiplier(), 1) }}x
                                                        </span>
                                                        @if($multiplierInfo['type'] === 'individual' && $multiplierInfo['expires_at'])
                                                            <span class="text-xs text-zinc-500">
                                                                expires {{ $multiplierInfo['expires_at']->diffForHumans() }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                        @php
                                            $nextLevel = \App\Models\Level::where('min_xp', '>', $user->level->min_xp)->orderBy('min_xp')->first();
                                            $currentLevelMin = $user->level->min_xp;
                                            $nextLevelMin = $nextLevel ? $nextLevel->min_xp : $user->level->max_xp ?? $currentLevelMin + 1000;
                                            $progressPercent = $nextLevelMin > $currentLevelMin ? min(100, (($user->total_xp - $currentLevelMin) / ($nextLevelMin - $currentLevelMin)) * 100) : 100;
                                        @endphp
                                        @if($nextLevel)
                                            <div class="text-center sm:text-right">
                                                <div class="text-zinc-400 text-sm">Next: {{ $nextLevel->name }}</div>
                                                <div class="text-zinc-500 text-xs">{{ $nextLevelMin - $user->total_xp }} XP needed</div>
                                            </div>
                                        @endif
                                    </div>
                                    @if($nextLevel)
                                        <div class="w-full bg-zinc-800 rounded-full h-2">
                                            <div class="bg-orange-500 h-2 rounded-full transition-all duration-300"
                                                 style="width: {{ $progressPercent }}%"></div>
                                        </div>
                                        <div class="flex justify-between text-xs text-zinc-500 mt-1">
                                            <span>{{ $currentLevelMin }} XP</span>
                                            <span>{{ $nextLevelMin }} XP</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <!-- Achievements Section -->
                        <div class="mb-6">
                            <h3 class="text-sm font-medium text-zinc-400 mb-3 uppercase tracking-wide">Achievements</h3>
                            <div class="grid grid-cols-2 gap-3">
                                @forelse($user->achievements ?? [] as $achievement)
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-3 text-center">
                                        <div class="w-10 h-10 rounded-full flex items-center justify-center mx-auto mb-2"
                                             style="background: linear-gradient(135deg, {{ $achievement->color ?? '#10b981' }}, {{ $achievement->color ?? '#10b981' }}80);">
                                            <i class="{{ $achievement->icon ?? 'material-icons' }} text-white text-sm">{{ $achievement->icon ? '' : 'emoji_events' }}</i>
                                        </div>
                                        <div class="font-medium text-xs text-white">{{ $achievement->name }}</div>
                                    </div>
                                @empty
                                    <div class="col-span-full text-center py-4">
                                        <i class="material-icons !text-2xl text-zinc-600 mb-2 align-middle">emoji_events</i>
                                        <p class="text-zinc-500 text-sm">No achievements unlocked yet</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                        
                        <!-- CS 1.6 Stats Section (Mobile) -->
                      
                    </div>

                    <!-- Activity Feed Tab (Mobile) -->
                    <div x-show="tab==='feed'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4">
                        <h2 class="text-lg font-bold text-white mb-4 flex items-center">
                            <i class="material-icons !text-base text-orange-400 mr-2 align-middle">rss_feed</i>Activity Feed
                        </h2>

                        @auth
                            @if(auth()->id() === $user->id)
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-3 mb-4">
                                    <form method="POST" action="{{ route('status.store') }}">
                                        @csrf
                                        @if(View::exists('components.bbcode.toolbar'))
                                            <x-bbcode.toolbar :for="'status-content-mobile'" />
                                        @endif
                                        <textarea id="status-content-mobile" name="content" rows="2"
                                                  class="w-full px-2 py-1.5 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-1 focus:ring-orange-500 resize-none text-xs"
                                                  placeholder="Share what's on your mind..."></textarea>
                                        <div class="flex items-center justify-between mt-2">
                                            <span class="text-zinc-500 text-[10px]">Share an update</span>
                                            <button type="submit" class="inline-flex items-center px-2 py-1 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-all duration-200 text-xs">
                                                <i class="material-icons !text-xs mr-1 align-middle">send</i>Post
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        @endauth

                        <div class="space-y-4">
                            @forelse($statusUpdates ?? [] as $status)
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-3">
                                    <div class="flex items-start gap-2">
                                        <img src="{{ $status->user->avatar_url }}" alt="{{ $status->user->name }}" class="w-6 h-6 rounded-lg border border-zinc-600">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between mb-1">
                                                <span class="font-medium text-white text-xs">{{ $status->user->name }}</span>
                                                <span class="text-zinc-500 text-[10px]">{{ $status->created_at->diffForHumans() }}</span>
                                            </div>
                                            <div class="text-zinc-300 text-xs break-all">
                                                {!! app(\App\Services\BbcodeService::class)->parse($status->content) !!}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-8">
                                    <i class="material-icons !text-3xl text-zinc-600 mb-3 align-middle">rss_feed</i>
                                    <p class="text-zinc-500">No recent activity</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Forum Posts Tab (Mobile) -->
                    <div x-show="tab==='forum'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4">
                        <h2 class="text-lg font-bold text-white mb-4 flex items-center">
                            <i class="material-icons !text-base text-orange-400 mr-2 align-middle">forum</i>Recent Posts
                        </h2>
                        <div class="space-y-4">
                            @forelse($user->recentPosts ?? [] as $post)
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-3">
                                    <div class="flex justify-between items-start mb-1">
                                        <a href="{{ route('topics.show', $post->topic) }}" class="text-orange-400 hover:text-orange-300 font-medium text-xs">
                                            {{ $post->topic->title }}
                                        </a>
                                        <span class="text-zinc-500 text-[10px]">{{ $post->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-zinc-300 text-xs break-all">{!! Str::limit(strip_tags(app(\App\Services\BbcodeService::class)->parse($post->content)), 80) !!}</p>
                                </div>
                            @empty
                                <div class="text-center py-8">
                                    <i class="material-icons !text-3xl text-zinc-600 mb-3 align-middle">forum</i>   
                                    <p class="text-zinc-500">No forum posts yet</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                    
                    <!-- Game Servers Tab (Mobile) -->
                    @if(!empty($cs16ServerStats))
                    <div x-show="tab==='servers'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                        <h2 class="text-xl font-bold text-white mb-6 flex items-center">
                            <i class="material-icons !text-base text-orange-400 mr-3 align-middle">games</i>Game Servers
                        </h2>
                        
                        <div x-data="{ activeServer: {{ array_key_first($cs16ServerStats) ?? 'null' }} }" class="space-y-4">
                            <!-- Server Selection -->
                            <div class="flex flex-wrap gap-2 mb-4">
                                @foreach($cs16ServerStats as $serverId => $serverData)
                                    <button @click="activeServer = {{ $serverId }}" 
                                            :class="activeServer === {{ $serverId }} ? 'bg-orange-500 text-white' : 'bg-zinc-800 text-zinc-300'"
                                            class="px-2 py-1 rounded-lg text-xs font-medium transition-all">
                                        <div class="flex items-center">
                                            {{ $serverData['server']->name }}
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                            
                            <!-- Server Stats Content -->
                            @foreach($cs16ServerStats as $serverId => $serverData)
                                <div x-show="activeServer === {{ $serverId }}" class="space-y-4" x-transition>
                                    <!-- Player Summary Card -->
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl overflow-hidden">
                                        <div class="p-3 border-b border-zinc-700 bg-gradient-to-r from-zinc-800 to-zinc-900/70">
                                            @php
                                                // Fix for ranking - if rank is 0, we set it to 1 since that matches the server page
                                                $playerRank = isset($serverData['stats']['rank']) && $serverData['stats']['rank'] > 0 
                                                    ? $serverData['stats']['rank'] 
                                                    : 1;
                                                    
                                                // Calculate total players if not provided
                                                $totalPlayers = isset($serverData['stats']['total_players']) && $serverData['stats']['total_players'] > 0
                                                    ? $serverData['stats']['total_players']
                                                    : '?';
                                            @endphp
                                            
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <div class="text-zinc-400 text-xs mb-1">Server Rank</div>
                                                    <div class="flex items-center">
                                                        @if($playerRank <= 3)
                                                            <div class="w-5 h-5 rounded-full bg-gradient-to-r {{ $playerRank == 1 ? 'from-yellow-400 to-yellow-600' : ($playerRank == 2 ? 'from-gray-300 to-gray-500' : 'from-amber-700 to-amber-900') }} flex items-center justify-center mr-1">
                                                                <span class="text-white text-xs font-bold">{{ $playerRank }}</span>
                                                            </div>
                                                        @endif
                                                        <div class="text-zinc-100 text-sm font-medium">
                                                            Rank #{{ $playerRank }}
                                                            <span class="text-xs text-zinc-400 inline">of {{ $totalPlayers }} players</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-zinc-400 text-xs mb-0">Score</div>
                                                    <div class="text-orange-400 text-sm font-medium">{{ number_format($serverData['stats']['score'] ?? 0) }}</div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Stats Overview -->
                                        <div class="p-3">
                                            <!-- Combat Stats -->
                                            <div class="grid grid-cols-2 gap-3">
                                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2.5">
                                                    <div class="flex justify-between items-center mb-1">
                                                        <span class="text-zinc-300 text-xs font-medium">K/D Ratio</span>
                                                        <span class="text-orange-400 text-xs">{{ $serverData['stats']['kd'] ?? 0 }}</span>
                                                    </div>
                                                    <div class="flex items-end gap-1">
                                                        <div class="flex-1">
                                                            <div class="h-1.5 bg-zinc-700 rounded-sm mb-1">
                                                                <div class="h-full bg-orange-500 rounded-sm" style="width: {{ min(100, ($serverData['stats']['kills'] / max(1, $serverData['stats']['kills'] + $serverData['stats']['deaths'])) * 100) }}%;"></div>
                                                            </div>
                                                            <div class="flex justify-between text-xs">
                                                                <span class="text-orange-400">{{ $serverData['stats']['kills'] ?? 0 }}</span>
                                                                <span class="text-red-400">{{ $serverData['stats']['deaths'] ?? 0 }}</span>
                                                            </div>
                                                            <div class="flex justify-between text-zinc-500 text-tiny">
                                                                <span>Kills</span>
                                                                <span>Deaths</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2.5">
                                                    <div class="flex justify-between items-center mb-1">
                                                        <span class="text-zinc-300 text-xs font-medium">Headshots</span>
                                                        <span class="text-orange-400 text-xs">{{ $serverData['stats']['hs_percent'] ?? 0 }}%</span>
                                                    </div>
                                                    <div class="flex items-end gap-1">
                                                        <div class="flex-1">
                                                            <div class="h-1.5 bg-zinc-700 rounded-sm mb-1">
                                                                <div class="h-full bg-yellow-500 rounded-sm" style="width: {{ min(100, ($serverData['stats']['headshots'] / max(1, $serverData['stats']['kills'])) * 100) }}%;"></div>
                                                            </div>
                                                            <div class="flex justify-between text-xs">
                                                                <span class="text-yellow-400">{{ $serverData['stats']['headshots'] ?? 0 }}</span>
                                                                <span class="text-zinc-400">{{ $serverData['stats']['kills'] ?? 0 }}</span>
                                                            </div>
                                                            <div class="flex justify-between text-zinc-500 text-tiny">
                                                                <span>HS</span>
                                                                <span>Kills</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Accuracy & Rounds -->
                                            <div class="grid grid-cols-2 gap-3 mt-3">
                                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2.5">
                                                    <div class="flex justify-between items-center mb-1">
                                                        <span class="text-zinc-300 text-xs font-medium">Accuracy</span>
                                                        <span class="text-orange-400 text-xs">{{ $serverData['stats']['accuracy'] ?? 0 }}%</span>
                                                    </div>
                                                    <div class="flex items-end gap-1">
                                                        <div class="flex-1">
                                                            <div class="h-1.5 bg-zinc-700 rounded-sm mb-1">
                                                                <div class="h-full bg-blue-500 rounded-sm" style="width: {{ min(100, ($serverData['stats']['hits'] / max(1, $serverData['stats']['shots'])) * 100) }}%;"></div>
                                                            </div>
                                                            <div class="flex justify-between text-xs">
                                                                <span class="text-blue-400">{{ $serverData['stats']['hits'] ?? 0 }}</span>
                                                                <span class="text-zinc-400">{{ $serverData['stats']['shots'] ?? 0 }}</span>
                                                            </div>
                                                            <div class="flex justify-between text-zinc-500 text-tiny">
                                                                <span>Hits</span>
                                                                <span>Shots</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2.5">
                                                    <div class="flex justify-between items-center mb-1">
                                                        <span class="text-zinc-300 text-xs font-medium">Activity</span>
                                                    </div>
                                                    <div class="grid grid-cols-2 gap-1">
                                                        <div>
                                                            <div class="mb-0.5 text-zinc-300">{{ gmdate('H\h i\m', (int)($serverData['stats']['playtime'] ?? 0)) }}</div>
                                                            <div class="text-tiny text-xs text-zinc-500">Playtime</div>
                                                        </div>
                                                        <div>
                                                            <div class="ad mb-0.5 text-zinc-300">
                                                                @if($serverData['stats']['last_connect'])
                                                                    @php
                                                                        $lastConnect = $serverData['stats']['last_connect'];
                                                                        $lastSeenDate = is_numeric($lastConnect) 
                                                                            ? \Carbon\Carbon::createFromTimestamp($lastConnect) 
                                                                            : \Carbon\Carbon::parse($lastConnect);
                                                                    @endphp
                                                                    {{ $lastSeenDate->diffForHumans() }}
                                                                @else
                                                                    N/A
                                                                @endif
                                                            </div>
                                                            <div class="text-tiny text-xs text-zinc-500">Last Seen</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Top Weapons -->
                                    @if(!empty($serverData['stats']['weapons']))
                                        <div x-data="{ activeWeapon: null }" class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-3">
                                            <h3 class="text-zinc-200 text-sm font-medium mb-3">Weapons</h3>
                                            
                                            @php
                                                $topWeapons = collect($serverData['stats']['weapons'])
                                                    ->sortByDesc('kills')
                                                    ->take(5);
                                            @endphp
                                            
                                            <div class="space-y-2">
                                                @foreach($topWeapons as $index => $weapon)
                                                    @php
                                                        $weaponName = str_replace('weapon_', '', $weapon->weapon);
                                                        $weaponAccuracy = $weapon->shots > 0 ? round(($weapon->hits / $weapon->shots) * 100, 1) : 0;
                                                        $hspct = $weapon->kills > 0 ? round(($weapon->hs_kills / $weapon->kills) * 100, 1) : 0;
                                                    @endphp
                                                    <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg">
                                                        <div class="p-2">
                                                            <div class="flex justify-between items-center">
                                                                <div>
                                                                    <div class="text-white font-medium capitalize text-sm">{{ $weaponName }}</div>
                                                                    <div class="text-zinc-400 text-xs">{{ $weapon->kills }} kills / {{ $weapon->hs_kills }} HS ({{ $hspct }}%)</div>
                                                                </div>
                                                                <button @click="activeWeapon = activeWeapon === {{ $index }} ? null : {{ $index }}" class="text-orange-400 text-xs px-2 py-1">
                                                                    <span x-show="activeWeapon !== {{ $index }}">Details</span>
                                                                    <span x-show="activeWeapon === {{ $index }}">Hide</span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                        
                                                        <div x-show="activeWeapon === {{ $index }}" x-transition class="bg-zinc-900/50 p-2 border-t border-zinc-700 text-xs">
                                                            <div class="grid grid-cols-2 gap-2">
                                                                <div>
                                                                    <div class="text-zinc-400">Shots</div>
                                                                    <div class="text-white font-medium">{{ $weapon->shots }}</div>
                                                                </div>
                                                                <div>
                                                                    <div class="text-zinc-400">Hits</div>
                                                                    <div class="text-white font-medium">{{ $weapon->hits }}</div>
                                                                </div>
                                                                <div>
                                                                    <div class="text-zinc-400">Damage</div>
                                                                    <div class="text-white font-medium">{{ $weapon->damage }}</div>
                                                                </div>
                                                                <div>
                                                                    <div class="text-zinc-400">Accuracy</div>
                                                                    <div class="text-white font-medium">{{ $weaponAccuracy }}%</div>
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mt-2">
                                                                <div class="text-zinc-400">Hit Locations</div>
                                                                <div class="grid grid-cols-4 gap-1 mt-1">
                                                                    @php
                                                                        $hitLocations = [
                                                                            'Head' => $weapon->h_0,
                                                                            'Chest' => $weapon->h_1,
                                                                            'Stomach' => $weapon->h_2,
                                                                            'L.Arm' => $weapon->h_3,
                                                                            'R.Arm' => $weapon->h_4,
                                                                            'L.Leg' => $weapon->h_5,
                                                                            'R.Leg' => $weapon->h_6,
                                                                            'Shield' => $weapon->h_7
                                                                        ];
                                                                        $totalHits = array_sum($hitLocations);
                                                                    @endphp
                                                                    
                                                                    @foreach($hitLocations as $location => $hits)
                                                                        @if($hits > 0)
                                                                            <div class="text-center p-1 bg-zinc-800 rounded border border-zinc-700">
                                                                                <div class="text-white">{{ $hits }}</div>
                                                                                <div class="text-zinc-500 text-tiny">{{ $location }}</div>
                                                                            </div>
                                                                        @endif
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                                
                                                @if(count($serverData['stats']['weapons']) > 5)
                                                    <div class="text-center text-xs text-zinc-400 mt-2">
                                                        +{{ count($serverData['stats']['weapons']) - 5 }} more weapons
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Steam Tab (Mobile) -->
                    @if(!empty($steam))
                    <div x-show="tab==='steam'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                        <h2 class="text-xl font-bold text-white mb-6 flex items-center">
                            <i class="fab fa-steam text-orange-400 mr-3"></i>Steam Profile
                        </h2>

                        <!-- Steam Info -->
                        <div class="flex items-center gap-4 mb-6">
                            <img src="{{ $steam['summary']['avatarfull'] ?? $user->avatar_url }}" alt="Steam Avatar" class="w-16 h-16 rounded-xl border-2 border-orange-400">
                            <div>
                                <div class="text-white font-medium text-lg">{{ $steam['summary']['personaname'] ?? 'Steam User' }}</div>
                                <div class="text-zinc-400">{{ $steam['summary']['realname'] ?? '' }}</div>
                                @if(isset($steam['level']))
                                    <div class="text-orange-400 text-sm">Level {{ $steam['level'] }}</div>
                                @endif
                            </div>
                        </div>

                        @if($user->playing_server)
                            <div class="text-center mb-4">
                                <div class="text-xs text-zinc-400 uppercase tracking-wide">Currently playing on:</div>
                                <div class="mt-1 flex justify-center"><x-playing-server :server="$user->playing_server" size="md" /></div>
                            </div>
                        @endif

                        <!-- Steam Profile Link -->
                        <div class="text-center">
                            <a href="{{ $user->steam_profile_url ?? ('https://steamcommunity.com/profiles/' . $user->steam_id) }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-3 px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                                <i class="fab fa-steam"></i>
                                View Steam Profile
                                <i class="material-icons !text-sm align-middle">open_in_new</i>
                            </a>
                        </div>
                    </div>
                    @endif

                    <!-- Minecraft Tab (Mobile) -->
                    @if(!empty($minecraft['has_minecraft']))
                <div x-show="tab==='minecraft'" x-transition 
                    class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                        <h2 class="text-xl font-bold text-white mb-6 flex items-center">
                            <span class="material-icons text-green-400 mr-3">sports_esports</span>Minecraft Stats
                        </h2>
                        
                        <!-- Content container -->

                        <!-- Minecraft Info -->
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-16 h-16 rounded-xl border-2 border-green-400 bg-green-500/20 flex items-center justify-center">
                                <span class="material-icons text-green-400 !text-2xl">sports_esports</span>
                            </div>
                            <div>
                                <div class="text-white font-medium text-lg" id="minecraft-username">{{ $minecraft['minecraft_username'] ?? 'Minecraft Account' }}</div>
                                <div class="text-zinc-400">{{ $user->name }}'s Minecraft Account</div>
                                @if(isset($minecraft['linked_at']))
                                    <div class="text-green-400 text-sm">Linked {{ $minecraft['linked_at']->diffForHumans() }}</div>
                                @elseif(!empty($minecraft['minecraft_uuid']))
                                    <div class="text-green-400 text-sm" id="minecraft-linked-at">Account Linked</div>
                                @endif
                            </div>
                        </div>

                        @if($user->playing_server && $user->playing_server->game_type === 'minecraft')
                            <div class="text-center mb-4">
                                <div class="text-xs text-zinc-400 uppercase tracking-wide">Currently playing on:</div>
                                <div class="mt-1 flex justify-center"><x-playing-server :server="$user->playing_server" size="md" /></div>
                            </div>
                        @endif

                        <!-- Minecraft stats for mobile view -->
                        <div id="minecraft-stats-container-mobile">
                            <!-- Basic Information Section -->
                            @if(!empty($minecraft['stats']['basic_info']))
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-4">
                                <h4 class="text-white font-medium mb-3 flex items-center text-sm">
                                    <span class="material-icons text-blue-400 mr-2">person</span>
                                    Basic Information
                                </h4>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="bg-zinc-900/50 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-1">Player Name</div>
                                        <div class="text-white font-medium text-sm">{{ $minecraft['stats']['basic_info']['name'] ?? $minecraft['minecraft_username'] ?? 'Unknown' }}</div>
                                    </div>
                                    @if(isset($minecraft['stats']['basic_info']['registered']))
                                    <div class="bg-zinc-900/50 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-1">Registered</div>
                                        <div class="text-white text-sm">{{ $minecraft['stats']['basic_info']['registered']->format('n/j/Y') }}</div>
                                    </div>
                                    @endif
                                    @if(isset($minecraft['stats']['basic_info']['times_kicked']))
                                    <div class="bg-zinc-900/50 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-1">Times Kicked</div>
                                        <div class="text-white font-bold text-sm">{{ $minecraft['stats']['basic_info']['times_kicked'] }}</div>
                                    </div>
                                    @endif
                                    @if(isset($minecraft['stats']['basic_info']['opped']))
                                    <div class="bg-zinc-900/50 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-1">Operator Status</div>
                                        <div class="text-white flex items-center text-sm">
                                            <span class="material-icons !text-xs mr-1 {{ $minecraft['stats']['basic_info']['opped'] ? 'text-green-400' : 'text-red-400' }}">
                                                {{ $minecraft['stats']['basic_info']['opped'] ? 'verified' : 'cancel' }}
                                            </span>
                                            {{ $minecraft['stats']['basic_info']['opped'] ? 'Yes' : 'No' }}
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            @endif

                            <!-- Session & Activity Statistics -->
                            @if(!empty($minecraft['stats']['session_stats']))
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-4">
                                <h4 class="text-white font-medium mb-3 flex items-center text-sm">
                                    <span class="material-icons text-orange-400 mr-2">schedule</span>
                                    Session Activity
                                </h4>
                                <div class="grid grid-cols-2 gap-3 mb-3">
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-orange-400 text-lg font-bold">{{ $minecraft['stats']['session_stats']['total_playtime'] ?? '0s' }}</div>
                                        <div class="text-zinc-400 text-xs">Playtime</div>
                                    </div>
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-blue-400 text-lg font-bold">{{ $minecraft['stats']['session_stats']['session_count'] ?? 0 }}</div>
                                        <div class="text-zinc-400 text-xs">Sessions</div>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-yellow-400 text-sm font-bold">{{ $minecraft['stats']['session_stats']['total_active'] ?? '0s' }}</div>
                                        <div class="text-zinc-400 text-xs">Active</div>
                                    </div>
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-amber-400 text-sm font-bold">{{ $minecraft['stats']['session_stats']['total_afk'] ?? '0s' }}</div>
                                        <div class="text-zinc-400 text-xs">AFK</div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            <!-- Combat Statistics -->
                            @if(!empty($minecraft['stats']['combat_stats']))
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-4">
                                <h4 class="text-white font-medium mb-3 flex items-center text-sm">
                                    <span class="material-icons text-red-400 mr-2">local_fire_department</span>
                                    Combat Statistics
                                </h4>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-orange-400 text-lg font-bold">{{ $minecraft['stats']['combat_stats']['player_kills'] ?? 0 }}</div>
                                        <div class="text-zinc-400 text-xs">Player Kills</div>
                                    </div>
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-yellow-400 text-lg font-bold">{{ $minecraft['stats']['combat_stats']['mob_kills'] ?? 0 }}</div>
                                        <div class="text-zinc-400 text-xs">Mob Kills</div>
                                    </div>
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-purple-400 text-lg font-bold">{{ $minecraft['stats']['combat_stats']['deaths'] ?? 0 }}</div>
                                        <div class="text-zinc-400 text-xs">Deaths</div>
                                    </div>
                                    @php
                                        $playerKills = $minecraft['stats']['combat_stats']['player_kills'] ?? 0;
                                        $deaths = $minecraft['stats']['combat_stats']['deaths'] ?? 0;
                                        $kd = $deaths > 0 ? round($playerKills / $deaths, 2) : $playerKills;
                                    @endphp
                                    <div class="bg-zinc-900/50 rounded-lg p-3 text-center">
                                        <div class="text-cyan-400 text-lg font-bold">{{ $kd }}</div>
                                        <div class="text-zinc-400 text-xs">K/D Ratio</div>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- Stats Grid -->
                        @if(!empty($minecraft['stats']['session_stats']))
                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                <div class="text-2xl font-bold text-green-400">{{ $minecraft['stats']['session_stats']['total_playtime'] ?? '0s' }}</div>
                                <div class="text-zinc-400 text-sm">Total Playtime</div>
                            </div>
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center">
                                <div class="text-2xl font-bold text-blue-400">{{ $minecraft['stats']['session_stats']['session_count'] ?? 0 }}</div>
                                <div class="text-zinc-400 text-sm">Sessions</div>
                            </div>
                        </div>
                        @endif
                        
                        <!-- Extended Stats for Mobile -->
                        
                        <!-- Basic Stats -->
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-4">
                            <h3 class="text-md font-semibold text-white mb-3">Basic Statistics</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="text-center">
                                    <div class="text-lg font-bold text-red-400">{{ $minecraft['stats']['basic_info']['times_kicked'] ?? 0 }}</div>
                                    <div class="text-xs text-zinc-400">Times Kicked</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-lg font-bold text-orange-400">{{ $minecraft['stats']['combat_stats']['player_kills'] ?? 0 }}</div>
                                    <div class="text-xs text-zinc-400">Player Kills</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-lg font-bold text-yellow-400">{{ $minecraft['stats']['combat_stats']['mob_kills'] ?? 0 }}</div>
                                    <div class="text-xs text-zinc-400">Mob Kills</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-lg font-bold text-purple-400">{{ $minecraft['stats']['combat_stats']['deaths'] ?? 0 }}</div>
                                    <div class="text-xs text-zinc-400">Deaths</div>
                                </div>
                            </div>
                        </div>

                        <!-- Session Statistics -->
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-4">
                            <h3 class="text-md font-semibold text-white mb-3">Session Statistics</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="text-center">
                                    <div class="text-lg font-bold text-green-400">{{ $minecraft['stats']['session_stats']['total_playtime'] ?? '0s' }}</div>
                                    <div class="text-xs text-zinc-400">Total Playtime</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-lg font-bold text-orange-400">{{ $minecraft['stats']['session_stats']['total_active'] ?? '0s' }}</div>
                                    <div class="text-xs text-zinc-400">Total Active</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-lg font-bold text-amber-400">{{ $minecraft['stats']['session_stats']['total_afk'] ?? '0s' }}</div>
                                    <div class="text-xs text-zinc-400">Total AFK</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-lg font-bold text-blue-400">{{ $minecraft['stats']['session_stats']['session_count'] ?? 0 }}</div>
                                    <div class="text-xs text-zinc-400">Sessions</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Additional Statistics -->
                        @if(!empty($minecraft['stats']['extension_data']))
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-4">
                            <h3 class="text-md font-semibold text-white mb-3">Additional Statistics</h3>
                            <div class="space-y-3">
                                @foreach($minecraft['stats']['extension_data'] as $key => $value)
                                    @php
                                        $hasContent = is_array($value) ? !empty($value) : ($value !== null && $value !== '');
                                        $label = ucwords(str_replace('_', ' ', $key));
                                        if (is_array($value) && isset($value['display_name'])) {
                                            $label = $value['display_name'];
                                        }
                                    @endphp
                                    @if($hasContent)
                                    <div class="flex justify-between items-start">
                                        <span class="text-zinc-400 text-sm">{{ $label }}:</span>
                                        <div class="text-white text-right max-w-[60%] break-words">
                                            @if(($key === 'prefix' || $key === 'suffix'))
                                                @php
                                                    $formattedValue = $value;
                                                    try {
                                                        // Normalize to array for parsing
                                                        $maybeJson = is_array($value) ? json_encode($value) : (string)$value;
                                                        if (is_string($maybeJson) && (str_starts_with($maybeJson, '{') || str_starts_with($maybeJson, '['))) {
                                                            $jsonData = json_decode($maybeJson, true);
                                                            if ($jsonData && is_array($jsonData)) {
                                                                // Format Minecraft color codes for display
                                                                if (isset($jsonData['text']) && isset($jsonData['color'])) {
                                                                    $textColor = match($jsonData['color']) {
                                                                        'black' => 'text-black',
                                                                        'dark_blue' => 'text-blue-800',
                                                                        'dark_green' => 'text-green-800',
                                                                        'dark_aqua' => 'text-cyan-700',
                                                                        'dark_red' => 'text-red-800',
                                                                        'dark_purple' => 'text-purple-800',
                                                                        'gold' => 'text-amber-500',
                                                                        'gray' => 'text-gray-400',
                                                                        'dark_gray' => 'text-gray-600',
                                                                        'blue' => 'text-blue-500',
                                                                        'green' => 'text-green-500',
                                                                        'aqua' => 'text-cyan-400',
                                                                        'red' => 'text-red-500',
                                                                        'light_purple' => 'text-purple-400',
                                                                        'yellow' => 'text-yellow-400',
                                                                        'white' => 'text-white',
                                                                        default => 'text-white'
                                                                    };
                                                                    $boldClass = isset($jsonData['bold']) && $jsonData['bold'] ? 'font-bold' : '';
                                                                    $italicClass = isset($jsonData['italic']) && $jsonData['italic'] ? 'italic' : '';
                                                                    $underlineClass = isset($jsonData['underlined']) && $jsonData['underlined'] ? 'underline' : '';
                                                                    
                                                                    $formattedValue = '<span class="bg-zinc-700 px-2 py-1 rounded inline-flex items-center">';
                                                                    // Check if text is an array and convert to string if needed
                                                                    $textRaw = $jsonData['text'] ?? '';
                                                                    $text = is_array($textRaw) || is_object($textRaw) ? json_encode($textRaw) : (string)$textRaw;
                                                                    $formattedValue .= '<span class="' . $textColor . ' ' . $boldClass . ' ' . $italicClass . ' ' . $underlineClass . '">' . e($text) . '</span>';
                                                                    $formattedValue .= '</span>';
                                                                } else {
                                                                    // Handle complex JSON structures with "extra" arrays
                                                                    $formattedValue = '<span class="bg-zinc-700 px-2 py-1 rounded inline-flex items-center">';
                                                                    
                                                                    if (isset($jsonData['extra']) && is_array($jsonData['extra'])) {
                                                                        foreach ($jsonData['extra'] as $part) {
                                                                            if (isset($part['text'])) {
                                                                                $textColor = isset($part['color']) ? match($part['color']) {
                                                                                    'black' => 'text-black',
                                                                                    'dark_blue' => 'text-blue-800',
                                                                                    'dark_green' => 'text-green-800',
                                                                                    'dark_aqua' => 'text-cyan-700',
                                                                                    'dark_red' => 'text-red-800',
                                                                                    'dark_purple' => 'text-purple-800',
                                                                                    'gold' => 'text-amber-500',
                                                                                    'gray' => 'text-gray-400',
                                                                                    'dark_gray' => 'text-gray-600',
                                                                                    'blue' => 'text-blue-500',
                                                                                    'green' => 'text-green-500',
                                                                                    'aqua' => 'text-cyan-400',
                                                                                    'red' => 'text-red-500',
                                                                                    'light_purple' => 'text-purple-400',
                                                                                    'yellow' => 'text-yellow-400',
                                                                                    'white' => 'text-white',
                                                                                    default => 'text-white'
                                                                                } : 'text-white';
                                                                                
                                                                                $boldClass = !empty($part['bold']) ? 'font-bold' : '';
                                                                                $italicClass = !empty($part['italic']) ? 'italic' : '';
                                                                                $underlineClass = !empty($part['underlined']) ? 'underline' : '';
                                                                                $textRaw = $part['text'];
                                                                                $text = is_array($textRaw) || is_object($textRaw) ? json_encode($textRaw) : (string)$textRaw;
                                                                                $formattedValue .= '<span class="' . $textColor . ' ' . $boldClass . ' ' . $italicClass . ' ' . $underlineClass . '">' . e($text) . '</span>';
                                                                            }
                                                                        }
                                                                    }
                                                                    
                                                                    $formattedValue .= '</span>';
                                                                }
                                                            }
                                                        }
                                                    } catch (Exception $e) {
                                                        // If we can't parse it, just show the original
                                                        $fallback = is_array($value) || is_object($value) ? json_encode($value) : (string)$value;
                                                        $formattedValue = '<span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">' . e($fallback) . '</span>';
                                                    }
                                                @endphp
                                                {!! $formattedValue !!}
                                            @elseif(is_array($value))
                                                @php
                                                    $actual = $value['value'] ?? null;
                                                @endphp
                                                @if($actual !== null)
                                                    @if(is_numeric($actual))
                                                        {{ number_format($actual) }}
                                                    @else
                                                        {{ (string)$actual }}
                                                    @endif
                                                @else
                                                    <span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">{{ json_encode($value) }}</span>
                                                @endif
                                            @elseif(is_object($value))
                                                <span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">{{ json_encode($value) }}</span>
                                            @elseif(is_string($value) && str_contains($value, '{'))
                                                <span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">{{ $value }}</span>
                                            @elseif(is_numeric($value))
                                                {{ number_format($value) }}
                                            @elseif(is_string($value))
                                                {{ $value }}
                                            @else
                                                {{ json_encode($value) }}
                                            @endif
                                        </div>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        @endif
                        
                        <!-- Seen Nicknames -->
                        @if(!empty($minecraft['stats']['nicknames']))
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-4">
                            <h3 class="text-md font-semibold text-white mb-3">Seen Nicknames</h3>
                            <div class="space-y-2">
                                @php
                                    // Filter out duplicate nicknames and keep only the most recent one
                                    $uniqueNicknames = [];
                                    foreach($minecraft['stats']['nicknames'] as $nickname) {
                                        $nick = $nickname['nickname'];
                                        // If this nickname doesn't exist yet or has a more recent date, update it
                                        if(!isset($uniqueNicknames[$nick]) || $nickname['last_seen'] > $uniqueNicknames[$nick]['last_seen']) {
                                            $uniqueNicknames[$nick] = $nickname;
                                        }
                                    }
                                    // Sort by last seen date (newest first)
                                    usort($uniqueNicknames, function($a, $b) {
                                        return $b['last_seen']->getTimestamp() - $a['last_seen']->getTimestamp();
                                    });
                                    // Get the first 5 for mobile
                                    $uniqueNicknames = array_slice($uniqueNicknames, 0, 5);

                                    // uses global helper parseMinecraftColorCodes()
                                @endphp

                                @foreach($uniqueNicknames as $nickname)
                                <div class="flex justify-between items-center py-2 border-b border-zinc-700 last:border-b-0">
                                    <div class="font-medium">
                                        @if(str_contains($nickname['nickname'], '§'))
                                            {!! parseMinecraftColorCodes($nickname['nickname']) !!}
                                        @else
                                            <span class="text-white">{{ $nickname['nickname'] }}</span>
                                        @endif
                                    </div>
                                    <div class="text-zinc-400 text-sm">{{ $nickname['last_seen']->format('n/j/Y') }}</div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <!-- Minecraft Profile Link -->
                        <div class="text-center">
                            <a href="{{ route('servers.show', ['server' => 8]) }}" 
                               class="inline-flex items-center gap-3 px-6 py-3 bg-green-500 hover:bg-green-600 text-white rounded-xl font-medium transition-all duration-200">
                                <span class="material-icons">sports_esports</span>
                                View Server Stats
                                <span class="material-icons !text-sm align-middle">open_in_new</span>
                            </a>
                        </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Desktop Tabs (pill style) -->
            <div class="hidden lg:block mb-8">
                <div class="flex gap-2 bg-zinc-900/50 border border-zinc-800 rounded-xl p-1.5">
                    <button @click="tab='info'; _switchProfileTab('info')"
                            :class="tab==='info' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">person</i>Info
                    </button>
                    <button @click="tab='feed'; _switchProfileTab('feed')"
                            :class="tab==='feed' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">rss_feed</i>Feed
                    </button>
                    <button @click="tab='forum'; _switchProfileTab('forum')"
                            :class="tab==='forum' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">forum</i>Posts
                    </button>
                    @if(!empty($cs16ServerStats))
                    <button @click="tab='servers'; _switchProfileTab('servers')"
                            :class="tab==='servers' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">games</i>Stats
                    </button>
                    @endif
                    @if(!empty($steam))
                    <button @click="tab='steam'; _switchProfileTab('steam')"
                            :class="tab==='steam' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="fab fa-steam !text-base mr-2"></i>Steam
                    </button>
                    @endif
                    @if(!empty($minecraft['has_minecraft']))
                    <button @click="tab='minecraft'; _switchProfileTab('minecraft')"
                            :class="tab==='minecraft' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">sports_esports</i>Minecraft
                    </button>
                    @endif
                </div>
                <!-- Desktop Tab Content -->
                <div class="space-y-6">
                <!-- Info Tab -->
                <div x-show="tab==='info'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100"
                     :class="{'hidden': tab !== 'info'}" class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 shadow-xl mt-[24px]">
                    
                    @if($user->is_site_banned)
                    <x-ban-status-badge :user="$user" :showDetails="true" :showAppealLink="true" size="lg" />
                    @endif                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="material-icons text-orange-400 mr-3">emoji_events</i>Achievements & Stats
                        </h2>
                    </div>

                    <!-- Badges Section -->
                    @if(($user->badges ?? collect())->isNotEmpty())
                        <div class="mb-8">
                            <h3 class="text-sm font-medium text-zinc-400 mb-3 uppercase tracking-wide">Badges</h3>
                            <div class="flex flex-wrap items-center gap-3">
                                @foreach($user->badges as $badge)
                                    <div class="group relative">
                                        <img src="{{ $badge->image_path }}" alt="{{ $badge->name }}"
                                             class="h-100 transition-transform group-hover:scale-110"
                                             title="{{ $badge->name }}"/>
                                        <div class="absolute -top-8 left-1/2 transform -translate-x-1/2 bg-zinc-800 text-white text-xs px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                                            {{ $badge->name }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Level Section -->
                    @if($user->level)
                        <div class="mb-8">
                            <h3 class="text-sm font-medium text-zinc-400 mb-3 uppercase tracking-wide">Level</h3>
                            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center">
                                        <span class="material-icons mr-3 text-lg" style="color: {{ $user->level->color }};">{{ $user->level->icon ?? 'grade' }}</span>
                                        <div>
                                            <div class="text-white font-medium">{{ $user->level->name }}</div>
                                            <div class="text-zinc-400 text-sm">{{ $user->total_xp ?? 0 }} XP</div>
                                            @if($user->xpMultiplier() > 1.0)
                                                @php $multiplierInfo = $user->getActiveXpMultiplierSource(); @endphp
                                                <div class="mt-1 flex items-center gap-1">
                                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-purple-900/50 text-purple-300 border border-purple-700/50">
                                                        <span class="material-icons !text-xs mr-1">trending_up</span>
                                                        {{ number_format($user->xpMultiplier(), 1) }}x
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    @php
                                        $nextLevel = \App\Models\Level::where('min_xp', '>', $user->level->min_xp)->orderBy('min_xp')->first();
                                        $currentLevelMin = $user->level->min_xp;
                                        $nextLevelMin = $nextLevel ? $nextLevel->min_xp : $user->level->max_xp ?? $currentLevelMin + 1000;
                                        $progressPercent = $nextLevelMin > $currentLevelMin ? min(100, (($user->total_xp - $currentLevelMin) / ($nextLevelMin - $currentLevelMin)) * 100) : 100;
                                    @endphp
                                    @if($nextLevel)
                                        <div class="text-right">
                                            <div class="text-zinc-400 text-sm">Next: {{ $nextLevel->name }}</div>
                                            <div class="text-zinc-500 text-xs">{{ $nextLevelMin - $user->total_xp }} XP needed</div>
                                        </div>
                                    @endif
                                </div>
                                @if($nextLevel)
                                    <div class="w-full bg-zinc-800 rounded-full h-2">
                                        <div class="bg-orange-500 h-2 rounded-full transition-all duration-300"
                                             style="width: {{ $progressPercent }}%"></div>
                                    </div>
                                    <div class="flex justify-between text-xs text-zinc-500 mt-1">
                                        <span>{{ $currentLevelMin }} XP</span>
                                        <span>{{ $nextLevelMin }} XP</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Gaming Activity Section -->
                    <div class="mb-8">
                        <h3 class="text-sm font-medium text-zinc-400 mb-4 uppercase tracking-wide flex items-center">
                            <i class="material-icons !text-base mr-2">sports_esports</i>Gaming Activity
                        </h3>
                        
                        @if(isset($currentlyPlaying) && $currentlyPlaying)
                            <div class="mb-6">
                                <div class="bg-gradient-to-r from-orange-900/30 to-orange-800/20 border border-orange-700/30 rounded-xl p-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-2 h-2 bg-orange-400 rounded-full animate-pulse"></div>
                                        <div class="flex-1">
                                            <a href="{{ route('servers.show', $currentlyPlaying['server']) }}" class="text-orange-300 font-medium hover:text-orange-200 transition">
                                                {{ $currentlyPlaying['server']->name }}
                                            </a>
                                            <div class="text-xs text-orange-500 mt-1">
                                                Playing since {{ $currentlyPlaying['last_seen']->diffForHumans() }}
                                            </div>
                                        </div>
                                        <a href="{{ route('servers.show', $currentlyPlaying['server']) }}" 
                                           class="bg-orange-700/50 hover:bg-orange-700/70 text-orange-100 text-xs font-medium py-1.5 px-3 rounded-lg transition-colors">
                                            Connect
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif
                        
                        @if(isset($serverHistory) && $serverHistory->isNotEmpty())
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-6">
                                <h4 class="text-zinc-300 font-medium mb-3">Recently Played Servers</h4>
                                <div class="space-y-3">
                                    @foreach($serverHistory->take(3) as $history)
                                        <div class="flex items-center justify-between py-2 border-b border-zinc-700/50 last:border-0">
                                            <div class="flex items-center gap-2">
                                                @if($history['is_online'])
                                                    <div class="w-1.5 h-1.5 bg-orange-400 rounded-full animate-pulse"></div>
                                                @endif
                                                <a href="{{ route('servers.show', $history['server']) }}" class="text-white hover:text-orange-300 transition">
                                                    {{ $history['server']->name }}
                                                </a>
                                            </div>
                                            <div class="text-xs text-zinc-500">
                                                Last played: {{ $history['last_seen']->diffForHumans() }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @elseif(!$currentlyPlaying)
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center mb-6">
                                <i class="material-icons text-zinc-600 !text-3xl mb-2">videogame_asset</i>
                                <p class="text-zinc-500">No server activity recorded</p>
                            </div>
                        @endif
                        
                    </div>
                    
                    <!-- Achievements Section -->
                    <div class="mb-8">
                        <h3 class="text-sm font-medium text-zinc-400 mb-4 uppercase tracking-wide">Achievements</h3>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            @forelse($user->achievements ?? [] as $achievement)
                                <div class="group bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 text-center hover:border-zinc-600 transition-all duration-200">
                                    <div class="w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition-transform"
                                         style="background: linear-gradient(135deg, {{ $achievement->color ?? '#10b981' }}, {{ $achievement->color ?? '#10b981' }}80);">
                                        <i class="{{ $achievement->icon ?? 'material-icons' }} text-white text-lg"></i>
                                    </div>
                                    <div class="font-medium text-sm text-white">{{ $achievement->name }}</div>
                                    @if($achievement->description)
                                        <div class="text-xs text-zinc-400 mt-1">{{ $achievement->description }}</div>
                                    @endif
                                </div>
                            @empty
                                <div class="col-span-full text-center py-8">
                                    <i class="material-icons text-zinc-600 text-3xl mb-3">emoji_events</i>
                                    <p class="text-zinc-500">No achievements unlocked yet</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Activity Feed Tab -->
                <div x-show="tab==='feed'" x-transition :class="{'hidden': tab !== 'feed'}" class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="material-icons text-orange-400 mr-3">rss_feed</i>Activity Feed
                        </h2>
                    </div>

                    @auth
                        @if(auth()->id() === $user->id)
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mb-6">
                                <form method="POST" action="{{ route('status.store') }}">
                                    @csrf
                                    <x-bbcode.toolbar :for="'status-content-desktop'" />
                                    <textarea id="status-content-desktop" name="content" rows="3"
                                              class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 resize-none"
                                              placeholder="Share what's on your mind..."></textarea>
                                    <div class="flex items-center justify-between mt-3">
                                        <span class="text-zinc-500 text-xs">Share an update with the community</span>
                                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                                            <i class="material-icons mr-2">edit</i>Post Update
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    @endauth

                    <div class="space-y-4">
                        @forelse(($statusUpdates ?? collect()) as $st)
                            <div id="status-{{ $st->id }}" class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-zinc-600 transition-colors">
                                <div class="flex items-start gap-4">
                                    <img src="{{ $st->user->avatar_url }}" class="w-10 h-10 rounded-xl border border-zinc-600" alt="avatar">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center gap-2">
                                                <x-user-link :user="$st->user" class="font-medium hover:underline" />
                                                <span class="text-zinc-500 text-sm">{{ $st->created_at->diffForHumans() }}</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex items-center text-zinc-400 text-sm">
                                                    <i class="material-icons mr-1">favorite</i>
                                                    <span id="su-like-{{ $st->id }}">{{ (int)($st->like_count ?? 0) }}</span>
                                                </span>
                                                @auth
                                                    <button id="su-like-btn-{{ $st->id }}" data-liked="{{ !empty($st->liked_by_me) ? '1' : '0' }}"
                                                            class="px-3 py-1 text-xs rounded-lg transition-all {{ !empty($st->liked_by_me) ? 'bg-orange-500/20 text-orange-400 border border-orange-500/30' : 'bg-zinc-700 text-zinc-300 hover:bg-zinc-600' }}"
                                                            onclick="window._toggleStatusLike({{ $st->id }})">
                                                        {{ !empty($st->liked_by_me) ? 'Liked' : 'Like' }}
                                                    </button>
                                                    @can('delete-status-update', $st)
                                                        <form method="POST" action="{{ route('status.destroy', $st) }}" class="inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="px-3 py-1 text-xs bg-red-500/20 text-red-400 border border-red-500/30 rounded-lg hover:bg-red-500/30 transition-all">Delete</button>
                                                        </form>
                                                    @endcan
                                                @endauth
                                            </div>
                                        </div>

                                        <div class="text-zinc-200 mb-3"><x-bbcode.render :content="$st->content" /></div>

                                        @if(($st->replies ?? collect())->isNotEmpty())
                                            <div class="space-y-2 pl-4 border-l-2 border-zinc-700">
                                                @foreach($st->replies as $rp)
                                                    <div id="reply-{{ $rp->id }}" class="bg-zinc-800/50 rounded-lg p-3">
                                                        <div class="flex items-center justify-between mb-1">
                                                            <span class="text-zinc-400 text-xs">
                                                                <x-user-link :user="$rp->user" class="hover:underline" /> • {{ $rp->created_at->diffForHumans() }}
                                                            </span>
                                                            <div class="flex items-center gap-2">
                                                                <span class="inline-flex items-center text-zinc-400 text-xs">
                                                                    <i class="material-icons !text-xs mr-1">favorite</i>
                                                                    <span id="reply-like-{{ $rp->id }}">{{ (int)($rp->likes_count ?? 0) }}</span>
                                                                </span>
                                                                @auth
                                                                    <button id="reply-like-btn-{{ $rp->id }}" data-liked="{{ !empty($rp->is_liked_by_me) ? '1' : '0' }}"
                                                                            class="text-xs transition-all {{ !empty($rp->is_liked_by_me) ? 'text-rose-400 hover:text-rose-300' : 'text-zinc-400 hover:text-rose-400' }}"
                                                                            onclick="window._toggleReplyLike({{ $rp->id }})">
                                                                        <i class="material-icons !text-xs">{{ !empty($rp->is_liked_by_me) ? 'favorite' : 'favorite_border' }}</i>
                                                                    </button>
                                                                @endauth
                                                                
                                                                @can('delete-status-reply', $rp)
                                                                    <form method="POST" action="{{ route('status.replies.destroy', $rp) }}" class="inline">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button class="text-red-400 hover:text-red-300 text-xs">Delete</button>
                                                                    </form>
                                                                @endcan
                                                            </div>
                                                        </div>
                                                        <div class="text-zinc-300 text-sm break-all"><x-bbcode.render :content="$rp->content" /></div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        @auth
                                            <div class="mt-3">
                                                <button type="button" class="text-orange-400 hover:text-orange-300 text-sm transition-colors" onclick="window._toggleReply({{ $st->id }})">
                                                    <i class="material-icons mr-1">reply</i>Reply
                                                </button>
                                                <div id="reply-form-{{ $st->id }}" class="mt-2 hidden">
                                                    <form method="POST" action="{{ route('status.reply', $st) }}">
                                                        @csrf
                                                        <div class="mb-1">
                                                            <x-bbcode.toolbar :for="'status-reply-content-' . $st->id" />
                                                        </div>
                                                        <textarea id="status-reply-content-{{ $st->id }}" name="content" rows="2"
                                                            class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 resize-y"
                                                            placeholder="Write a reply..."></textarea>
                                                        <div class="mt-2 text-right">
                                                            <button type="submit" class="px-3 py-1 bg-orange-500 hover:bg-orange-600 text-white text-sm rounded-lg transition-colors">
                                                                Submit
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endauth
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8">
                                <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                    <i class="material-icons !text-2xl text-zinc-600 mb-3 align-middle">rss_feed</i>
                                </div>
                                <p class="text-zinc-400">No status updates yet</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Forum Posts Tab -->
                <div x-show="tab==='forum'" x-transition :class="{'hidden': tab !== 'forum'}" class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="material-icons text-orange-400 mr-3">forum</i>Forum Posts
                        </h2>
                    </div>

                    <div class="space-y-4">
                        @forelse($user->recentPosts ?? [] as $post)
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 hover:border-zinc-600 transition-colors">
                                <div class="flex items-start justify-between mb-3">
                                    <a href="{{ route('topics.show', $post->topic) }}" class="text-orange-400 hover:text-orange-300 font-medium text-lg hover:underline">
                                        {{ $post->topic->title }}
                                    </a>
                                    <span class="text-zinc-500 text-sm ml-4 shrink-0">{{ $post->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-zinc-300 leading-relaxed break-all">
                                    <x-bbcode.render :content="Str::limit($post->content, 200)" />
                                </div>
                                <div class="flex items-center justify-between mt-3 pt-3 border-t border-zinc-700">
                                    <span class="text-zinc-500 text-sm">in {{ $post->topic->forum->name ?? 'Forum' }}</span>
                                    <a href="{{ route('topics.show', $post->topic) }}" class="text-orange-400 hover:text-orange-300 text-sm font-medium">
                                        Read More <i class="material-icons ml-1">arrow_forward</i>
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8">
                                <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                    <i class="material-icons !text-3xl text-zinc-600 mb-3 align-middle">forum</i>
                                </div>
                                <p class="text-zinc-400">No forum posts yet</p>
                            </div>
                        @endforelse
                    </div>
                </div>
                
                @if(!empty($cs16ServerStats))
                <!-- Game Servers Tab -->
                <div x-show="tab==='servers'" x-transition :class="{'hidden': tab !== 'servers'}" class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="material-icons text-orange-400 mr-3">games</i>Game Servers
                        </h2>
                    </div>

                    <div x-data="{ activeServer: {{ array_key_first($cs16ServerStats) ?? 'null' }} }" class="space-y-6">
                        <!-- Server Selection -->
                        <div class="flex flex-wrap gap-2">
                            @foreach($cs16ServerStats as $serverId => $serverData)
                                <button @click="activeServer = {{ $serverId }}" 
                                        :class="activeServer === {{ $serverId }} ? 'bg-orange-500 text-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700'"
                                        class="px-3 py-2 rounded-lg text-sm font-medium transition-all">
                                    <div class="flex items-center">
                                        {{ $serverData['server']->name }}
                                    </div>
                                </button>
                            @endforeach
                        </div>

                        <!-- Server Stats Content -->
                        @foreach($cs16ServerStats as $serverId => $serverData)
                            <div x-show="activeServer === {{ $serverId }}" x-transition class="space-y-6">
                                <!-- General Stats -->
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h3 class="text-zinc-200 font-medium mb-4 flex items-center">
                                        <i class="material-icons !text-base mr-2">leaderboard</i>General Stats
                                    </h3>
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-4 hover:border-orange-500/30 transition-all duration-200 group">
                                            <div class="text-zinc-400 text-xs mb-2 uppercase tracking-wide">Kills</div>
                                            <div class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors duration-200">{{ $serverData['stats']['kills'] ?? 0 }}</div>
                                            <div class="mt-2 w-full bg-zinc-700 rounded-full h-1">
                                                @php
                                                    $killPercent = min(100, (($serverData['stats']['kills'] ?? 0) / max(1, ($serverData['stats']['kills'] ?? 0) + ($serverData['stats']['deaths'] ?? 0))) * 100);
                                                @endphp
                                                <div class="bg-orange-500 h-1 rounded-full" style="width: {{ $killPercent }}%"></div>
                                            </div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-4 hover:border-orange-500/30 transition-all duration-200 group">
                                            <div class="text-zinc-400 text-xs mb-2 uppercase tracking-wide">Deaths</div>
                                            <div class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors duration-200">{{ $serverData['stats']['deaths'] ?? 0 }}</div>
                                            <div class="mt-2 w-full bg-zinc-700 rounded-full h-1">
                                                @php
                                                    $deathPercent = min(100, (($serverData['stats']['deaths'] ?? 0) / max(1, ($serverData['stats']['kills'] ?? 0) + ($serverData['stats']['deaths'] ?? 0))) * 100);
                                                @endphp
                                                <div class="bg-rose-500 h-1 rounded-full" style="width: {{ $deathPercent }}%"></div>
                                            </div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-4 hover:border-orange-500/30 transition-all duration-200 group">
                                            <div class="text-zinc-400 text-xs mb-2 uppercase tracking-wide">K/D Ratio</div>
                                            <div class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors duration-200">{{ $serverData['stats']['kd'] ?? 0 }}</div>
                                            <div class="mt-2 w-full bg-zinc-700 rounded-full h-1">
                                                @php
                                                    $kdRatio = floatval($serverData['stats']['kd'] ?? 0);
                                                    $kdPercent = min(100, ($kdRatio / 3) * 100); // Scale it so 3.0 KD is 100%
                                                @endphp
                                                <div class="bg-amber-500 h-1 rounded-full" style="width: {{ $kdPercent }}%"></div>
                                            </div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-4 hover:border-orange-500/30 transition-all duration-200 group">
                                            <div class="text-zinc-400 text-xs mb-2 uppercase tracking-wide">Headshots</div>
                                            <div class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors duration-200">
                                                {{ $serverData['stats']['headshots'] ?? 0 }} 
                                                <span class="text-xs text-zinc-400">({{ $serverData['stats']['hs_percent'] ?? 0 }}%)</span>
                                            </div>
                                            <div class="mt-2 w-full bg-zinc-700 rounded-full h-1">
                                                <div class="bg-blue-500 h-1 rounded-full" style="width: {{ $serverData['stats']['hs_percent'] ?? 0 }}%"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mt-4">
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-4 hover:border-orange-500/30 transition-all duration-200 group">
                                            <div class="text-zinc-400 text-xs mb-2 uppercase tracking-wide">Accuracy</div>
                                            <div class="flex items-center">
                                                <div class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors duration-200">{{ $serverData['stats']['accuracy'] ?? 0 }}%</div>
                                                <div class="ml-3 flex-1">
                                                    <div class="w-full bg-zinc-700 rounded-full h-1.5">
                                                        <div class="bg-orange-500 h-1.5 rounded-full" style="width: {{ $serverData['stats']['accuracy'] ?? 0 }}%"></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mt-3 text-xs text-zinc-500">Higher is better</div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-4 hover:border-orange-500/30 transition-all duration-200 group">
                                            <div class="text-zinc-400 text-xs mb-2 uppercase tracking-wide">Playtime</div>
                                            <div class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors duration-200">
                                                {{ gmdate('H\h i\m', (int)($serverData['stats']['playtime'] ?? 0)) }}
                                            </div>
                                            <div class="mt-3 text-xs text-zinc-500">
                                                @php
                                                    $hours = floor(($serverData['stats']['playtime'] ?? 0) / 3600);
                                                    $days = floor($hours / 24);
                                                @endphp
                                                {{ $days > 0 ? $days . ' days' : $hours . ' hours' }} total
                                            </div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-4 hover:border-orange-500/30 transition-all duration-200 group">
                                            <div class="text-zinc-400 text-xs mb-2 uppercase tracking-wide">Last Seen</div>
                                            <div class="text-xl font-bold text-white group-hover:text-orange-400 transition-colors duration-200">
                                                @if($serverData['stats']['last_connect'])
                                                    @php
                                                        // Handle both timestamp format and date string format
                                                        $lastConnect = $serverData['stats']['last_connect'];
                                                        $lastSeenDate = is_numeric($lastConnect) 
                                                            ? \Carbon\Carbon::createFromTimestamp($lastConnect) 
                                                            : \Carbon\Carbon::parse($lastConnect);
                                                    @endphp
                                                    {{ $lastSeenDate->diffForHumans() }}
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                            <div class="mt-3 text-xs text-zinc-500">
                                                @if($serverData['stats']['last_connect'])
                                                    {{ $lastSeenDate->format('M j, Y - H:i') }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Weapon Stats -->
                                @if(!empty($serverData['stats']['weapons']))
                                <div x-data="{ weaponDetailsOpen: null }" class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h3 class="text-zinc-200 font-medium mb-4 flex items-center">
                                        <i class="material-icons !text-base mr-2">gps_fixed</i>Weapon Stats
                                    </h3>
                                    
                                    <!-- Player Rank Information -->
                                    <div class="mb-6">
                                        <div class="bg-gradient-to-br from-zinc-800/70 to-zinc-700/50 border border-zinc-700 rounded-xl p-4">
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <div class="text-sm text-zinc-400 mb-1">Server Rank</div>
                                                    <div class="flex items-center">
                                                        @php
                                                            // Fix for ranking - if rank is 0, we set it to 1 since that matches the server page
                                                            $playerRank = isset($serverData['stats']['rank']) && $serverData['stats']['rank'] > 0 
                                                                ? $serverData['stats']['rank'] 
                                                                : 1;
                                                                
                                                            // Calculate total players if not provided
                                                            $totalPlayers = isset($serverData['stats']['total_players']) && $serverData['stats']['total_players'] > 0
                                                                ? $serverData['stats']['total_players']
                                                                : '?';
                                                        @endphp
                                                        @if($playerRank <= 3)
                                                            <div class="w-8 h-8 rounded-full bg-gradient-to-r {{ $playerRank == 1 ? 'from-yellow-400 to-yellow-600' : ($playerRank == 2 ? 'from-gray-300 to-gray-500' : 'from-amber-700 to-amber-900') }} flex items-center justify-center mr-2">
                                                                <span class="text-white font-bold">{{ $playerRank }}</span>
                                                            </div>
                                                        @endif
                                                        <div class="text-xl font-bold text-white">
                                                            Rank #{{ $playerRank }} 
                                                            <span class="text-xs text-zinc-400">of {{ $totalPlayers }} players</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-sm text-zinc-400 mb-1">Score</div>
                                                    <div class="text-xl font-bold text-orange-400">{{ number_format($serverData['stats']['score'] ?? 0) }}</div>
                                                    <div class="text-xs text-zinc-500 mt-1">Total Players: {{ $serverData['stats']['total_players'] ?? 'N/A' }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full table-auto">
                                            <thead>
                                                <tr class="border-b border-zinc-700">
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-sm">Weapon</th>
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-sm">Kills</th>
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-sm">Deaths</th>
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-sm">Headshots</th>
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-sm">Accuracy</th>
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-sm">Details</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    // Sort weapons by kills in descending order
                                                    usort($serverData['stats']['weapons'], function($a, $b) {
                                                        return $b->kills - $a->kills;
                                                    });
                                                @endphp
                                                @foreach($serverData['stats']['weapons'] as $weaponId => $weapon)
                                                    @php
                                                        $weaponName = str_replace('weapon_', '', $weapon->weapon);
                                                        $weaponAccuracy = $weapon->shots > 0 ? round(($weapon->hits / $weapon->shots) * 100, 1) : 0;
                                                        $hspct = $weapon->kills > 0 ? round(($weapon->hs_kills / $weapon->kills) * 100, 1) : 0;
                                                    @endphp
                                                    <tr class="border-b border-zinc-800 hover:bg-zinc-800/70">
                                                        <td class="px-4 py-2 text-zinc-200">
                                                            <div class="flex items-center">
                                                                <span class="capitalize">{{ $weaponName }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="px-4 py-2 text-zinc-200">{{ $weapon->kills }}</td>
                                                        <td class="px-4 py-2 text-zinc-200">{{ $weapon->deaths }}</td>
                                                        <td class="px-4 py-2 text-zinc-200">
                                                            {{ $weapon->hs_kills }}
                                                            @if($weapon->kills > 0)
                                                                <span class="text-xs text-zinc-400">({{ $hspct }}%)</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-4 py-2 text-zinc-200">
                                                            <div class="flex items-center">
                                                                <div class="w-16 bg-zinc-700 rounded-full h-1.5 mr-2">
                                                                    <div class="bg-orange-500 h-1.5 rounded-full" style="width: {{ $weaponAccuracy }}%"></div>
                                                                </div>
                                                                {{ $weaponAccuracy }}%
                                                            </div>
                                                        </td>
                                                        <td class="px-4 py-2 text-zinc-200">
                                                            <button @click="weaponDetailsOpen = (weaponDetailsOpen === {{ $weaponId }}) ? null : {{ $weaponId }}" class="text-orange-400 hover:text-orange-300 transition-colors text-sm flex items-center">
                                                                <span x-show="weaponDetailsOpen !== {{ $weaponId }}">
                                                                    <i class="material-icons !text-sm mr-1">expand_more</i>Show
                                                                </span>
                                                                <span x-show="weaponDetailsOpen === {{ $weaponId }}">
                                                                    <i class="material-icons !text-sm mr-1">expand_less</i>Hide
                                                                </span>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                    <tr x-show="weaponDetailsOpen === {{ $weaponId }}" x-transition class="bg-zinc-900/70">
                                                        <td colspan="6" class="px-6 py-4">
                                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                                <!-- Combat Stats -->
                                                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-3">
                                                                    <h4 class="text-zinc-300 text-sm font-medium mb-2 border-b border-zinc-700 pb-1">Combat Stats</h4>
                                                                    <div class="space-y-2 text-sm">
                                                                        <div class="flex justify-between">
                                                                            <span class="text-zinc-400">Shots</span>
                                                                            <span class="text-white">{{ $weapon->shots }}</span>
                                                                        </div>
                                                                        <div class="flex justify-between">
                                                                            <span class="text-zinc-400">Hits</span>
                                                                            <span class="text-white">{{ $weapon->hits }}</span>
                                                                        </div>
                                                                        <div class="flex justify-between">
                                                                            <span class="text-zinc-400">Damage</span>
                                                                            <span class="text-white">{{ $weapon->damage }}</span>
                                                                        </div>
                                                                        <div class="flex justify-between">
                                                                            <span class="text-zinc-400">Team Kills</span>
                                                                            <span class="text-white">{{ $weapon->team_kills }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <!-- Performance Metrics -->
                                                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-3">
                                                                    <h4 class="text-zinc-300 text-sm font-medium mb-2 border-b border-zinc-700 pb-1">Performance Metrics</h4>
                                                                    <div class="space-y-3 text-sm">
                                                                        <!-- Accuracy -->
                                                                        <div>
                                                                            <div class="flex justify-between">
                                                                                <span class="text-zinc-400">Accuracy</span>
                                                                                <span class="text-white">{{ $weaponAccuracy }}%</span>
                                                                            </div>
                                                                            <div class="w-full bg-zinc-700 rounded-full h-1.5 mt-1">
                                                                                <div class="bg-orange-500 h-1.5 rounded-full" style="width: {{ $weaponAccuracy }}%"></div>
                                                                            </div>
                                                                        </div>
                                                                        
                                                                        <!-- Headshot Ratio -->
                                                                        <div>
                                                                            <div class="flex justify-between">
                                                                                <span class="text-zinc-400">Headshot Ratio</span>
                                                                                <span class="text-white">{{ $hspct }}%</span>
                                                                            </div>
                                                                            <div class="w-full bg-zinc-700 rounded-full h-1.5 mt-1">
                                                                                <div class="bg-amber-500 h-1.5 rounded-full" style="width: {{ $hspct }}%"></div>
                                                                            </div>
                                                                        </div>
                                                                        
                                                                        <!-- Damage Per Hit -->
                                                                        @php
                                                                            $dmgPerHit = $weapon->hits > 0 ? round($weapon->damage / $weapon->hits, 1) : 0;
                                                                            // Max reasonable damage per hit is around 100
                                                                            $dmgPerHitPercent = min(100, ($dmgPerHit / 100) * 100);
                                                                        @endphp
                                                                        <div>
                                                                            <div class="flex justify-between">
                                                                                <span class="text-zinc-400">Damage Per Hit</span>
                                                                                <span class="text-white">{{ $dmgPerHit }}</span>
                                                                            </div>
                                                                            <div class="w-full bg-zinc-700 rounded-full h-1.5 mt-1">
                                                                                <div class="bg-rose-500 h-1.5 rounded-full" style="width: {{ $dmgPerHitPercent }}%"></div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <!-- Hit Distribution -->
                                                                <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-3">
                                                                    <h4 class="text-zinc-300 text-sm font-medium mb-2 border-b border-zinc-700 pb-1">Hit Distribution</h4>
                                                                    <div class="space-y-2 text-xs">
                                                                        @php
                                                                            $hitLocations = [
                                                                                'Head' => $weapon->h_0,
                                                                                'Chest' => $weapon->h_1,
                                                                                'Stomach' => $weapon->h_2,
                                                                                'Left arm' => $weapon->h_3,
                                                                                'Right arm' => $weapon->h_4,
                                                                                'Left leg' => $weapon->h_5,
                                                                                'Right leg' => $weapon->h_6,
                                                                                'Shield' => $weapon->h_7
                                                                            ];
                                                                            $totalHits = array_sum($hitLocations);
                                                                        @endphp
                                                                        @foreach($hitLocations as $location => $hits)
                                                                            @php
                                                                                $pct = $totalHits > 0 ? round(($hits / $totalHits) * 100) : 0;
                                                                            @endphp
                                                                            <div>
                                                                                <div class="flex justify-between items-center">
                                                                                    <span class="text-zinc-400">{{ $location }}</span>
                                                                                    <span class="text-white">{{ $hits }} <span class="text-zinc-500">({{ $pct }}%)</span></span>
                                                                                </div>
                                                                                <div class="w-full bg-zinc-700 rounded-full h-1 mt-1">
                                                                                    <div class="bg-blue-500 h-1 rounded-full" style="width: {{ $pct }}%"></div>
                                                                                </div>
                                                                            </div>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @endif

                                <!-- Hit Distribution -->
                                @if(!empty($serverData['stats']['weapons']))
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h3 class="text-zinc-200 font-medium mb-4 flex items-center">
                                        <i class="material-icons !text-base mr-2">person_outline</i>Hit Distribution
                                    </h3>
                                    
                                    @php
                                        $hitNames = ['Head', 'Chest', 'Stomach', 'Left arm', 'Right arm', 'Left leg', 'Right leg', 'Shield'];
                                        $hitColors = ['rose-500', 'amber-500', 'orange-500', 'blue-400', 'blue-400', 'indigo-400', 'indigo-400', 'zinc-400'];
                                        $totalHits = 0;
                                        $hitCounts = [0, 0, 0, 0, 0, 0, 0, 0];
                                        
                                        foreach($serverData['stats']['weapons'] as $weapon) {
                                            $totalHits += $weapon->h_0 + $weapon->h_1 + $weapon->h_2 + $weapon->h_3 + $weapon->h_4 + $weapon->h_5 + $weapon->h_6 + $weapon->h_7;
                                            $hitCounts[0] += $weapon->h_0;
                                            $hitCounts[1] += $weapon->h_1;
                                            $hitCounts[2] += $weapon->h_2;
                                            $hitCounts[3] += $weapon->h_3;
                                            $hitCounts[4] += $weapon->h_4;
                                            $hitCounts[5] += $weapon->h_5;
                                            $hitCounts[6] += $weapon->h_6;
                                            $hitCounts[7] += $weapon->h_7;
                                        }
                                    @endphp
                                    
                                    <!-- Player Hit Distribution Visualization -->
                                    <div class="hidden md:flex items-start gap-6 mb-6">
                                        <div class="w-48 h-64 relative flex items-center justify-center">
                                            <!-- Silhouette Visualization -->
                                            <svg viewBox="0 0 100 180" class="w-full h-full opacity-60">
                                                <path d="M50,15 a15,15 0 1 1 0.1,0 z" fill="#6b7280" id="player-head" /> <!-- Head -->
                                                <rect x="40" y="30" width="20" height="50" rx="2" fill="#4b5563" id="player-torso" /> <!-- Torso -->
                                                <rect x="25" y="40" width="15" height="45" rx="2" fill="#6b7280" id="player-left-arm" /> <!-- Left Arm -->
                                                <rect x="60" y="40" width="15" height="45" rx="2" fill="#6b7280" id="player-right-arm" /> <!-- Right Arm -->
                                                <rect x="40" y="80" width="8" height="55" rx="2" fill="#374151" id="player-left-leg" /> <!-- Left Leg -->
                                                <rect x="52" y="80" width="8" height="55" rx="2" fill="#374151" id="player-right-leg" /> <!-- Right Leg -->
                                            </svg>
                                            
                                            @php
                                                $headPct = $totalHits > 0 ? ($hitCounts[0] / $totalHits) * 100 : 0;
                                                $chestPct = $totalHits > 0 ? ($hitCounts[1] / $totalHits) * 100 : 0;
                                                $stomachPct = $totalHits > 0 ? ($hitCounts[2] / $totalHits) * 100 : 0;
                                                $leftArmPct = $totalHits > 0 ? ($hitCounts[3] / $totalHits) * 100 : 0;
                                                $rightArmPct = $totalHits > 0 ? ($hitCounts[4] / $totalHits) * 100 : 0;
                                                $leftLegPct = $totalHits > 0 ? ($hitCounts[5] / $totalHits) * 100 : 0;
                                                $rightLegPct = $totalHits > 0 ? ($hitCounts[6] / $totalHits) * 100 : 0;
                                            @endphp
                                            
                                            <!-- Hit markers -->
                                            <div class="absolute top-[15%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $headPct/10) }}">
                                                <span class="text-rose-500 font-bold">{{ round($headPct, 1) }}%</span>
                                                <div class="bg-rose-500 w-4 h-4 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[30%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $chestPct/20) }}">
                                                <span class="text-amber-500 font-bold">{{ round($chestPct, 1) }}%</span>
                                                <div class="bg-amber-500 w-3 h-3 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[45%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $stomachPct/20) }}">
                                                <span class="text-orange-500 font-bold">{{ round($stomachPct, 1) }}%</span>
                                                <div class="bg-orange-500 w-3 h-3 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[40%] left-[20%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $leftArmPct/15) }}">
                                                <span class="text-blue-400 font-bold">{{ round($leftArmPct, 1) }}%</span>
                                                <div class="bg-blue-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[40%] left-[80%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $rightArmPct/15) }}">
                                                <span class="text-blue-400 font-bold">{{ round($rightArmPct, 1) }}%</span>
                                                <div class="bg-blue-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[70%] left-[43%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $leftLegPct/10) }}">
                                                <span class="text-indigo-400 text-sm">{{ round($leftLegPct, 1) }}%</span>
                                                <div class="bg-indigo-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[70%] left-[57%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $rightLegPct/10) }}">
                                                <span class="text-indigo-400 text-sm">{{ round($rightLegPct, 1) }}%</span>
                                                <div class="bg-indigo-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="flex-1 space-y-3">
                                            <h4 class="text-sm text-zinc-400 uppercase tracking-wide">Hit Efficiency Analysis</h4>
                                            
                                            @for($i = 0; $i < 8; $i++)
                                                @php
                                                    $percent = $totalHits > 0 ? round(($hitCounts[$i] / $totalHits) * 100, 1) : 0;
                                                @endphp
                                                <div>
                                                    <div class="flex justify-between items-center mb-1">
                                                        <div class="flex items-center">
                                                            <div class="w-2 h-2 rounded-full bg-{{ $hitColors[$i] }} mr-2"></div>
                                                            <span class="text-zinc-300 text-sm">{{ $hitNames[$i] }}</span>
                                                        </div>
                                                        <div class="text-white text-sm font-medium">
                                                            {{ $hitCounts[$i] }} <span class="text-zinc-400 text-xs">({{ $percent }}%)</span>
                                                        </div>
                                                    </div>
                                                    <div class="w-full bg-zinc-700 rounded-full h-2">
                                                        <div class="bg-{{ $hitColors[$i] }} h-2 rounded-full" style="width: {{ $percent }}%"></div>
                                                    </div>
                                                </div>
                                            @endfor
                                        </div>
                                    </div>
                                    
                                    <!-- Mobile View for Hit Distribution -->
                                    <div x-data="{ hitDistributionOpen: false }" class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4 mt-4 md:hidden">
                                        <!-- Collapsed header with preview -->
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <i class="material-icons !text-base mr-2">person_outline</i>
                                                <span class="text-zinc-200 font-medium">Hit Distribution</span>
                                            </div>
                                            <button @click="hitDistributionOpen = !hitDistributionOpen" class="text-orange-400 text-xs flex items-center">
                                                <span x-text="hitDistributionOpen ? 'Hide Details' : 'View Details'"></span>
                                                <i class="material-icons ml-1" x-text="hitDistributionOpen ? 'expand_less' : 'expand_more'"></i>
                                            </button>
                                        </div>
                                        
                                        <!-- Preview in collapsed state -->
                                        <div x-show="!hitDistributionOpen" class="mt-2 flex items-center">
                                            <div class="w-2 h-2 rounded-full bg-rose-500 mr-2"></div>
                                            <span class="text-zinc-300 text-sm">Head: {{ $totalHits > 0 ? round(($hitCounts[0] / $totalHits) * 100, 1) : 0 }}%</span>
                                        </div>
                                        
                                        <!-- Full content when expanded -->
                                        <div x-show="hitDistributionOpen" x-transition class="mt-4">
                                            <div class="flex items-start gap-6 mb-6">
                                        <div class="w-48 h-64 relative flex items-center justify-center">
                                            <!-- Silhouette Visualization -->
                                            <svg viewBox="0 0 100 180" class="w-full h-full opacity-60">
                                                <path d="M50,15 a15,15 0 1 1 0.1,0 z" fill="#6b7280" id="player-head-mobile"></path> <!-- Head -->
                                                <rect x="40" y="30" width="20" height="50" rx="2" fill="#4b5563" id="player-torso-mobile"></rect> <!-- Torso -->
                                                <rect x="25" y="40" width="15" height="45" rx="2" fill="#6b7280" id="player-left-arm-mobile"></rect> <!-- Left Arm -->
                                                <rect x="60" y="40" width="15" height="45" rx="2" fill="#6b7280" id="player-right-arm-mobile"></rect> <!-- Right Arm -->
                                                <rect x="40" y="80" width="8" height="55" rx="2" fill="#374151" id="player-left-leg-mobile"></rect> <!-- Left Leg -->
                                                <rect x="52" y="80" width="8" height="55" rx="2" fill="#374151" id="player-right-leg-mobile"></rect> <!-- Right Leg -->
                                            </svg>
                                            
                                            <!-- Hit markers -->
                                            <div class="absolute top-[15%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: 1">
                                                <span class="text-rose-500 font-bold">{{ round($headPct, 1) }}%</span>
                                                <div class="bg-rose-500 w-4 h-4 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[30%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ $totalHits > 0 ? ($hitCounts[1] / $hitCounts[0]) : 0 }}">
                                                <span class="text-amber-500 font-bold">{{ round($chestPct, 1) }}%</span>
                                                <div class="bg-amber-500 w-3 h-3 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[45%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ $totalHits > 0 ? ($hitCounts[2] / $hitCounts[0]) : 0 }}">
                                                <span class="text-orange-500 font-bold">{{ round($stomachPct, 1) }}%</span>
                                                <div class="bg-orange-500 w-3 h-3 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[40%] left-[20%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ $totalHits > 0 ? ($hitCounts[3] / $hitCounts[0]) : 0 }}">
                                                <span class="text-blue-400 font-bold">{{ round($leftArmPct, 1) }}%</span>
                                                <div class="bg-blue-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[40%] left-[80%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ $totalHits > 0 ? ($hitCounts[4] / $hitCounts[0]) : 0 }}">
                                                <span class="text-blue-400 font-bold">{{ round($rightArmPct, 1) }}%</span>
                                                <div class="bg-blue-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[70%] left-[43%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ $totalHits > 0 ? ($hitCounts[5] / $hitCounts[0]) : 0 }}">
                                                <span class="text-indigo-400 text-sm">{{ round($leftLegPct, 1) }}%</span>
                                                <div class="bg-indigo-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                            
                                            <div class="absolute top-[70%] left-[57%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ $totalHits > 0 ? ($hitCounts[6] / $hitCounts[0]) : 0 }}">
                                                <span class="text-indigo-400 text-sm">{{ round($rightLegPct, 1) }}%</span>
                                                <div class="bg-indigo-400 w-2 h-2 rounded-full animate-pulse mt-1"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="flex-1 space-y-3">
                                            <h4 class="text-sm text-zinc-400 uppercase tracking-wide">Hit Efficiency Analysis</h4>
                                            
                                            @for($i = 0; $i < 8; $i++)
                                                @php
                                                    $percent = $totalHits > 0 ? round(($hitCounts[$i] / $totalHits) * 100, 1) : 0;
                                                @endphp
                                                <div>
                                                    <div class="flex justify-between items-center mb-1">
                                                        <div class="flex items-center">
                                                            <div class="w-2 h-2 rounded-full bg-{{ $hitColors[$i] }} mr-2"></div>
                                                            <span class="text-zinc-300 text-sm">{{ $hitNames[$i] }}</span>
                                                        </div>
                                                        <div class="text-white text-sm font-medium">
                                                            {{ $hitCounts[$i] }} <span class="text-zinc-400 text-xs">({{ $percent }}%)</span>
                                                        </div>
                                                    </div>
                                                    <div class="w-full bg-zinc-700 rounded-full h-2">
                                                        <div class="bg-{{ $hitColors[$i] }} h-2 rounded-full" style="width: {{ $percent }}%"></div>
                                                    </div>
                                                </div>
                                            @endfor
                                        </div>
                                        </div>
                                    </div>
                                </div>
                                @endif

                                <!-- Map Stats -->
                                @if(!empty($serverData['stats']['maps']))
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h3 class="text-zinc-200 font-medium mb-4 flex items-center">
                                        <i class="material-icons !text-base mr-2">map</i>Map Stats
                                    </h3>
                                    
                                    <!-- Desktop View - Enhanced Map Stats -->
                                    <div class="hidden md:block">
                                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
                                            @php
                                                $totalRounds = 0;
                                                $totalWins = 0;
                                                $bestMap = null;
                                                $bestWinRate = 0;
                                                
                                                foreach($serverData['stats']['maps'] as $map) {
                                                    $totalRounds += $map->rounds;
                                                    $totalWins += $map->wins;
                                                    $mapWinRate = $map->rounds > 0 ? ($map->wins / $map->rounds) : 0;
                                                    
                                                    if($map->rounds >= 5 && $mapWinRate > $bestWinRate) {
                                                        $bestWinRate = $mapWinRate;
                                                        $bestMap = $map;
                                                    }
                                                }
                                                
                                                $overallWinRate = $totalRounds > 0 ? round(($totalWins / $totalRounds) * 100, 1) : 0;
                                            @endphp
                                            
                                            <!-- Overall Map Performance Card -->
                                            <div class="bg-gradient-to-br from-zinc-800/80 to-zinc-700/50 border border-zinc-700 rounded-xl p-4 h-full flex flex-col justify-between">
                                                <div>
                                                    <h4 class="text-zinc-300 text-sm font-medium mb-3">Overall Performance</h4>
                                                    <div class="space-y-1 mb-4">
                                                        <div class="flex justify-between">
                                                            <span class="text-zinc-400 text-sm">Total Rounds</span>
                                                            <span class="text-white font-medium">{{ $totalRounds }}</span>
                                                        </div>
                                                        <div class="flex justify-between">
                                                            <span class="text-zinc-400 text-sm">Total Wins</span>
                                                            <span class="text-white font-medium">{{ $totalWins }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Win Rate Circle -->
                                                <div class="flex items-center justify-center mt-2">
                                                    <div class="relative w-24 h-24">
                                                        <svg viewBox="0 0 36 36" class="w-full h-full">
                                                            <path class="stroke-zinc-700 stroke-[3.8] fill-none"
                                                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                                                            <path class="stroke-orange-500 stroke-[3.8] fill-none"
                                                                stroke-dasharray="{{ $overallWinRate }}, 100"
                                                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                                                            <text x="18" y="20.5" class="fill-white text-4xl font-bold text-center" text-anchor="middle">{{ $overallWinRate }}%</text>
                                                        </svg>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm text-zinc-400 mb-1">Win Rate</div>
                                                        <div class="text-lg font-medium text-white">{{ $overallWinRate }}%</div>
                                                        <div class="text-xs text-zinc-500">across all maps</div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Best Map Card -->
                                            @if($bestMap)
                                                @php
                                                    $mapName = str_replace('de_', '', $bestMap->map);
                                                    $mapName = str_replace('cs_', '', $mapName);
                                                    $bestMapWinRate = $bestMap->rounds > 0 ? round(($bestMap->wins / $bestMap->rounds) * 100, 1) : 0;
                                                @endphp
                                                <div class="bg-gradient-to-br from-orange-900/30 to-orange-800/10 border border-orange-800/30 rounded-xl p-4">
                                                    <h4 class="text-orange-300 text-sm font-medium mb-2">Best Map</h4>
                                                    <div class="text-xl font-bold text-white capitalize mb-1">{{ $mapName }}</div>
                                                    <div class="text-orange-400 text-sm mb-4">{{ $bestMapWinRate }}% Win Rate</div>
                                                    
                                                    <div class="space-y-1">
                                                        <div class="flex justify-between">
                                                            <span class="text-zinc-400 text-sm">Wins</span>
                                                            <span class="text-white font-medium">{{ $bestMap->wins }}</span>
                                                        </div>
                                                        <div class="flex justify-between">
                                                            <span class="text-zinc-400 text-sm">Rounds</span>
                                                            <span class="text-white font-medium">{{ $bestMap->rounds }}</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="w-full bg-orange-900/50 rounded-full h-2 mt-4">
                                                        <div class="bg-orange-500 h-2 rounded-full" style="width: {{ $bestMapWinRate }}%"></div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                        
                                        <div class="overflow-x-auto mt-6">
                                            <table class="min-w-full table-auto">
                                                <thead>
                                                    <tr class="border-b border-zinc-700">
                                                        <th class="px-4 py-2 text-left text-zinc-400 text-sm">Map</th>
                                                        <th class="px-4 py-2 text-left text-zinc-400 text-sm">Rounds</th>
                                                        <th class="px-4 py-2 text-left text-zinc-400 text-sm">Wins</th>
                                                        <th class="px-4 py-2 text-left text-zinc-400 text-sm">Win Rate</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($serverData['stats']['maps'] as $map)
                                                        @php
                                                            $mapName = str_replace('de_', '', $map->map);
                                                            $mapName = str_replace('cs_', '', $mapName);
                                                            $winRate = $map->rounds > 0 ? round(($map->wins / $map->rounds) * 100, 1) : 0;
                                                            $isBestMap = ($bestMap && $bestMap->map === $map->map);
                                                        @endphp
                                                        <tr class="border-b border-zinc-800 hover:bg-zinc-800/70 {{ $isBestMap ? 'bg-orange-900/20' : '' }}">
                                                            <td class="px-4 py-2 {{ $isBestMap ? 'text-orange-400' : 'text-zinc-200' }}">
                                                                <div class="flex items-center">
                                                                    @if($isBestMap)
                                                                        <i class="material-icons !text-sm text-orange-400 mr-1">star</i>
                                                                    @endif
                                                                    <span class="capitalize">{{ $mapName }}</span>
                                                                </div>
                                                            </td>
                                                            <td class="px-4 py-2 text-zinc-200">{{ $map->rounds }}</td>
                                                            <td class="px-4 py-2 text-zinc-200">{{ $map->wins }}</td>
                                                            <td class="px-4 py-2 text-zinc-200">
                                                                <div class="flex items-center">
                                                                    <div class="w-24 bg-zinc-700 rounded-full h-2 mr-2">
                                                                        <div class="{{ $isBestMap ? 'bg-orange-400' : 'bg-orange-500' }} h-2 rounded-full" style="width: {{ $winRate }}%"></div>
                                                                    </div>
                                                                    <span class="{{ $isBestMap ? 'text-orange-400' : 'text-zinc-200' }} font-medium">{{ $winRate }}%</span>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <!-- Mobile View - Simple Map Stats -->
                                    <div class="md:hidden overflow-x-auto">
                                        <table class="min-w-full table-auto">
                                            <thead>
                                                <tr class="border-b border-zinc-700">
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-xs">Map</th>
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-xs">Rounds</th>
                                                    <th class="px-4 py-2 text-left text-zinc-400 text-xs">Win Rate</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($serverData['stats']['maps'] as $map)
                                                    @php
                                                        $mapName = str_replace('de_', '', $map->map);
                                                        $mapName = str_replace('cs_', '', $mapName);
                                                        $winRate = $map->rounds > 0 ? round(($map->wins / $map->rounds) * 100, 1) : 0;
                                                    @endphp
                                                    <tr class="border-b border-zinc-800">
                                                        <td class="px-4 py-2 text-zinc-200 capitalize text-xs">{{ $mapName }}</td>
                                                        <td class="px-4 py-2 text-zinc-200 text-xs">{{ $map->rounds }}</td>
                                                        <td class="px-4 py-2">
                                                            <div class="flex items-center">
                                                                <div class="w-12 bg-zinc-700 rounded-full h-1.5 mr-2">
                                                                    <div class="bg-orange-500 h-1.5 rounded-full" style="width: {{ $winRate }}%"></div>
                                                                </div>
                                                                <span class="text-zinc-200 text-xs">{{ $winRate }}%</span>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Steam Profile Tab -->
                <div x-show="tab==='steam'" x-transition :class="{'hidden': tab !== 'steam'}" class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-8">Steam Profile</h2>

                    <!-- Steam Header -->
                    <div class="bg-gradient-to-r from-zinc-800/80 to-zinc-700/80 border border-zinc-700 rounded-2xl p-8 mb-8">
                        @if(!empty($steam) && !empty($steam['summary']))
                        <!-- Full Steam API data available -->
                        <div class="flex flex-col md:flex-row items-center gap-6">
                            <div class="relative">
                                <img src="{{ $steam['summary']['avatarfull'] ?? $user->avatar_url }}"
                                     class="w-24 h-24 rounded-2xl border-2 border-orange-400" alt="Steam Avatar">
                                <div class="absolute -bottom-2 -right-2 bg-orange-500 text-white text-xs font-bold px-2 py-1 rounded-lg">
                                    LVL {{ $steam['level'] ?? 0 }}
                                </div>
                            </div>
                            <div class="flex-1 text-center md:text-left">
                                <h3 class="text-2xl font-bold text-white mb-2">{{ $steam['summary']['personaname'] ?? $user->steam_username ?? 'Steam User' }}</h3>
                                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 mb-4">
                                    <span class="px-3 py-1 bg-orange-500/20 border border-orange-500/30 text-orange-400 rounded-lg text-sm font-medium">
                                        Steam Member
                                    </span>
                                    @if(isset($steam['summary']['personastate']) && $steam['summary']['personastate'] == 1)
                                        <span class="px-3 py-1 bg-green-500/20 border border-green-500/30 text-green-400 rounded-lg text-sm font-medium">
                                            <i class="material-icons mr-1">circle</i>Online
                                        </span>
                                    @endif
                                </div>
                        @elseif(!empty($steam) && !empty($steam['steam_id']))
                        <!-- Basic Steam data available (no API data) -->
                        <div class="flex flex-col md:flex-row items-center gap-6">
                            <div class="relative">
                                <img src="{{ $user->avatar_url }}"
                                     class="w-24 h-24 rounded-2xl border-2 border-zinc-600" alt="Avatar">
                            </div>
                            <div class="flex-1 text-center md:text-left">
                                <h3 class="text-2xl font-bold text-white mb-2">{{ $user->steam_username ?? 'Steam User' }}</h3>
                                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 mb-4">
                                    <span class="px-3 py-1 bg-orange-500/20 border border-orange-500/30 text-orange-400 rounded-lg text-sm font-medium">
                                        Steam Member
                                    </span>
                                </div>
                                <p class="text-sm text-zinc-400">
                                    Steam API data is not available. Basic profile information is shown.
                                </p>
                                @if(!empty($steam['profile_url']))
                                <div class="mt-4">
                                    <a href="{{ $steam['profile_url'] }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg transition">
                                        <i class="fab fa-steam mr-2"></i> View Steam Profile
                                    </a>
                                </div>
                                @endif
                            </div>
                        </div>
                        @else
                            <div class="p-6 text-center">
                                <div class="inline-flex justify-center items-center w-16 h-16 rounded-full bg-zinc-800 mb-4">
                                    <i class="fab fa-steam text-2xl text-zinc-400"></i>
                                </div>
                                <h3 class="text-lg font-medium text-zinc-300">Steam Profile Not Available</h3>
                                <p class="mt-2 text-zinc-400">Steam profile data could not be loaded at this time.</p>
                                <p class="text-xs text-zinc-500 mt-4">This may happen if the Steam API is unavailable or if the user's profile is private.</p>
                            </div>
                        @endif
                                @if(isset($steam['xp']))
                                    <div class="w-full max-w-md mx-auto md:mx-0">
                                        <div class="flex justify-between text-sm text-zinc-400 mb-2">
                                            <span>Level Progress</span>
                                            <span>{{ $pct ?? 0 }}%</span>
                                        </div>
                                        <div class="w-full h-3 bg-zinc-700 rounded-full overflow-hidden">
                                            @php
                                                $in = (int)($steam['xp']['xp_in_level'] ?? 0);
                                                $to = (int)($steam['xp']['xp_to_next'] ?? 1);
                                                $pct = $to > 0 ? min(100, round(($in / $to) * 100)) : 0;
                                            @endphp
                                            <div class="h-3 bg-gradient-to-r from-orange-500 to-orange-400 transition-all duration-500" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <div class="text-sm text-zinc-400 mt-2">
                                            XP: {{ number_format($steam['xp']['player_xp'] ?? 0) }} / {{ number_format(($steam['xp']['player_xp'] ?? 0) + ($steam['xp']['xp_to_next'] ?? 0)) }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if(!empty($steam) && !empty($steam['summary']))
                    <!-- Steam Stats Grid -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
                        @if(isset($steam['years_of_service']))
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-3xl font-bold text-orange-400 mb-2">{{ $steam['years_of_service'] }}</div>
                                <div class="text-zinc-400 font-medium">Years of Service</div>
                            </div>
                        @endif
                        @if(isset($steam['owned']['game_count']))
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-3xl font-bold text-orange-400 mb-2">{{ number_format($steam['owned']['game_count']) }}</div>
                                <div class="text-zinc-400 font-medium">Games Owned</div>
                            </div>
                        @endif
                        @if(isset($steam['summary']['timecreated']))
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-2xl font-bold text-white mb-2">{{ \Carbon\Carbon::createFromTimestamp($steam['summary']['timecreated'])->format('Y') }}</div>
                                <div class="text-zinc-400 font-medium">Member Since</div>
                            </div>
                        @endif
                        @if(isset($steam['summary']['lastlogoff']))
                            <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 text-center hover:border-orange-500/50 transition-all">
                                <div class="text-lg font-bold text-white mb-2">{{ \Carbon\Carbon::createFromTimestamp($steam['summary']['lastlogoff'])->diffForHumans() }}</div>
                                <div class="text-zinc-400 font-medium">Last Online</div>
                            </div>
                        @endif
                    </div>

                    <!-- Account Status -->
                    @if(isset($steam['bans']))
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-8">
                            <h3 class="text-xl font-bold text-white mb-6">Account Status</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div class="text-center">
                                    <div class="text-2xl font-bold {{ ($steam['bans']['NumberOfVACBans'] ?? 0) > 0 ? 'text-red-400' : 'text-orange-400' }} mb-2">
                                        {{ $steam['bans']['NumberOfVACBans'] ?? 0 }}
                                    </div>
                                    <div class="text-zinc-400 font-medium">VAC Bans</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-bold {{ ($steam['bans']['NumberOfGameBans'] ?? 0) > 0 ? 'text-red-400' : 'text-orange-400' }} mb-2">
                                        {{ $steam['bans']['NumberOfGameBans'] ?? 0 }}
                                    </div>
                                    <div class="text-zinc-400 font-medium">Game Bans</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-xl font-bold {{ !empty($steam['bans']['CommunityBanned']) ? 'text-red-400' : 'text-orange-400' }} mb-2">
                                        {{ !empty($steam['bans']['CommunityBanned']) ? 'Banned' : 'Clean' }}
                                    </div>
                                    <div class="text-zinc-400 font-medium">Community Status</div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Recently Played Games -->
                    @if(!empty($steam['recent_games']))
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-8">
                            <h3 class="text-xl font-bold text-white mb-6">Recently Played Games</h3>
                            <div class="space-y-4">
                                @foreach($steam['recent_games'] as $g)
                                    <div class="flex items-center justify-between bg-zinc-700/50 rounded-xl p-4 hover:bg-zinc-700/70 transition-all">
                                        <div class="flex items-center gap-4">
                                            @if(isset($g['img_icon_url']))
                                                <img src="https://media.steampowered.com/steamcommunity/public/images/apps/{{ $g['appid'] }}/{{ $g['img_icon_url'] }}.jpg"
                                                     class="w-12 h-12 rounded-lg" alt="{{ $g['name'] ?? 'Game' }}">
                                            @else
                                                <div class="w-12 h-12 bg-orange-500/20 border border-orange-500/30 rounded-lg flex items-center justify-center">
                                                    <i class="material-icons text-orange-400">sports_esports</i>
                                                </div>
                                            @endif
                                            <div>
                                                <div class="text-white font-medium">{{ $g['name'] ?? 'Game' }}</div>
                                                @if(isset($g['playtime_forever']))
                                                    <div class="text-zinc-400 text-sm">{{ round(($g['playtime_forever'] ?? 0) / 60, 1) }} hours total</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-orange-400 font-bold">{{ isset($g['playtime_2weeks']) ? round(($g['playtime_2weeks']/60),1) : 0 }}h</div>
                                            <div class="text-zinc-400 text-sm">past 2 weeks</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Steam Profile Link -->
                    <div class="text-center">
                        <a href="{{ $user->steam_profile_url ?? ('https://steamcommunity.com/profiles/' . $user->steam_id) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-3 px-8 py-4 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-xl font-medium transition-all duration-200 text-lg">
                            <i class="fab fa-steam text-xl"></i>
                            View Full Steam Profile
                            <i class="material-icons">open_in_new</i>
                        </a>
                    </div>
                </div>
                @endif

                <!-- Minecraft Profile Tab -->
                @if(!empty($minecraft['has_minecraft']))
             <div x-show="tab==='minecraft'" x-transition :class="{'hidden': tab !== 'minecraft'}" 
                  class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                    <h2 class="text-2xl font-bold text-white mb-8">Minecraft Statistics</h2>                    <!-- Content container -->

                    <!-- Minecraft Header -->
                    <div class="bg-gradient-to-r from-green-800/30 to-green-700/30 border border-green-600/50 rounded-2xl p-8 mb-8">
                        <div class="flex flex-col md:flex-row items-center gap-6">
                            <div class="relative">
                                <div class="w-24 h-24 rounded-2xl border-2 border-green-400 bg-green-500/20 flex items-center justify-center">
                                    <span class="material-icons text-green-400 !text-4xl">sports_esports</span>
                                </div>
                                @if(isset($minecraft['linked_at']))
                                <div class="absolute -bottom-2 -right-2 bg-green-500 text-white text-xs font-bold px-2 py-1 rounded-lg">
                                    Connected
                                </div>
                                @endif
                            </div>
                            <div class="flex-1 text-center md:text-left">
                                <h3 class="text-2xl font-bold text-white mb-2" id="minecraft-username-desktop">{{ $minecraft['minecraft_username'] ?? 'Minecraft Account' }}</h3>
                                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 mb-4">
                                    <span class="px-3 py-1 bg-green-500/20 border border-green-500/30 text-green-400 rounded-lg text-sm font-medium">
                                        <span class="material-icons mr-1 !text-xs">sports_esports</span>Minecraft Connected
                                    </span>
                                    @if(isset($minecraft['linked_at']))
                                    <span class="text-zinc-400 text-sm">
                                        Linked {{ $minecraft['linked_at']->diffForHumans() }}
                                    </span>
                                    @endif
                                </div>
                                @if($user->playing_server && $user->playing_server->game_type === 'minecraft')
                                <div class="text-center md:text-left">
                                    <div class="text-xs text-zinc-400 uppercase tracking-wide mb-1">Currently playing on:</div>
                                    <x-playing-server :server="$user->playing_server" size="lg" />
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic content populated directly -->
                    <div id="minecraft-stats-container-desktop">
                        <!-- Basic Information Section -->
                        @if(!empty($minecraft['stats']['basic_info']))
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                            <h3 class="text-white font-semibold mb-4 flex items-center">
                                <span class="material-icons text-blue-400 mr-2">person</span>
                                Basic Information
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="bg-zinc-900/50 rounded-lg p-4">
                                    <div class="text-zinc-400 text-sm mb-1">Player Name</div>
                                    <div class="text-white font-medium">{{ $minecraft['stats']['basic_info']['name'] ?? $minecraft['minecraft_username'] ?? 'Unknown' }}</div>
                                </div>
                                @if(isset($minecraft['stats']['basic_info']['registered']))
                                <div class="bg-zinc-900/50 rounded-lg p-4">
                                    <div class="text-zinc-400 text-sm mb-1">Registered</div>
                                    <div class="text-white">{{ $minecraft['stats']['basic_info']['registered']->format('n/j/Y') }}</div>
                                </div>
                                @endif
                                @if(isset($minecraft['stats']['basic_info']['times_kicked']))
                                <div class="bg-zinc-900/50 rounded-lg p-4">
                                    <div class="text-zinc-400 text-sm mb-1">Times Kicked</div>
                                    <div class="text-white font-bold">{{ $minecraft['stats']['basic_info']['times_kicked'] }}</div>
                                </div>
                                @endif
                                @if(isset($minecraft['stats']['basic_info']['opped']))
                                <div class="bg-zinc-900/50 rounded-lg p-4">
                                    <div class="text-zinc-400 text-sm mb-1">Operator Status</div>
                                    <div class="text-white flex items-center">
                                        <span class="material-icons text-sm mr-1 {{ $minecraft['stats']['basic_info']['opped'] ? 'text-green-400' : 'text-red-400' }}">
                                            {{ $minecraft['stats']['basic_info']['opped'] ? 'verified' : 'cancel' }}
                                        </span>
                                        {{ $minecraft['stats']['basic_info']['opped'] ? 'Yes' : 'No' }}
                                    </div>
                                </div>
                                @endif
                                @if(isset($minecraft['stats']['basic_info']['banned']))
                                <div class="bg-zinc-900/50 rounded-lg p-4">
                                    <div class="text-zinc-400 text-sm mb-1">Banned Status</div>
                                    <div class="text-white flex items-center">
                                        <span class="material-icons text-sm mr-1 {{ $minecraft['stats']['basic_info']['banned'] ? 'text-red-400' : 'text-green-400' }}">
                                            {{ $minecraft['stats']['basic_info']['banned'] ? 'block' : 'check_circle' }}
                                        </span>
                                        {{ $minecraft['stats']['basic_info']['banned'] ? 'Banned' : 'Not Banned' }}
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Session & Activity Statistics -->
                        @if(!empty($minecraft['stats']['session_stats']))
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                            <h3 class="text-white font-semibold mb-4 flex items-center">
                                <span class="material-icons text-orange-400 mr-2">schedule</span>
                                Session & Activity Statistics
                            </h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-orange-400 text-2xl font-bold">{{ $minecraft['stats']['session_stats']['total_playtime'] ?? '0s' }}</div>
                                    <div class="text-zinc-400 text-sm">Total Playtime</div>
                                </div>
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-blue-400 text-2xl font-bold">{{ $minecraft['stats']['session_stats']['total_active'] ?? '0s' }}</div>
                                    <div class="text-zinc-400 text-sm">Active Time</div>
                                </div>
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-yellow-400 text-2xl font-bold">{{ $minecraft['stats']['session_stats']['total_afk'] ?? '0s' }}</div>
                                    <div class="text-zinc-400 text-sm">AFK Time</div>
                                </div>
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-purple-400 text-2xl font-bold">{{ $minecraft['stats']['session_stats']['session_count'] ?? 0 }}</div>
                                    <div class="text-zinc-400 text-sm">Total Sessions</div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-cyan-400 text-xl font-bold">{{ $minecraft['stats']['session_stats']['longest_session'] ?? '0s' }}</div>
                                    <div class="text-zinc-400 text-sm">Longest Session</div>
                                </div>
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-indigo-400 text-xl font-bold">{{ $minecraft['stats']['session_stats']['median_session'] ?? '0s' }}</div>
                                    <div class="text-zinc-400 text-sm">Median Session</div>
                                </div>
                                @if(isset($minecraft['stats']['session_stats']['activity_index']))
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-pink-400 text-xl font-bold">
                                        {{ $minecraft['stats']['session_stats']['activity_index'] }} 
                                        <span class="text-zinc-400 text-sm">({{ $minecraft['stats']['session_stats']['activity_status'] ?? 'Unknown' }})</span>
                                    </div>
                                    <div class="text-zinc-400 text-sm">Activity Index</div>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Combat Statistics -->
                        @if(!empty($minecraft['stats']['combat_stats']))
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                            <h3 class="text-white font-semibold mb-4 flex items-center">
                                <span class="material-icons text-red-400 mr-2">local_fire_department</span>
                                Combat Statistics
                            </h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-orange-400 text-xl font-bold">{{ $minecraft['stats']['combat_stats']['player_kills'] ?? 0 }}</div>
                                    <div class="text-zinc-400 text-sm">Player Kills</div>
                                </div>
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-yellow-400 text-xl font-bold">{{ $minecraft['stats']['combat_stats']['mob_kills'] ?? 0 }}</div>
                                    <div class="text-zinc-400 text-sm">Mob Kills</div>
                                </div>
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-purple-400 text-xl font-bold">{{ $minecraft['stats']['combat_stats']['deaths'] ?? 0 }}</div>
                                    <div class="text-zinc-400 text-sm">Deaths</div>
                                </div>
                                @php
                                    $playerKills = $minecraft['stats']['combat_stats']['player_kills'] ?? 0;
                                    $deaths = $minecraft['stats']['combat_stats']['deaths'] ?? 0;
                                    $kd = $deaths > 0 ? round($playerKills / $deaths, 2) : $playerKills;
                                @endphp
                                <div class="bg-zinc-900/50 rounded-lg p-4 text-center">
                                    <div class="text-cyan-400 text-xl font-bold">{{ $kd }}</div>
                                    <div class="text-zinc-400 text-sm">K/D Ratio</div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <div x-show="tab==='minecraft'">
                    @if(!empty($minecraft['stats']))
                    <!-- Comprehensive Statistics -->
                    
                    <!-- Basic Stats -->
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">Basic Statistics</h3>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                            <div class="text-center">
                                <div class="text-xl font-bold text-red-400">{{ $minecraft['stats']['basic_info']['times_kicked'] ?? 0 }}</div>
                                <div class="text-xs text-zinc-400">Times Kicked</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-orange-400">{{ $minecraft['stats']['combat_stats']['player_kills'] ?? 0 }}</div>
                                <div class="text-xs text-zinc-400">Player Kills</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-yellow-400">{{ $minecraft['stats']['combat_stats']['mob_kills'] ?? 0 }}</div>
                                <div class="text-xs text-zinc-400">Mob Kills</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-purple-400">{{ $minecraft['stats']['combat_stats']['deaths'] ?? 0 }}</div>
                                <div class="text-xs text-zinc-400">Deaths</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-blue-400">{{ $minecraft['stats']['basic_info']['opped'] ? 'Yes' : 'No' }}</div>
                                <div class="text-xs text-zinc-400">Server OP</div>
                            </div>
                        </div>
                    </div>

                    <!-- Session Statistics -->
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">Session Statistics</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-green-400">{{ $minecraft['stats']['session_stats']['total_playtime'] ?? '0s' }}</div>
                                <div class="text-xs text-zinc-400">Total Playtime</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-orange-400">{{ $minecraft['stats']['session_stats']['total_active'] ?? '0s' }}</div>
                                <div class="text-xs text-zinc-400">Total Active</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-amber-400">{{ $minecraft['stats']['session_stats']['total_afk'] ?? '0s' }}</div>
                                <div class="text-xs text-zinc-400">Total AFK</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-blue-400">{{ $minecraft['stats']['session_stats']['session_count'] ?? 0 }}</div>
                                <div class="text-xs text-zinc-400">Sessions</div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                            <div class="text-center">
                                <div class="text-xl font-bold text-cyan-400">{{ $minecraft['stats']['session_stats']['longest_session'] ?? '0s' }}</div>
                                <div class="text-xs text-zinc-400">Longest Session</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-indigo-400">{{ $minecraft['stats']['session_stats']['median_session'] ?? '0s' }}</div>
                                <div class="text-xs text-zinc-400">Session Median</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-pink-400">{{ $minecraft['stats']['session_stats']['activity_index'] ?? 0 }} ({{ $minecraft['stats']['session_stats']['activity_status'] ?? 'Inactive' }})</div>
                                <div class="text-xs text-zinc-400">Activity Index</div>
                            </div>
                        </div>
                    </div>

                    <!-- Server Information -->
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">Server Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <div class="space-y-3">
                                    @if(isset($minecraft['stats']['basic_info']['registered']))
                                    <div class="flex justify-between">
                                        <span class="text-zinc-400">Registered:</span>
                                        <span class="text-white">{{ $minecraft['stats']['basic_info']['registered']->format('n/j/Y') }}</span>
                                    </div>
                                    @endif
                                    <div class="flex justify-between">
                                        <span class="text-zinc-400">Favorite Server:</span>
                                        <span class="text-white">{{ $minecraft['stats']['favorite_server'] ?? 'Unknown' }}</span>
                                    </div>
                                    @if(isset($minecraft['stats']['join_addresses'][0]))
                                    <div class="flex justify-between">
                                        <span class="text-zinc-400">Join Address:</span>
                                        <span class="text-white">{{ $minecraft['stats']['join_addresses'][0]['address'] }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div class="space-y-3">
                                    @if(isset($minecraft['stats']['network_stats']['last_seen']))
                                    <div class="flex justify-between">
                                        <span class="text-zinc-400">Last Seen:</span>
                                        <span class="text-white">{{ $minecraft['stats']['network_stats']['last_seen']->format('n/j/Y, g:i:s A') }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Network Statistics -->
                    @if(!empty($minecraft['stats']['network_stats']))
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">Network Statistics</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="text-center">
                                <div class="text-xl font-bold text-green-400">{{ number_format($minecraft['stats']['network_stats']['average_ping'] ?? 0, 2) }} ms</div>
                                <div class="text-xs text-zinc-400">Average Ping</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-orange-400">{{ $minecraft['stats']['network_stats']['best_ping'] ?? 0 }} ms</div>
                                <div class="text-xs text-zinc-400">Best Ping</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-red-400">{{ $minecraft['stats']['network_stats']['worst_ping'] ?? 0 }} ms</div>
                                <div class="text-xs text-zinc-400">Worst Ping</div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Additional Statistics -->
                    @if(!empty($minecraft['stats']['extension_data']))
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">Additional Statistics</h3>
                        <div class="space-y-4">
                            @foreach($minecraft['stats']['extension_data'] as $key => $value)
                                @php
                                    $hasContent = is_array($value) ? !empty($value) : ($value !== null && $value !== '');
                                    $label = ucwords(str_replace('_', ' ', $key));
                                    if (is_array($value) && isset($value['display_name'])) {
                                        $label = $value['display_name'];
                                    }
                                @endphp
                                @if($hasContent)
                                <div class="flex justify-between items-start">
                                    <span class="text-zinc-400">{{ $label }}:</span>
                                    <div class="text-white text-right max-w-xs break-words">
                                        @if(($key === 'prefix' || $key === 'suffix'))
                                            @php
                                                $formattedValue = $value;
                                                try {
                                                    // Normalize to array for parsing
                                                    $maybeJson = is_array($value) ? json_encode($value) : (string)$value;
                                                    if (is_string($maybeJson) && (str_starts_with($maybeJson, '{') || str_starts_with($maybeJson, '['))) {
                                                        $jsonData = json_decode($maybeJson, true);
                                                        if ($jsonData && is_array($jsonData)) {
                                                            // Format Minecraft color codes for display
                                                            if (isset($jsonData['text']) && isset($jsonData['color'])) {
                                                                $textColor = match($jsonData['color']) {
                                                                    'black' => 'text-black',
                                                                    'dark_blue' => 'text-blue-800',
                                                                    'dark_green' => 'text-green-800',
                                                                    'dark_aqua' => 'text-cyan-700',
                                                                    'dark_red' => 'text-red-800',
                                                                    'dark_purple' => 'text-purple-800',
                                                                    'gold' => 'text-amber-500',
                                                                    'gray' => 'text-gray-400',
                                                                    'dark_gray' => 'text-gray-600',
                                                                    'blue' => 'text-blue-500',
                                                                    'green' => 'text-green-500',
                                                                    'aqua' => 'text-cyan-400',
                                                                    'red' => 'text-red-500',
                                                                    'light_purple' => 'text-purple-400',
                                                                    'yellow' => 'text-yellow-400',
                                                                    'white' => 'text-white',
                                                                    default => 'text-white'
                                                                };
                                                                $boldClass = isset($jsonData['bold']) && $jsonData['bold'] ? 'font-bold' : '';
                                                                $italicClass = isset($jsonData['italic']) && $jsonData['italic'] ? 'italic' : '';
                                                                $underlineClass = isset($jsonData['underlined']) && $jsonData['underlined'] ? 'underline' : '';
                                                                
                                                                $formattedValue = '<span class="bg-zinc-700 px-3 py-1 rounded inline-flex items-center">';
                                                                $textRaw = $jsonData['text'] ?? '';
                                                                $text = is_array($textRaw) || is_object($textRaw) ? json_encode($textRaw) : (string)$textRaw;
                                                                $formattedValue .= '<span class="' . $textColor . ' ' . $boldClass . ' ' . $italicClass . ' ' . $underlineClass . '">' . e($text) . '</span>';
                                                                $formattedValue .= '</span>';
                                                            } else {
                                                                // Handle complex JSON structures with "extra" arrays
                                                                $formattedValue = '<span class="bg-zinc-700 px-3 py-1 rounded inline-flex items-center">';
                                                                
                                                                if (isset($jsonData['extra']) && is_array($jsonData['extra'])) {
                                                                    foreach ($jsonData['extra'] as $part) {
                                                                        if (isset($part['text'])) {
                                                                            $textColor = isset($part['color']) ? match($part['color']) {
                                                                                'black' => 'text-black',
                                                                                'dark_blue' => 'text-blue-800',
                                                                                'dark_green' => 'text-green-800',
                                                                                'dark_aqua' => 'text-cyan-700',
                                                                                'dark_red' => 'text-red-800',
                                                                                'dark_purple' => 'text-purple-800',
                                                                                'gold' => 'text-amber-500',
                                                                                'gray' => 'text-gray-400',
                                                                                'dark_gray' => 'text-gray-600',
                                                                                'blue' => 'text-blue-500',
                                                                                'green' => 'text-green-500',
                                                                                'aqua' => 'text-cyan-400',
                                                                                'red' => 'text-red-500',
                                                                                'light_purple' => 'text-purple-400',
                                                                                'yellow' => 'text-yellow-400',
                                                                                'white' => 'text-white',
                                                                                default => 'text-white'
                                                                            } : 'text-white';
                                                                            
                                                                            $boldClass = isset($part['bold']) && $part['bold'] ? 'font-bold' : '';
                                                                            $italicClass = isset($part['italic']) && $part['italic'] ? 'italic' : '';
                                                                            $underlineClass = isset($part['underlined']) && $part['underlined'] ? 'underline' : '';
                                                                            
                                                                            // Normalize text to string
                                                                            $textRaw = $part['text'];
                                                                            $text = is_array($textRaw) || is_object($textRaw) ? json_encode($textRaw) : (string)$textRaw;
                                                                            $formattedValue .= '<span class="' . $textColor . ' ' . $boldClass . ' ' . $italicClass . ' ' . $underlineClass . '">' . e($text) . '</span>';
                                                                        }
                                                                    }
                                                                }
                                                                
                                                                $formattedValue .= '</span>';
                                                            }
                                                        }
                                                    }
                                                } catch (Exception $e) {
                                                    // If we can't parse it, just show the original
                                                    $fallback = is_array($value) || is_object($value) ? json_encode($value) : (string)$value;
                                                    $formattedValue = '<span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">' . e($fallback) . '</span>';
                                                }
                                            @endphp
                                            {!! $formattedValue !!}
                                        @elseif(is_array($value))
                                            @php $actual = $value['value'] ?? null; @endphp
                                            @if($actual !== null)
                                                @if(is_numeric($actual))
                                                    {{ number_format($actual) }}
                                                @else
                                                    {{ (string)$actual }}
                                                @endif
                                            @else
                                                <span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">{{ json_encode($value) }}</span>
                                            @endif
                                        @elseif(is_object($value))
                                            <span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">{{ json_encode($value) }}</span>
                                        @elseif(is_string($value) && str_contains($value, '{'))
                                            <span class="font-mono text-xs bg-zinc-700 px-2 py-1 rounded">{{ $value }}</span>
                                        @elseif(is_numeric($value))
                                            {{ number_format($value) }}
                                        @elseif(is_string($value))
                                            {{ $value }}
                                        @else
                                            {{ json_encode($value) }}
                                        @endif
                                    </div>
                                </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Seen Nicknames -->
                    @if(!empty($minecraft['stats']['nicknames']))
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-6">
                        <h3 class="text-lg font-semibold text-white mb-4">Seen Nicknames</h3>
                        <div class="space-y-2">
                            @php
                                // Filter out duplicate nicknames and keep only the most recent one
                                $uniqueNicknames = [];
                                foreach($minecraft['stats']['nicknames'] as $nickname) {
                                    $nick = $nickname['nickname'];
                                    // If this nickname doesn't exist yet or has a more recent date, update it
                                    if(!isset($uniqueNicknames[$nick]) || $nickname['last_seen'] > $uniqueNicknames[$nick]['last_seen']) {
                                        $uniqueNicknames[$nick] = $nickname;
                                    }
                                }
                                // Sort by last seen date (newest first)
                                usort($uniqueNicknames, function($a, $b) {
                                    return $b['last_seen']->getTimestamp() - $a['last_seen']->getTimestamp();
                                });
                                // Get the first 10
                                $uniqueNicknames = array_slice($uniqueNicknames, 0, 10);

                                // uses global helper parseMinecraftColorCodes()
                            @endphp

                            @foreach($uniqueNicknames as $nickname)
                            <div class="flex justify-between items-center py-2 border-b border-zinc-700 last:border-b-0">
                                <div class="font-medium">
                                    @if(str_contains($nickname['nickname'], '§'))
                                        {!! parseMinecraftColorCodes($nickname['nickname']) !!}
                                    @else
                                        <span class="text-white">{{ $nickname['nickname'] }}</span>
                                    @endif
                                </div>
                                <div class="text-zinc-400 text-sm">{{ $nickname['last_seen']->format('n/j/Y') }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Connection Information -->
                    @if(!empty($minecraft['stats']['join_addresses']))
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6 mb-8">
                        <h3 class="text-lg font-semibold text-white mb-4">Connection Information</h3>
                        <div class="space-y-2">
                            @foreach($minecraft['stats']['join_addresses'] as $address)
                            <div class="flex justify-between items-center py-2 border-b border-zinc-700 last:border-b-0">
                                <div class="text-white">{{ $address['address'] }}</div>
                                <div class="text-zinc-400 text-sm">Last used: {{ $address['last_used']->diffForHumans() }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    
                    <!-- Minecraft Server Link -->
                    <div class="text-center">
                        <a href="{{ route('servers.show', ['server' => 8]) }}" 
                           class="inline-flex items-center gap-3 px-8 py-4 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-xl font-medium transition-all duration-200 text-lg">
                            <span class="material-icons text-xl">sports_esports</span>
                            View Full Server Stats
                            <span class="material-icons">open_in_new</span>
                        </a>
                    </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Mobile Tab Content -->
            <div class="md:hidden space-y-6 mb-8">
                <!-- Info Tab (Mobile) -->
                <div x-show="tab==='info'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-xl font-bold text-white mb-6">Info & Stats</h2>

                    <!-- Badges -->
                    @if(($user->badges ?? collect())->isNotEmpty())
                        <div class="mb-6">
                            <div class="text-sm text-zinc-400 mb-3">Badges</div>
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach($user->badges as $badge)
                                    <img src="{{ $badge->image_path }}" alt="{{ $badge->name }}" title="{{ $badge->name }}" class="h-8"/>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Achievements -->
                    <div class="mb-4">
                        <div class="text-xs text-zinc-400 mb-2">Achievements</div>
                        <div class="grid grid-cols-3 gap-2">
                            @forelse($user->achievements ?? [] as $achievement)
                                <div class="p-2 bg-zinc-800/50 border border-zinc-700 rounded-lg">
                                    <div class="w-6 h-6 rounded-lg flex items-center justify-center mb-1 mx-auto" style="background-color: {{ $achievement->color ?? '#10b981' }};">
                                        <i class="{{ $achievement->icon ?? 'fas fa-trophy' }} text-white text-xs"></i>
                                    </div>
                                    <div class="text-xs font-medium text-white text-center truncate">{{ $achievement->name }}</div>
                                </div>
                            @empty
                                <div class="col-span-full text-center text-zinc-500 py-4 text-xs">No achievements yet</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-2 text-center">
                            <div class="text-lg font-bold text-white">{{ $user->posts_count ?? 0 }}</div>
                            <div class="text-zinc-400 text-xs">Posts</div>
                        </div>
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-2 text-center">
                            <div class="text-lg font-bold text-white">{{ $user->created_at->format('M Y') }}</div>
                            <div class="text-zinc-400 text-xs">Joined</div>
                        </div>
                    </div>
                </div>

                <!-- Activity Feed Tab (Mobile) -->
                <div x-show="tab==='feed'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4">
                    <h2 class="text-lg font-bold text-white mb-4">Activity Feed</h2>
                    <div class="text-center text-zinc-500 py-6">
                        <i class="fas fa-rss text-3xl mb-3"></i>
                        <p class="text-sm">No recent activity</p>
                    </div>
                </div>
                
                <!-- Game Servers Tab (Mobile) -->
                @if(!empty($cs16ServerStats))
                <div x-show="tab==='servers'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4">
                    <h2 class="text-lg font-bold text-white mb-4 flex items-center">
                        <i class="material-icons text-orange-400 mr-2">games</i>Game Servers
                    </h2>
                    
                    <div x-data="{ activeServer: {{ array_key_first($cs16ServerStats) ?? 'null' }} }" class="space-y-6">
                        <!-- Server Selection (Mobile) -->
                        <div class="flex flex-wrap gap-1">
                            @foreach($cs16ServerStats as $serverId => $serverData)
                                <button @click="activeServer = {{ $serverId }}" 
                                        :class="activeServer === {{ $serverId }} ? 'bg-orange-500 text-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700'"
                                        class="px-2 py-1 rounded-md text-[10px] font-medium transition-all">
                                    {{ $serverData['server']->name }}
                                </button>
                            @endforeach
                        </div>
                        
                        <!-- Server Stats Content (Mobile) -->
                        @foreach($cs16ServerStats as $serverId => $serverData)
                            <div x-show="activeServer === {{ $serverId }}" x-transition class="space-y-4">
                                <!-- Rank Card (Mobile) -->
                                <div class="bg-gradient-to-br from-zinc-800/70 to-zinc-700/50 border border-zinc-700 rounded-xl p-4">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <div class="text-xs text-zinc-400 mb-1">Server Rank</div>
                                            <div class="flex items-center">
                                                @php
                                                    // Fix for ranking - if rank is 0, we set it to 1 since that matches the server page
                                                    $playerRank = isset($serverData['stats']['rank']) && $serverData['stats']['rank'] > 0 
                                                        ? $serverData['stats']['rank'] 
                                                        : 1;
                                                        
                                                    // Calculate total players if not provided
                                                    $totalPlayers = isset($serverData['stats']['total_players']) && $serverData['stats']['total_players'] > 0
                                                        ? $serverData['stats']['total_players']
                                                        : '?';
                                                @endphp
                                                @if($playerRank <= 3)
                                                    <div class="w-6 h-6 rounded-full bg-gradient-to-r {{ $playerRank == 1 ? 'from-yellow-400 to-yellow-600' : ($playerRank == 2 ? 'from-gray-300 to-gray-500' : 'from-amber-700 to-amber-900') }} flex items-center justify-center mr-2">
                                                        <span class="text-white text-xs font-bold">{{ $playerRank }}</span>
                                                    </div>
                                                @endif
                                                <div class="text-base font-bold text-white">
                                                    Rank #{{ $playerRank }} 
                                                    <span class="text-[10px] text-zinc-400">of {{ $totalPlayers }} players</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-xs text-zinc-400 mb-1">Score</div>
                                            <div class="text-base font-bold text-orange-400">{{ number_format($serverData['stats']['score'] ?? 0) }}</div>
                                            <div class="text-[10px] text-zinc-500 mt-1">Total Players: {{ $totalPlayers }}</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Performance Card -->
                                <div class="bg-gradient-to-r from-zinc-800/70 to-zinc-700/50 border border-zinc-700 rounded-lg p-3">
                                    <h3 class="text-white text-xs font-medium mb-2">Performance Summary</h3>
                                    
                                    <div class="grid grid-cols-2 gap-2 mb-2">
                                        <div class="text-center">
                                            <div class="text-xl font-bold text-white mb-0.5">{{ $serverData['stats']['kills'] ?? 0 }}</div>
                                            <div class="text-[10px] text-zinc-400">Kills</div>
                                        </div>
                                        <div class="text-center">
                                            <div class="text-xl font-bold text-white mb-0.5">{{ $serverData['stats']['deaths'] ?? 0 }}</div>
                                            <div class="text-[10px] text-zinc-400">Deaths</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Additional Performance Metrics Grid -->
                                    <div class="grid grid-cols-2 gap-2 mb-3">
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2">
                                            <div class="text-[10px] text-zinc-400 mb-0.5">Headshots</div>
                                            <div class="text-sm font-medium text-white">{{ $serverData['stats']['hs'] ?? 0 }}</div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2">
                                            <div class="text-[10px] text-zinc-400 mb-0.5">Shots Fired</div>
                                            <div class="text-sm font-medium text-white">{{ $serverData['stats']['shots'] ?? 0 }}</div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2">
                                            <div class="text-[10px] text-zinc-400 mb-0.5">Shots Hit</div>
                                            <div class="text-sm font-medium text-white">{{ $serverData['stats']['hits'] ?? 0 }}</div>
                                        </div>
                                        <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-2">
                                            <div class="text-[10px] text-zinc-400 mb-0.5">Damage</div>
                                            <div class="text-sm font-medium text-white">{{ number_format($serverData['stats']['damage'] ?? 0) }}</div>
                                        </div>
                                    </div>
                                    
                                    <!-- KD Ratio -->
                                    <div class="mb-3">
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="text-xs text-zinc-400">K/D Ratio</span>
                                            <span class="text-sm font-medium text-white">{{ $serverData['stats']['kd'] ?? 0 }}</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-zinc-800 rounded-full">
                                            @php
                                                $kdRatio = floatval($serverData['stats']['kd'] ?? 0);
                                                $kdPercent = min(100, ($kdRatio / 3) * 100); // Scale it so 3.0 KD is 100%
                                            @endphp
                                            <div class="h-1.5 bg-gradient-to-r from-orange-500 to-orange-400 rounded-full" style="width: {{ $kdPercent }}%"></div>
                                        </div>
                                    </div>
                                    
                                    <!-- Headshot % -->
                                    <div class="mb-3">
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="text-xs text-zinc-400">Headshot %</span>
                                            <span class="text-sm font-medium text-white">{{ $serverData['stats']['hs_percent'] ?? 0 }}%</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-zinc-800 rounded-full">
                                            <div class="h-1.5 bg-gradient-to-r from-amber-500 to-amber-400 rounded-full" style="width: {{ $serverData['stats']['hs_percent'] ?? 0 }}%"></div>
                                        </div>
                                    </div>
                                    
                                    <!-- Accuracy -->
                                    <div>
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="text-xs text-zinc-400">Accuracy</span>
                                            <span class="text-sm font-medium text-white">{{ $serverData['stats']['accuracy'] ?? 0 }}%</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-zinc-800 rounded-full">
                                            <div class="h-1.5 bg-gradient-to-r from-blue-500 to-blue-400 rounded-full" style="width: {{ $serverData['stats']['accuracy'] ?? 0 }}%"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Additional Stats -->
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-0.5">Playtime</div>
                                        <div class="text-sm font-bold text-white">{{ gmdate('H\h i\m', (int)($serverData['stats']['playtime'] ?? 0)) }}</div>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-0.5">Last Seen</div>
                                        <div class="text-sm font-medium text-white">
                                            @if($serverData['stats']['last_connect'])
                                                @php
                                                    $lastConnect = $serverData['stats']['last_connect'];
                                                    $lastSeenDate = is_numeric($lastConnect) 
                                                        ? \Carbon\Carbon::createFromTimestamp($lastConnect) 
                                                        : \Carbon\Carbon::parse($lastConnect);
                                                @endphp
                                                {{ $lastSeenDate->diffForHumans() }}
                                            @else
                                                N/A
                                            @endif
                                        </div>
                                    </div>
                                    
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-0.5">Kill Streak</div>
                                        <div class="text-sm font-bold text-white">{{ $serverData['stats']['max_streak'] ?? 0 }}</div>
                                    </div>
                                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-3">
                                        <div class="text-zinc-400 text-xs mb-0.5">Kill/Min</div>
                                        <div class="text-sm font-bold text-white">
                                            @php
                                                $playtimeMin = max(1, (int)($serverData['stats']['playtime'] ?? 0) / 60);
                                                $killPerMin = ($serverData['stats']['kills'] ?? 0) / $playtimeMin;
                                                echo number_format($killPerMin, 2);
                                            @endphp
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Activity Graph -->
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h4 class="text-sm font-medium text-zinc-300 mb-3">Activity Graph</h4>
                                    <div id="player-activity-graph-{{ $serverId }}" class="h-36 rounded-lg bg-zinc-800/80 p-2" style="width: 100%;"></div>
                                    <div class="flex justify-between mt-2 text-xs text-zinc-500">
                                        <span>12 AM</span>
                                        <span>6 AM</span>
                                        <span>12 PM</span>
                                        <span>6 PM</span>
                                        <span>12 AM</span>
                                    </div>
                                </div>
                                
                                <!-- Top Weapons -->
                                @if(!empty($serverData['stats']['weapons']))
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h4 class="text-sm font-medium text-zinc-300 mb-3">Top Weapons</h4>
                                    
                                    @php
                                        // Sort weapons by kills in descending order
                                        usort($serverData['stats']['weapons'], function($a, $b) {
                                            return $b->kills - $a->kills;
                                        });
                                        // Get top 3 weapons
                                        $topWeapons = array_slice($serverData['stats']['weapons'], 0, 3);
                                    @endphp
                                    
                                    <div class="space-y-3">
                                        @foreach($topWeapons as $weapon)
                                            @php
                                                $weaponName = str_replace('weapon_', '', $weapon->weapon);
                                                $weaponAccuracy = $weapon->shots > 0 ? round(($weapon->hits / $weapon->shots) * 100, 1) : 0;
                                                $hspct = $weapon->kills > 0 ? round(($weapon->hs_kills / $weapon->kills) * 100, 1) : 0;
                                            @endphp
                                            <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-3">
                                                <div class="flex items-center justify-between mb-2">
                                                    <div class="flex items-center">
                                                        @php
                                                            // Map weapon names to icon files - CS 1.6 weapon codes
                                                            $iconMapping = [
                                                                'ak47' => 'ak-47',
                                                                'm4a1' => 'm4',
                                                                'awp' => 'awp',
                                                            ];
                                                            
                                                            // Default to using what we have available
                                                            $iconFile = null;
                                                            
                                                            // Check for exact matches
                                                            if (isset($iconMapping[$weaponName])) {
                                                                $iconFile = $iconMapping[$weaponName];
                                                            }
                                                        @endphp
                                                        
                                                        @if(in_array($weaponName, ['ak47', 'm4a1', 'awp']))
                                                            @if($weaponName == 'ak47')
                                                                <img src="{{ asset('images/games/weapons/ak-47.webp') }}" alt="AK-47" class="h-6 w-auto mr-2">
                                                            @elseif($weaponName == 'm4a1')
                                                                <img src="{{ asset('images/games/weapons/m4.webp') }}" alt="M4A1" class="h-6 w-auto mr-2">
                                                            @elseif($weaponName == 'awp')
                                                                <img src="{{ asset('images/games/weapons/awp.webp') }}" alt="AWP" class="h-6 w-auto mr-2">
                                                            @endif
                                                        @endif
                                                        <span class="text-white text-sm font-medium capitalize">{{ $weaponName }}</span>
                                                    </div>
                                                    <span class="text-orange-400 text-xs">{{ $weapon->kills }} kills</span>
                                                </div>
                                                <div class="flex justify-between text-xs text-zinc-400 mb-1">
                                                    <span>HS: {{ $hspct }}%</span>
                                                    <span>Acc: {{ $weaponAccuracy }}%</span>
                                                </div>
                                                <div class="w-full h-1 bg-zinc-700 rounded-full">
                                                    <div class="h-1 bg-orange-500 rounded-full" style="width: {{ $weaponAccuracy }}%"></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                                
                                <!-- Map Stats (Mobile) -->
                                @if(!empty($serverData['stats']['maps']))
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h4 class="text-sm font-medium text-zinc-300 mb-3">Map Stats</h4>
                                    
                                    @php
                                        $totalRounds = 0;
                                        $totalWins = 0;
                                        $bestMap = null;
                                        $bestWinRate = 0;
                                        
                                        foreach($serverData['stats']['maps'] as $map) {
                                            $totalRounds += $map->rounds;
                                            $totalWins += $map->wins;
                                            $mapWinRate = $map->rounds > 0 ? ($map->wins / $map->rounds) : 0;
                                            
                                            if($map->rounds >= 5 && $mapWinRate > $bestWinRate) {
                                                $bestWinRate = $mapWinRate;
                                                $bestMap = $map;
                                            }
                                        }
                                        
                                        $overallWinRate = $totalRounds > 0 ? round(($totalWins / $totalRounds) * 100, 1) : 0;

                                        // Sort maps by win rate for display
                                        usort($serverData['stats']['maps'], function($a, $b) {
                                            $aRate = $a->rounds > 0 ? ($a->wins / $a->rounds) : 0;
                                            $bRate = $b->rounds > 0 ? ($b->wins / $b->rounds) : 0;
                                            return $bRate <=> $aRate;
                                        });
                                    @endphp
                                    
                                    <!-- Win Rate Summary -->
                                    <div class="bg-zinc-800/80 border border-zinc-700 rounded-lg p-3 mb-3">
                                        <div class="flex justify-between items-center">
                                            <span class="text-zinc-400 text-xs">Overall Win Rate</span>
                                            <span class="text-white text-sm font-medium">{{ $overallWinRate }}%</span>
                                        </div>
                                        <div class="w-full bg-zinc-700 rounded-full h-1.5 mt-1.5">
                                            <div class="bg-orange-500 h-1.5 rounded-full" style="width: {{ $overallWinRate }}%"></div>
                                        </div>
                                        <div class="mt-1.5 text-[10px] text-zinc-500">
                                            {{ $totalWins }} wins of {{ $totalRounds }} rounds
                                        </div>
                                    </div>
                                    
                                    <!-- Best Map -->
                                    @if($bestMap)
                                        @php
                                            $mapName = str_replace('de_', '', $bestMap->map);
                                            $mapName = str_replace('cs_', '', $mapName);
                                            $bestMapWinRate = $bestMap->rounds > 0 ? round(($bestMap->wins / $bestMap->rounds) * 100, 1) : 0;
                                        @endphp
                                        <div class="bg-gradient-to-r from-orange-900/30 to-orange-800/10 border border-orange-800/30 rounded-lg p-3 mb-3">
                                            <div class="flex items-center mb-1">
                                                <i class="material-icons !text-xs text-orange-400 mr-1">star</i>
                                                <span class="text-orange-400 text-xs">Best Map: <span class="font-medium capitalize">{{ $mapName }}</span></span>
                                            </div>
                                            <div class="text-white text-sm font-medium mb-1">{{ $bestMapWinRate }}% Win Rate</div>
                                            <div class="text-[10px] text-zinc-400">
                                                {{ $bestMap->wins }} wins of {{ $bestMap->rounds }} rounds
                                            </div>
                                        </div>
                                    @endif
                                    
                                    <!-- Map List -->
                                    <div class="max-h-40 overflow-y-auto">
                                        @foreach(array_slice($serverData['stats']['maps'], 0, 5) as $map)
                                            @php
                                                $mapName = str_replace('de_', '', $map->map);
                                                $mapName = str_replace('cs_', '', $mapName);
                                                $winRate = $map->rounds > 0 ? round(($map->wins / $map->rounds) * 100, 1) : 0;
                                                $isBestMap = ($bestMap && $bestMap->map === $map->map);
                                            @endphp
                                            <div class="flex items-center justify-between mb-2 last:mb-0 p-1.5 rounded {{ $isBestMap ? 'bg-orange-900/20' : '' }}">
                                                <span class="text-xs capitalize {{ $isBestMap ? 'text-orange-400' : 'text-zinc-300' }}">{{ $mapName }}</span>
                                                <div class="flex items-center">
                                                    <div class="w-16 bg-zinc-700 rounded-full h-1.5 mr-2">
                                                        <div class="{{ $isBestMap ? 'bg-orange-400' : 'bg-orange-500' }} h-1.5 rounded-full" style="width: {{ $winRate }}%"></div>
                                                    </div>
                                                    <span class="{{ $isBestMap ? 'text-orange-400' : 'text-zinc-300' }} text-xs">{{ $winRate }}%</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                                
                                <!-- Hit Distribution Summary -->
                                @if(!empty($serverData['stats']['weapons']))
                                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                                    <h4 class="text-sm font-medium text-zinc-300 mb-3 flex items-center">
                                        <i class="material-icons !text-sm mr-2">person_outline</i>Hit Distribution
                                    </h4>
                                    
                                    @php
                                        $hitNames = ['Head', 'Chest', 'Stomach', 'Left arm', 'Right arm', 'Left leg', 'Right leg', 'Shield'];
                                        $hitShortNames = ['Head', 'Chest', 'Stomach', 'Arms', 'Arms', 'Legs', 'Legs', 'Shield'];
                                        $hitColors = ['rose-500', 'amber-500', 'orange-500', 'blue-400', 'blue-400', 'indigo-400', 'indigo-400', 'zinc-400'];
                                        $totalHits = 0;
                                        $hitCounts = [0, 0, 0, 0, 0, 0, 0, 0];
                                        
                                        foreach($serverData['stats']['weapons'] as $weapon) {
                                            $totalHits += $weapon->h_0 + $weapon->h_1 + $weapon->h_2 + $weapon->h_3 + $weapon->h_4 + $weapon->h_5 + $weapon->h_6 + $weapon->h_7;
                                            $hitCounts[0] += $weapon->h_0;
                                            $hitCounts[1] += $weapon->h_1;
                                            $hitCounts[2] += $weapon->h_2;
                                            $hitCounts[3] += $weapon->h_3;
                                            $hitCounts[4] += $weapon->h_4;
                                            $hitCounts[5] += $weapon->h_5;
                                            $hitCounts[6] += $weapon->h_6;
                                            $hitCounts[7] += $weapon->h_7;
                                        }
                                    @endphp
                                    
                                    <!-- Visual Player Silhouette -->
                                    <div class="flex gap-4 mb-3">
                                        <div class="w-1/3 relative">
                                            <!-- Silhouette Visualization -->
                                            <svg viewBox="0 0 100 180" class="w-full opacity-60">
                                                <path d="M50,15 a15,15 0 1 1 0.1,0 z" fill="#6b7280" id="player-head" /> <!-- Head -->
                                                <rect x="40" y="30" width="20" height="50" rx="2" fill="#4b5563" id="player-torso" /> <!-- Torso -->
                                                <rect x="25" y="40" width="15" height="45" rx="2" fill="#6b7280" id="player-left-arm" /> <!-- Left Arm -->
                                                <rect x="60" y="40" width="15" height="45" rx="2" fill="#6b7280" id="player-right-arm" /> <!-- Right Arm -->
                                                <rect x="40" y="80" width="8" height="55" rx="2" fill="#374151" id="player-left-leg" /> <!-- Left Leg -->
                                                <rect x="52" y="80" width="8" height="55" rx="2" fill="#374151" id="player-right-leg" /> <!-- Right Leg -->
                                            </svg>
                                            
                                            @php
                                                $headPct = $totalHits > 0 ? ($hitCounts[0] / $totalHits) * 100 : 0;
                                                $chestPct = $totalHits > 0 ? ($hitCounts[1] / $totalHits) * 100 : 0;
                                                $stomachPct = $totalHits > 0 ? ($hitCounts[2] / $totalHits) * 100 : 0;
                                                $leftArmPct = $totalHits > 0 ? ($hitCounts[3] / $totalHits) * 100 : 0;
                                                $rightArmPct = $totalHits > 0 ? ($hitCounts[4] / $totalHits) * 100 : 0;
                                                $leftLegPct = $totalHits > 0 ? ($hitCounts[5] / $totalHits) * 100 : 0;
                                                $rightLegPct = $totalHits > 0 ? ($hitCounts[6] / $totalHits) * 100 : 0;
                                                $armsPct = $leftArmPct + $rightArmPct;
                                                $legsPct = $leftLegPct + $rightLegPct;
                                            @endphp
                                            
                                            <!-- Hit markers -->
                                            <div class="absolute top-[15%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $headPct/10) }}">
                                                <div class="bg-rose-500 w-2 h-2 rounded-full animate-pulse"></div>
                                                <div class="text-rose-500 text-[9px] font-bold mt-0.5">{{ round($headPct, 1) }}%</div>
                                            </div>
                                            
                                            <div class="absolute top-[30%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $chestPct/20) }}">
                                                <div class="bg-amber-500 w-2 h-2 rounded-full animate-pulse"></div>
                                                <div class="text-amber-500 text-[9px] font-bold mt-0.5">{{ round($chestPct, 1) }}%</div>
                                            </div>
                                            
                                            <div class="absolute top-[45%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $stomachPct/20) }}">
                                                <div class="bg-orange-500 w-2 h-2 rounded-full animate-pulse"></div>
                                                <div class="text-orange-500 text-[9px] font-bold mt-0.5">{{ round($stomachPct, 1) }}%</div>
                                            </div>
                                            
                                            <div class="absolute top-[40%] left-[20%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $leftArmPct/15) }}">
                                                <div class="bg-blue-400 w-1.5 h-1.5 rounded-full animate-pulse"></div>
                                            </div>
                                            
                                            <div class="absolute top-[40%] left-[80%] transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $rightArmPct/15) }}">
                                                <div class="bg-blue-400 w-1.5 h-1.5 rounded-full animate-pulse"></div>
                                            </div>
                                            
                                            <div class="absolute top-[50%] left-[50%] transform -translate-x-1/2 translate-y-0 flex flex-col items-center" style="opacity: {{ min(1, $armsPct/15) }}">
                                                <div class="text-blue-400 text-[9px] font-bold">{{ round($armsPct, 1) }}%</div>
                                            </div>
                                            
                                            <div class="absolute top-[80%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 flex flex-col items-center" style="opacity: {{ min(1, $legsPct/10) }}">
                                                <div class="bg-indigo-400 w-1.5 h-1.5 rounded-full animate-pulse"></div>
                                                <div class="text-indigo-400 text-[9px] font-bold mt-0.5">{{ round($legsPct, 1) }}%</div>
                                            </div>
                                        </div>
                                        
                                        <div class="w-2/3">
                                            <!-- Hit Efficiency Analysis -->
                                            <h4 class="text-xs text-zinc-400 uppercase tracking-wide mb-2">Hit Efficiency</h4>
                                            
                                            @php
                                                // Calculate hit effectiveness score - higher % on critical areas is better
                                                $effectivenessScore = round(($headPct * 2 + $chestPct * 1.5 + $stomachPct) / 
                                                                         ($armsPct * 0.7 + $legsPct * 0.5 + 0.01), 1);
                                                $effectivenessScore = min(10, max(0, $effectivenessScore));
                                                
                                                // Calculate accuracy badge
                                                $accuracyLevel = '';
                                                $accuracyColor = '';
                                                
                                                if ($headPct > 40) {
                                                    $accuracyLevel = 'Headshot Master';
                                                    $accuracyColor = 'text-rose-400';
                                                } elseif ($headPct > 25) {
                                                    $accuracyLevel = 'Sharpshooter';
                                                    $accuracyColor = 'text-amber-400';
                                                } elseif ($headPct + $chestPct > 50) {
                                                    $accuracyLevel = 'Marksman';
                                                    $accuracyColor = 'text-orange-400';
                                                } elseif ($headPct + $chestPct + $stomachPct > 60) {
                                                    $accuracyLevel = 'Accurate';
                                                    $accuracyColor = 'text-blue-400';
                                                } else {
                                                    $accuracyLevel = 'Casual';
                                                    $accuracyColor = 'text-zinc-400';
                                                }
                                            @endphp
                                            
                                            <div class="mb-2">
                                                <span class="{{ $accuracyColor }} font-medium text-xs">{{ $accuracyLevel }}</span>
                                            </div>
                                            
                                            @for($i = 0; $i < 5; $i++)
                                                @php
                                                    $hitIdx = $i;
                                                    $hitName = $hitShortNames[$hitIdx];
                                                    $percent = 0;
                                                    
                                                    if ($i == 0) {
                                                        $hitCount = $hitCounts[0];
                                                    } elseif ($i == 1) {
                                                        $hitCount = $hitCounts[1];
                                                    } elseif ($i == 2) {
                                                        $hitCount = $hitCounts[2];
                                                    } elseif ($i == 3) {
                                                        $hitCount = $hitCounts[3] + $hitCounts[4];
                                                        $hitName = 'Arms';
                                                    } elseif ($i == 4) {
                                                        $hitCount = $hitCounts[5] + $hitCounts[6];
                                                        $hitName = 'Legs';
                                                    }
                                                    
                                                    $percent = $totalHits > 0 ? round(($hitCount / $totalHits) * 100, 1) : 0;
                                                @endphp
                                                <div class="mb-1.5 last:mb-0">
                                                    <div class="flex justify-between items-center mb-0.5">
                                                        <div class="flex items-center">
                                                            <div class="w-1.5 h-1.5 rounded-full bg-{{ $hitColors[$hitIdx] }} mr-1"></div>
                                                            <span class="text-zinc-300 text-[10px]">{{ $hitName }}</span>
                                                        </div>
                                                        <div class="text-[10px] font-medium text-white">
                                                            {{ $hitCount }} <span class="text-zinc-400">({{ $percent }}%)</span>
                                                        </div>
                                                    </div>
                                                    <div class="w-full bg-zinc-700 rounded-full h-1">
                                                        <div class="bg-{{ $hitColors[$hitIdx] }} h-1 rounded-full" style="width: {{ $percent }}%"></div>
                                                    </div>
                                                </div>
                                            @endfor
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Forum Posts Tab (Mobile) -->
                <div x-show="tab==='forum'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-xl font-bold text-white mb-6">Forum Posts</h2>
                    @forelse($user->posts ?? [] as $post)
                        <div class="border-b border-zinc-800 pb-4 mb-4 last:border-b-0">
                            <h3 class="font-medium text-white mb-2">{{ $post->topic->title ?? 'Untitled' }}</h3>
                            <p class="text-zinc-400 text-sm mb-2">{{ Str::limit(strip_tags($post->content), 100) }}</p>
                            <div class="text-xs text-zinc-500">{{ $post->created_at->diffForHumans() }}</div>
                        </div>
                    @empty
                        <div class="text-center text-zinc-500 py-8">
                            <i class="fas fa-comments text-4xl mb-4"></i>
                            <p>No forum posts yet</p>
                        </div>
                    @endforelse
                </div>

                <!-- Steam Tab (Mobile) -->
                <div x-show="tab==='steam'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-xl font-bold text-white mb-6">Steam Profile</h2>
                    
                    @if(!empty($steam) && !empty($steam['summary']))
                    <!-- Steam Info -->
                    <div class="flex items-center gap-4 mb-6">
                        <img src="{{ $steam['summary']['avatarfull'] ?? $user->avatar_url }}" alt="Steam Avatar" class="w-16 h-16 rounded-xl border-2 border-orange-400">
                        <div>
                            <div class="text-white font-medium text-lg">{{ $steam['summary']['personaname'] ?? 'Steam User' }}</div>
                            <div class="text-zinc-400">{{ $steam['summary']['realname'] ?? '' }}</div>
                            <div class="text-orange-400 text-sm">Level {{ $steam['level'] ?? 0 }}</div>
                        </div>
                    </div>

                    @if($user->playing_server)
                        <div class="text-center mb-4">
                            <div class="text-xs text-zinc-400 uppercase tracking-wide">Currently playing on:</div>
                            <div class="mt-1 flex justify-center"><x-playing-server :server="$user->playing_server" size="md" /></div>
                        </div>
                    @else
                    <div class="p-6 text-center mb-6">
                        <div class="inline-flex justify-center items-center w-16 h-16 rounded-full bg-zinc-800 mb-4">
                            <i class="fab fa-steam text-2xl text-zinc-400"></i>
                        </div>
                        <h3 class="text-lg font-medium text-zinc-300">Steam Profile Not Available</h3>
                        <p class="mt-2 text-zinc-400">Steam profile data could not be loaded.</p>
                    </div>
                    @endif

                    <!-- Steam Profile Link -->
                    <div class="text-center">
                        <a href="{{ $user->steam_profile_url ?? ('https://steamcommunity.com/profiles/' . $user->steam_id) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-3 px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                            <i class="fab fa-steam"></i>
                            View Steam Profile
                            <i class="fas fa-external-link-alt text-sm"></i>
                        </a>
                    </div>
                </div>
                @endif
            </div>
            @endif

    </div>
</div>

@push('scripts')
<script src="{{ asset('js/activity-graph.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    // Initialize activity graphs for each server
    @if(!empty($cs16ServerStats))
        @foreach($cs16ServerStats as $serverId => $serverData)
            const graphId = 'player-activity-graph-{{ $serverId }}';
            if (document.getElementById(graphId)) {
                // Wait a bit to ensure the container has proper dimensions
                setTimeout(() => {
                    createActivityGraph(graphId);
                    
                    // Log container dimensions for debugging
                    const container = document.getElementById(graphId);
                    console.log('Player activity graph container dimensions:', {
                        id: graphId,
                        width: container.offsetWidth || container.clientWidth,
                        height: container.offsetHeight || container.clientHeight
                    });
                }, 200);
            }
        @endforeach
    @endif
    
    // No need to handle window resize explicitly as it's now handled by the ResizeObserver in the createActivityGraph function
    // Autosave for status update fields
    ['status-content-desktop','status-content-mobile'].forEach(function(id){
        const el = document.getElementById(id);
        if(!el) return;
        const key = 'draft.status.' + id;
        const saved = localStorage.getItem(key);
        if(saved && !el.value){ el.value = saved; }
        let t; el.addEventListener('input', ()=>{ clearTimeout(t); t=setTimeout(()=>localStorage.setItem(key, el.value), 250); });
        // Safely attach to form submit if the form exists
        const elForm = el.form;
        if (elForm) {
            elForm.addEventListener('submit', ()=>localStorage.removeItem(key));
        }
    });
    
    // Status and Reply Like Functions
    window._toggleStatusLike = async function(statusId) {
        try {
            const button = document.getElementById(`su-like-btn-${statusId}`);
            const countSpan = document.getElementById(`su-like-${statusId}`);
            
            if (!button || !countSpan) return;
            
            const isCurrentlyLiked = button.dataset.liked === '1';
            const method = isCurrentlyLiked ? 'DELETE' : 'POST';
            
            const response = await fetch(`/status/${statusId}/like`, {
                method: method,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (response.ok || response.status === 409) {
                const data = await response.json();
                let isLiked, likeCount;
                
                if (response.status === 409) {
                    // Already liked, need to unlike
                    isLiked = true;
                    likeCount = data.like_count;
                } else {
                    isLiked = !isCurrentlyLiked;
                    likeCount = data.like_count || data.likes_count || 0;
                }
                
                button.dataset.liked = isLiked ? '1' : '0';
                button.textContent = isLiked ? 'Liked' : 'Like';
                button.className = isLiked 
                    ? 'px-3 py-1 text-xs rounded-lg transition-all bg-orange-500/20 text-orange-400 border border-orange-500/30'
                    : 'px-3 py-1 text-xs rounded-lg transition-all bg-zinc-700 text-zinc-300 hover:bg-zinc-600';
                countSpan.textContent = likeCount;
            }
        } catch (error) {
            console.error('Error toggling status like:', error);
        }
    };
    
    window._toggleReplyLike = async function(replyId) {
        try {
            const button = document.getElementById(`reply-like-btn-${replyId}`);
            const countSpan = document.getElementById(`reply-like-${replyId}`);
            
            if (!button || !countSpan) return;
            
            const isCurrentlyLiked = button.dataset.liked === '1';
            const method = isCurrentlyLiked ? 'DELETE' : 'POST';
            
            const response = await fetch(`/status/replies/${replyId}/like`, {
                method: method,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (response.ok || response.status === 409) {
                const data = await response.json();
                let isLiked, likeCount;
                
                if (response.status === 409) {
                    // Already liked, need to unlike
                    isLiked = true;
                    likeCount = data.like_count;
                } else {
                    isLiked = !isCurrentlyLiked;
                    likeCount = data.like_count || data.likes_count || 0;
                }
                
                button.dataset.liked = isLiked ? '1' : '0';
                button.className = isLiked 
                    ? 'text-xs transition-all text-rose-400 hover:text-rose-300'
                    : 'text-xs transition-all text-zinc-400 hover:text-rose-400';
                const icon = button.querySelector('i');
                if (icon) {
                    icon.textContent = isLiked ? 'favorite' : 'favorite_border';
                }
                countSpan.textContent = likeCount;
            }
        } catch (error) {
            console.error('Error toggling reply like:', error);
        }
    };
});
</script>
@endpush

@endsection
