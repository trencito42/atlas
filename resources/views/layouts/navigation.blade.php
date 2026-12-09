<nav
  x-data="{ open: false, atTop: true, ready: false }"
  x-init="requestAnimationFrame(() => { ready = true })"
  @scroll.window="atTop = window.pageYOffset <= 50"
  :class="[
    atTop && !open
      ? 'bg-transparent border-b border-transparent sticky'
      : 'bg-zinc-900/95 backdrop-blur-sm border-b border-zinc-700 sticky',
    'transition-[background-color,border-color,backdrop-filter,transform,opacity] duration-300 ease-out',
    ready ? 'opacity-100 translate-y-0' : 'opacity-0 -translate-y-2'
  ]"
  class="top-0 left-0 right-0 w-full z-[999999] mb-[24px] will-change-transform will-change-contents"
>
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20">
            <div class="flex items-center">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ url('/') }}" class="flex items-center space-x-3 hover:opacity-80 transition-opacity">
                        <x-application-logo class="h-10 w-16" />
                        <span class="text-2xl font-extrabold text-white">{{ config('product.community.name') }}</span>
                    </a>
                </div>

                <!-- Navigation Links (Desktop Only) -->
                <div class="hidden space-x-2 sm:-my-px sm:ms-6 sm:flex items-start">
                    <!-- Community Dropdown -->
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open=false" @click.outside="open=false">
                        <button @click="open = !open" type="button"
                                class="inline-flex items-center px-2 pt-1 text-sm font-bold text-zinc-400 hover:text-white transition-colors uppercase">
                            <span class="material-icons mr-1 text-base">forum</span>
                            Community
                            <span class="material-icons ml-1 text-base transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                        </button>
                        <div x-show="open" x-transition.origin.top.left
                             class="absolute left-0 mt-2 w-48 bg-zinc-900/95 backdrop-blur-sm border border-zinc-800 rounded-xl overflow-hidden z-50 shadow-xl">
                            <div class="py-2">
                                <a href="{{ route('forums.index') }}" 
                                   class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors flex items-center">
                                    <span class="material-icons mr-3 text-orange-400">forum</span>Forums
                                </a>
                                @if(Route::has('members.index'))
                                <a href="{{ route('members.index') }}" 
                                   class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors flex items-center">
                                    <span class="material-icons mr-3 text-orange-400">group</span>Members
                                </a>
                                @endif
                                @if(Route::has('search.index'))
                                <a href="{{ route('search.index') }}" 
                                   class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors flex items-center">
                                    <span class="material-icons mr-3 text-orange-400">search</span>Search
                                </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Servers Link -->
                    <x-nav-link :href="route('servers.index')" :active="request()->routeIs('servers.*')"
                        class="inline-flex items-center px-2 pt-1 text-sm font-bold text-zinc-400 hover:text-white transition-colors uppercase">
                        <span class="material-icons mr-1 text-base">dns</span>
                        {{ __('Servers') }}
                    </x-nav-link>

                    <!-- Premium Plans Link -->
                    <x-nav-link :href="route('subscriptions.plans')" :active="request()->routeIs('subscriptions.*')"
                        class="inline-flex items-center px-2 pt-1 text-sm font-bold text-amber-500 hover:text-amber-400 transition-colors uppercase">
                        <span style="color: #f59e0b;background: url(https://i.imgur.com/sSjLA5B.gif);" class="material-icons mr-1 text-base">diamond</span>
                        {{ __('Premium') }}
                    </x-nav-link>

                    <!-- Dashboard Link (Auth Only) -->
                    @auth
                        @if(Route::has('dashboard'))
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')"
                            class="inline-flex items-center px-2 pt-1 text-sm font-bold text-zinc-400 hover:text-white transition-colors uppercase">
                            <span class="material-icons mr-1 text-base">space_dashboard</span>
                            {{ __('Dashboard') }}
                        </x-nav-link>
                        @endif
                    @endauth
                
                <!-- Admin Dropdown (Desktop Only) -->
               @auth
                    @role('Admin')
                        <div class="hidden sm:flex relative items-start" x-data="{ adminOpen: false, usersOpen: false, contentOpen: false, systemOpen: false, chatOpen: false, subscriptionsOpen: false }" @keydown.escape.window="adminOpen=false; usersOpen=false; contentOpen=false; systemOpen=false; chatOpen=false; subscriptionsOpen=false" @click.outside="adminOpen=false; usersOpen=false; contentOpen=false; systemOpen=false; chatOpen=false; subscriptionsOpen=false">
                            <button @click="adminOpen = !adminOpen" type="button"
                                    class="inline-flex items-center px-2 pt-1 text-sm font-bold text-zinc-400 hover:text-white transition-colors uppercase">
                                <span class="material-icons mr-1 text-base">security</span>
                                {{ __('Admin') }}
                                <span class="material-icons ml-1 text-base">expand_more</span>
                            </button>
                            <div x-show="adminOpen" x-transition.origin.top.left
                                 class="absolute left-0 mt-3 w-72 bg-zinc-900 border border-zinc-800 rounded-xl overflow-visible z-50">
                                <div class="py-2">
                                    <a href="{{ route('admin.dashboard') }}" class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                        <span class="material-icons mr-3 text-orange-400">dashboard</span>Dashboard
                                    </a>

                                    <!-- Users Submenu -->
                                    <div class="relative" @mouseenter="usersOpen=true; contentOpen=false" @mouseleave="usersOpen=false">
                                        <button @click.stop="usersOpen = !usersOpen" type="button" class="w-full text-left block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                            <span class="material-icons mr-3 text-orange-400">group</span>Users
                                            <span class="material-icons float-right mt-0.5 transition-transform duration-200" :class="{ 'rotate-90': usersOpen }">chevron_right</span>
                                        </button>
                                        <div x-show="usersOpen" x-transition class="absolute left-full top-0 w-56 bg-zinc-800 border border-zinc-700 rounded-lg shadow-xl ml-1 z-50">
                                            <div class="py-1">
                                                <a href="{{ route('admin.users.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">people</span>Manage Users
                                                </a>
                                                <a href="{{ route('admin.groups.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">badge</span>User Groups
                                                </a>
                                                <a href="{{ route('admin.levels.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">trending_up</span>User Levels
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Content Submenu -->
                                    <div class="relative" @mouseenter="contentOpen=true; usersOpen=false" @mouseleave="contentOpen=false">
                                        <button @click.stop="contentOpen = !contentOpen" type="button" class="w-full text-left block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors  uppercase">
                                            <span class="material-icons mr-3 text-orange-400">article</span>Content
                                            <span class="material-icons float-right mt-0.5 transition-transform duration-200" :class="{ 'rotate-90': contentOpen }">chevron_right</span>
                                        </button>
                                        <div x-show="contentOpen" x-transition class="absolute left-full top-0 w-56 bg-zinc-800 border border-zinc-700 rounded-lg shadow-xl ml-1 z-50">
                                            <div class="py-1">
                                                <a href="{{ route('admin.forums.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">account_tree</span>Forums
                                                </a>
                                                <a href="{{ route('admin.topics') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">format_list_bulleted</span>Topics
                                                </a>
                                                <a href="{{ route('admin.posts') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">reply</span>Posts
                                                </a>
                                                <a href="{{ route('admin.sidebar.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">view_column</span>Sidebar Manager
                                                </a>
                                                <a href="{{ route('admin.cosmetics.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">palette</span>Customizations
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <a href="{{ route('admin.servers.index') }}" class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                        <span class="material-icons mr-3 text-orange-400">dns</span>Servers
                                    </a>
                                    <a href="{{ route('admin.achievements.index') }}" class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                        <span class="material-icons mr-3 text-orange-400">emoji_events</span>Achievements
                                    </a>

                                    <!-- Chat Submenu -->
                                    <div class="relative" @mouseenter="chatOpen=true; usersOpen=false; contentOpen=false; systemOpen=false" @mouseleave="chatOpen=false">
                                        <button @click.stop="chatOpen = !chatOpen" type="button" class="w-full text-left block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                            <span class="material-icons mr-3 text-orange-400">chat_bubble</span>Chat
                                            <span class="material-icons float-right mt-0.5 transition-transform duration-200" :class="{ 'rotate-90': chatOpen }">chevron_right</span>
                                        </button>
                                        <div x-show="chatOpen" x-transition class="absolute left-full top-0 w-56 bg-zinc-800 border border-zinc-700 rounded-lg shadow-xl ml-1 z-50">
                                            <div class="py-1">
                                                <a href="{{ route('admin.chat.rooms.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons mr-2">meeting_room</span>Chat Rooms
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- System Submenu -->
                                    <div class="relative" @mouseenter="systemOpen=true; usersOpen=false; contentOpen=false" @mouseleave="systemOpen=false">
                                        <button @click.stop="systemOpen = !systemOpen" type="button" class="w-full text-left block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors   uppercase">
                                            <span class="material-icons mr-3 text-orange-400">admin_panel_settings</span>System
                                            <span class="material-icons float-right mt-0.5 transition-transform duration-200" :class="{ 'rotate-90': systemOpen }">chevron_right</span>
                                        </button>
                                        <div x-show="systemOpen" x-transition class="absolute left-full top-0 w-56 bg-zinc-800 border border-zinc-700 rounded-lg shadow-xl ml-1 z-50">
                                            <div class="py-1">
                                                <a href="{{ route('admin.system.settings') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons w-4 mr-2">settings</span>Settings
                                                </a>
                                                <a href="{{ route('admin.url-shortener.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons w-4 mr-2">link</span>URL Shortener
                                                </a>
                                                <a href="{{ route('admin.system.logs') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons w-4 mr-2">history</span>Audit Logs
                                                </a>
                                                <a href="{{ route('admin.system.mail-logs') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons w-4 mr-2">mail_outline</span>Mail Logs
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    @if (Route::has('appeals.admin.index'))
                                    <a href="{{ route('appeals.admin.index') }}" class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                        <span class="material-icons w-5 mr-3 text-orange-400">gavel</span>Appeals
                                    </a>
                                    @endif
                                    <a href="{{ route('admin.modules.index') }}" class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                        <span class="material-icons w-5 mr-3 text-orange-400">extension</span>Modules
                                    </a>
                                    @foreach (app(\App\Platform\Extensions\ExtensionRegistry::class)->navItems('admin') as $item)
                                    <a href="{{ route($item['route']) }}" class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                        <span class="material-icons w-5 mr-3 text-orange-400">{{ $item['icon'] ?? 'extension' }}</span>{{ $item['label'] }}
                                    </a>
                                    @endforeach
                                    <a href="{{ route('admin.badges.index') }}" class="block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                        <span class="material-icons w-5 mr-3 text-orange-400">workspace_premium</span>Badges
                                    </a>
                                    
                                    <!-- Subscriptions Submenu -->
                                    <div class="relative" @mouseenter="subscriptionsOpen=true; usersOpen=false; contentOpen=false; systemOpen=false; chatOpen=false" @mouseleave="subscriptionsOpen=false">
                                        <button @click.stop="subscriptionsOpen = !subscriptionsOpen" type="button" class="w-full text-left block px-4 py-3 text-sm text-zinc-200 hover:bg-zinc-800/60 transition-colors uppercase">
                                            <span class="material-icons w-5 mr-3 text-orange-400">card_membership</span>Premium
                                            <span class="material-icons float-right mt-0.5 transition-transform duration-200" :class="{ 'rotate-90': subscriptionsOpen }">chevron_right</span>
                                        </button>
                                        <div x-show="subscriptionsOpen" x-transition class="absolute left-full top-0 w-56 bg-zinc-800 border border-zinc-700 rounded-lg shadow-xl ml-1 z-50">
                                            <div class="py-1">
                                                <a href="{{ route('admin.subscriptions.index') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons w-4 mr-2">list</span>Plans
                                                </a>
                                                <a href="{{ route('admin.subscriptions.active') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons w-4 mr-2">group</span>Active Subscriptions
                                                </a>
                                                <a href="{{ route('admin.subscriptions.transactions') }}" class="block px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-700 transition-colors uppercase">
                                                    <span class="material-icons w-4 mr-2">receipt</span>Transactions
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endrole
                @endauth </div>

            </div>

            <!-- Auth Controls (Desktop Only) -->
            <div class="hidden sm:flex sm:items-center sm:ms-8 space-x-6">
                @auth
                    <!-- Notifications Bell + Dropdown -->
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open=false" @click.outside="open=false">
                        <button @click="open = !open" type="button"
                                class="relative inline-flex items-center justify-center w-11 h-11 bg-zinc-800 hover:bg-zinc-700 text-zinc-400 hover:text-white rounded-xl transition-colors"
                                title="Notifications" aria-haspopup="true" :aria-expanded="open">
                            <span class="material-icons">notifications</span>
                            @php $unreadNotif = Auth::user()->unreadNotifications()->count(); @endphp
                            @if($unreadNotif > 0)
                                <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] leading-[18px] text-center notification-badge">{{ $unreadNotif }}</span>
                            @else
                                <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] leading-[18px] text-center notification-badge hidden">0</span>
                            @endif
                        </button>
                        <!-- Dropdown -->
                        <div x-show="open" x-transition.origin.top.right
                             class="absolute right-0 mt-2 w-80 bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-zinc-800 flex items-center justify-between">
                                <div class="text-sm font-semibold text-white">Notifications</div>
                                <form method="post" action="{{ route('notifications.readAll') }}">
                                    @csrf
                                    <button class="text-xs text-orange-400 hover:text-orange-300">
                                        <span class="material-icons mr-2">done_all</span>Read All
                                    </button>
                                </form>
                            </div>
                            <div class="max-h-96 overflow-y-auto divide-y divide-zinc-800 notification-dropdown-items">
                                @php $latest = Auth::user()->notifications()->latest()->take(10)->get(); @endphp
                                @forelse($latest as $n)
                                    <a href="{{ route('notifications.go', $n->id) }}" class="block px-4 py-3 hover:bg-zinc-800/50">
                                        <div class="flex items-start gap-3">
                                            <div class="w-2 h-2 rounded-full mt-1.5 {{ $n->read_at ? 'bg-zinc-700' : 'bg-rose-500' }}"></div>
                                            <div class="flex-1">
                                                <div class="text-sm text-white font-medium">{{ data_get($n->data, 'message', $n->type) }}</div>
                                                <div class="text-xs text-zinc-500 mt-1">{{ $n->created_at->diffForHumans() }}</div>
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-sm text-zinc-400 text-center no-notifications">No notifications yet</div>
                                @endforelse
                            </div>
                            <div class="p-2 text-center border-t border-zinc-800">
                                <a href="{{ route('notifications.index') }}" class="text-orange-400 text-sm hover:text-orange-300">View all</a>
                            </div>
                        </div>
                    </div>

                    <!-- Messages Dropdown -->
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open=false" @click.outside="open=false">
                        <button @click="open = !open" type="button"
                                class="relative inline-flex items-center justify-center w-11 h-11 bg-zinc-800 hover:bg-zinc-700 text-zinc-400 hover:text-white rounded-xl transition-colors"
                                title="Messages" aria-haspopup="true" :aria-expanded="open">
                            <span class="material-icons">mail</span>
                            @php
                                $unreadMsg = Auth::user()->conversations()->where(function($q){
                                    $q->whereNull('conversation_participants.last_read_at')
                                      ->orWhereColumn('conversation_participants.last_read_at', '<', 'conversations.last_message_at');
                                })->count();
                            @endphp
                            @if($unreadMsg > 0)
                                <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-orange-600 text-white text-[10px] leading-[18px] text-center">{{ $unreadMsg }}</span>
                            @endif
                        </button>
                        <div x-show="open" x-transition.origin.top.right
                             class="absolute right-0 mt-2 w-96 bg-zinc-900 border border-zinc-800 rounded-xl shadow-2xl overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-zinc-800 flex items-center justify-between">
                                <div class="text-sm font-semibold text-white">Messages</div>
                                <a href="{{ route('conversations.index') }}" class="text-xs text-orange-400 hover:text-orange-300">View all</a>
                            </div>
                            <div class="max-h-96 overflow-y-auto divide-y divide-zinc-800">
                                @php
                                    $latestConvos = Auth::user()->conversations()
                                        ->with(['latestMessage.user','participants'])
                                        ->orderBy('last_message_at','desc')
                                        ->take(10)->get();
                                @endphp
                                @forelse($latestConvos as $c)
                                    @php
                                        $pivotSelf = $c->participants->firstWhere('id', Auth::id());
                                        $unread = !$pivotSelf || is_null($pivotSelf->pivot->last_read_at) || ($pivotSelf->pivot->last_read_at < $c->last_message_at);
                                        $other = $c->participants->firstWhere('id', '!=', Auth::id());
                                        $lm = $c->latestMessage;
                                    @endphp
                                    <a href="{{ route('conversations.show', $c) }}" class="block px-4 py-3 hover:bg-zinc-800/50">
                                        <div class="flex items-start gap-3">
                                            <img src="{{ $other?->avatar_url ?? asset('images/avatar-default.png') }}" class="w-8 h-8 rounded border border-zinc-700" alt="avatar">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <div class="text-sm text-white truncate max-w-[14rem]">{{ $c->subject ?? ($other?->name ?? 'Conversation') }}</div>
                                                    <div class="text-[11px] text-zinc-400 ml-auto whitespace-nowrap">{{ $c->last_message_at?->diffForHumans() }}</div>
                                                </div>
                                                <div class="text-[12px] text-zinc-400 truncate">{{ Str::limit(strip_tags(app(\App\Services\BbcodeService::class)->parse($lm?->content ?? '')), 100) }}</div>
                                            </div>
                                            <div class="w-2 h-2 rounded-full mt-1.5 {{ $unread ? 'bg-orange-500' : 'bg-zinc-700' }}"></div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-sm text-zinc-400 text-center">No messages yet</div>
                                @endforelse
                            </div>
                            <div class="p-2 text-center border-t border-zinc-800">
                                <a href="{{ route('conversations.create') }}" class="text-orange-400 text-sm hover:text-orange-300">New message</a>
                            </div>
                        </div>
                    </div>

                    <!-- User Dropdown -->
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-4 py-3 border border-transparent text-base leading-4 font-bold rounded-xl text-zinc-300 bg-zinc-800 hover:text-white hover:bg-zinc-700 focus:outline-none transition-colors ">
                                <div>{{ Auth::user()->name }}</div>
                                <div class="ms-2">
                                    <svg class="fill-current h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.public', ['username' => Auth::user()->name])">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Settings') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('following.index')">
                                Following
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('subscriptions.my')" class="flex items-center">
                                <span class="material-icons mr-2 text-sm text-amber-500">diamond</span>{{ __('My Subscription') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @endauth
                
                @guest
                    <div class="flex items-center gap-6">
                        <a href="{{ route('login') }}" class="text-zinc-400 hover:text-white transition-colors text-base font-medium">
                            {{ __('Log in') }}
                        </a>
                        <a href="{{ route('register') }}" class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-3 rounded-xl font-bold shadow-lg transition-colors">
                            {{ __('Register') }}
                        </a>
                </div>
                @endguest
            </div>

            <!-- Mobile Hamburger Menu Button -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-3 rounded-xl text-zinc-400 hover:text-white hover:bg-zinc-800 focus:outline-none transition-colors">
                    <svg class="h-7 w-7" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Backdrop -->
 

    <!-- Mobile Navigation Menu -->
    <div 
        x-show="open" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform -translate-y-10"
        x-transition:enter-end="opacity-100 transform translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform translate-y-0"
        x-transition:leave-end="opacity-0 transform -translate-y-10"
        class="fixed top-20 left-0 right-0 bottom-0 bg-zinc-900/95 border-t border-zinc-700 backdrop-blur-sm overflow-y-auto overscroll-contain z-50 sm:hidden"
        style="height: calc(100vh - 5rem);"
    >
        <div class="px-4 py-6 space-y-1 pb-32 backdrop-blur-sm  ">
            <!-- Main Navigation -->
            <div class="space-y-1 mb-6 pr-1">
                <div class="text-xs font-semibold text-zinc-400 uppercase tracking-wider px-3 py-2">Navigation</div>
                
                <!-- Community Section (Mobile) -->
                <div x-data="{ mobileCommunityOpen: false }">
                    <button @click="mobileCommunityOpen = !mobileCommunityOpen" type="button" class="w-full flex items-center px-3 py-3 text-left rounded-xl text-white hover:bg-zinc-800/60 transition-colors">
                        <span class="material-icons mr-3 text-lg w-5 text-orange-400">forum</span>
                        <span>Community</span>
                        <span class="material-icons ml-auto transition-transform duration-200" :class="{ 'rotate-90': mobileCommunityOpen }">chevron_right</span>
                    </button>
                    <div x-show="mobileCommunityOpen" x-transition class="ml-8 border-l border-zinc-700 pl-3 py-2">
                        <x-responsive-nav-link :href="route('forums.index')" :active="request()->routeIs('forums.*')" class="flex items-center px-3 py-2 rounded-xl">
                            <span class="material-icons mr-2 text-sm w-4 text-orange-400">forum</span>{{ __('Forums') }}
                        </x-responsive-nav-link>
                        @if(Route::has('members.index'))
                        <x-responsive-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')" class="flex items-center px-3 py-2 rounded-xl">
                            <span class="material-icons mr-2 text-sm w-4 text-orange-400">group</span>{{ __('Members') }}
                        </x-responsive-nav-link>
                        @endif
                        @if(Route::has('search.index'))
                        <x-responsive-nav-link :href="route('search.index')" :active="request()->routeIs('search.*')" class="flex items-center px-3 py-2 rounded-xl">
                            <span class="material-icons mr-2 text-sm w-4 text-orange-400">search</span>{{ __('Search') }}
                        </x-responsive-nav-link>
                        @endif
                    </div>
                </div>

                <!-- Servers -->
                <x-responsive-nav-link :href="route('servers.index')" :active="request()->routeIs('servers.*')" class="flex items-center px-3 py-3 rounded-xl">
                    <span class="material-icons mr-3 text-lg w-5">dns</span>{{ __('Servers') }}
                </x-responsive-nav-link>

                <!-- Dashboard (Auth Only) -->
                
            </div>

            @auth
                <!-- User Premium Section (Mobile) -->
                <div class="space-y-1 mb-6">
                    <div class="text-xs font-semibold text-zinc-400 uppercase tracking-wider px-3 py-2">Premium</div>
                    <x-responsive-nav-link :href="route('subscriptions.plans')" :active="request()->routeIs('subscriptions.plans')" class="flex items-center px-3 py-3 rounded-xl">
                        <span class="material-icons mr-3 text-lg w-5 text-orange-400">workspace_premium</span>{{ __('Premium Plans') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('subscriptions.my')" :active="request()->routeIs('subscriptions.my')" class="flex items-center px-3 py-3 rounded-xl">
                        <span class="material-icons mr-3 text-lg w-5 text-orange-400">card_membership</span>{{ __('My Subscriptions') }}
                    </x-responsive-nav-link>
                </div>

                @role('Admin')
                    <!-- Admin Navigation -->
                    <div class="space-y-1 mb-6">
                        <div class="text-xs font-semibold text-zinc-400 uppercase tracking-wider px-3 py-2">Administration</div>
                        <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5 text-orange-400">dashboard</span>{{ __('Dashboard') }}
                        </x-responsive-nav-link>

                        <!-- Users Section (Mobile) -->
                        <div x-data="{ mobileUsersOpen: false }">
                            <button @click="mobileUsersOpen = !mobileUsersOpen" type="button" class="w-full flex items-center px-3 py-3 text-left rounded-xl text-white hover:bg-zinc-800/60 transition-colors">
                                <span class="material-icons mr-3 text-lg w-5 text-orange-400">group</span>
                                <span>Users</span>
                                <span class="material-icons ml-auto transition-transform duration-200" :class="{ 'rotate-90': mobileUsersOpen }">chevron_right</span>
                            </button>
                            <div x-show="mobileUsersOpen" x-transition class="ml-8 border-l border-zinc-700 pl-3 py-2">
                                <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">people</span>{{ __('Manage Users') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.groups.index')" :active="request()->routeIs('admin.groups.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">badge</span>{{ __('User Groups') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.levels.index')" :active="request()->routeIs('admin.levels.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">trending_up</span>{{ __('User Levels') }}
                                </x-responsive-nav-link>
                            </div>
                        </div>

                        <!-- Content Section (Mobile) -->
                        <div x-data="{ mobileContentOpen: false }">
                            <button @click="mobileContentOpen = !mobileContentOpen" type="button" class="w-full flex items-center px-3 py-3 text-left rounded-xl text-white hover:bg-zinc-800/60 transition-colors">
                                <span class="material-icons mr-3 text-lg w-5 text-orange-400">article</span>
                                <span>Content</span>
                                <span class="material-icons ml-auto transition-transform duration-200" :class="{ 'rotate-90': mobileContentOpen }">chevron_right</span>
                            </button>
                            <div x-show="mobileContentOpen" x-transition class="ml-8 border-l border-zinc-700 pl-3 py-2">
                                <x-responsive-nav-link :href="route('admin.forums.index')" :active="request()->routeIs('admin.forums.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">account_tree</span>{{ __('Forums') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.topics')" :active="request()->routeIs('admin.topics')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">format_list_bulleted</span>{{ __('Topics') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.posts')" :active="request()->routeIs('admin.posts')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">reply</span>{{ __('Posts') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.sidebar.index')" :active="request()->routeIs('admin.sidebar.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">view_column</span>{{ __('Sidebar Manager') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.cosmetics.index')" :active="request()->routeIs('admin.cosmetics.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">palette</span>{{ __('Customizations') }}
                                </x-responsive-nav-link>
                            </div>
                        </div>

                        <!-- Servers -->
                        <x-responsive-nav-link :href="route('admin.servers.index')" :active="request()->routeIs('admin.servers.*')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5 text-orange-400">dns</span>{{ __('Servers') }}
                        </x-responsive-nav-link>

                        <!-- Achievements -->
                        <x-responsive-nav-link :href="route('admin.achievements.index')" :active="request()->routeIs('admin.achievements.*')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5 text-orange-400">emoji_events</span>{{ __('Achievements') }}
                        </x-responsive-nav-link>

                        <!-- Chat (Mobile) -->
                        <div x-data="{ mobileChatOpen: false }">
                            <button @click="mobileChatOpen = !mobileChatOpen" type="button" class="w-full flex items-center px-3 py-3 text-left rounded-xl text-white hover:bg-zinc-800/60 transition-colors">
                                <span class="material-icons mr-3 text-lg w-5 text-orange-400">chat_bubble</span>
                                <span>Chat</span>
                                <span class="material-icons ml-auto transition-transform duration-200" :class="{ 'rotate-90': mobileChatOpen }">chevron_right</span>
                            </button>
                            <div x-show="mobileChatOpen" x-transition class="ml-8 border-l border-zinc-700 pl-3 py-2">
                                <x-responsive-nav-link :href="route('admin.chat.rooms.index')" :active="request()->routeIs('admin.chat.rooms.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">meeting_room</span>{{ __('Chat Rooms') }}
                                </x-responsive-nav-link>
                            </div>
                        </div>

                        <!-- Badges -->
                        <x-responsive-nav-link :href="route('admin.badges.index')" :active="request()->routeIs('admin.badges.*')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5 text-orange-400">workspace_premium</span>{{ __('Badges') }}
                        </x-responsive-nav-link>
                        
                        <!-- Premium/Subscriptions Section (Mobile) -->
                        <div x-data="{ mobileSubscriptionsOpen: false }">
                            <button @click="mobileSubscriptionsOpen = !mobileSubscriptionsOpen" type="button" class="w-full flex items-center px-3 py-3 text-left rounded-xl text-white hover:bg-zinc-800/60 transition-colors">
                                <span class="material-icons mr-3 text-lg w-5 text-orange-400">card_membership</span>
                                <span>Premium</span>
                                <span class="material-icons ml-auto transition-transform duration-200" :class="{ 'rotate-90': mobileSubscriptionsOpen }">chevron_right</span>
                            </button>
                            <div x-show="mobileSubscriptionsOpen" x-transition class="ml-8 border-l border-zinc-700 pl-3 py-2">
                                <x-responsive-nav-link :href="route('admin.subscriptions.index')" :active="request()->routeIs('admin.subscriptions.index')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">list</span>{{ __('Plans') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.subscriptions.active')" :active="request()->routeIs('admin.subscriptions.active')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">group</span>{{ __('Active Subscriptions') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.subscriptions.transactions')" :active="request()->routeIs('admin.subscriptions.transactions')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">receipt</span>{{ __('Transactions') }}
                                </x-responsive-nav-link>
                            </div>
                        </div>

                        <!-- System Section (Mobile) -->
                        <div x-data="{ mobileSystemOpen: false }">
                            <button @click="mobileSystemOpen = !mobileSystemOpen" type="button" class="w-full flex items-center px-3 py-3 text-left rounded-xl text-white hover:bg-zinc-800/60 transition-colors">
                                <span class="material-icons mr-3 text-lg w-5 text-orange-400">admin_panel_settings</span>
                                <span>System</span>
                                <span class="material-icons ml-auto transition-transform duration-200" :class="{ 'rotate-90': mobileSystemOpen }">chevron_right</span>
                            </button>
                            <div x-show="mobileSystemOpen" x-transition class="ml-8 border-l border-zinc-700 pl-3 py-2">
                                <x-responsive-nav-link :href="route('admin.system.settings')" :active="request()->routeIs('admin.system.settings')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">settings</span>{{ __('Settings') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.url-shortener.index')" :active="request()->routeIs('admin.url-shortener.*')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">link</span>{{ __('URL Shortener') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.system.logs')" :active="request()->routeIs('admin.system.logs')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">history</span>{{ __('Audit Logs') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('admin.system.mail-logs')" :active="request()->routeIs('admin.system.mail-logs')" class="flex items-center px-3 py-2 rounded-xl">
                                    <span class="material-icons mr-2 text-sm w-4 text-orange-400">mail_outline</span>{{ __('Mail Logs') }}
                                </x-responsive-nav-link>
                            </div>
                        </div>

                        @if (Route::has('appeals.admin.index'))
                        <x-responsive-nav-link :href="route('appeals.admin.index')" :active="request()->routeIs('appeals.admin.*')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5 text-orange-400">gavel</span>{{ __('Appeals') }}
                        </x-responsive-nav-link>
                        @endif
                        <x-responsive-nav-link :href="route('admin.modules.index')" :active="request()->routeIs('admin.modules.*')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5 text-orange-400">extension</span>{{ __('Modules') }}
                        </x-responsive-nav-link>
                    </div>
                @endrole
            @endauth
        
            <!-- Auth Options -->
            @auth
                <div class="pt-6 pb-2 border-t border-zinc-700 px-4 py-6 space-y-1">
                    <div class="px-3 mb-4">
                        <div class="font-bold text-lg text-zinc-200">{{ Auth::user()->name }}</div>
                        <div class="font-medium text-base text-zinc-400">{{ Auth::user()->email }}</div>
                    </div>
                    @if(Route::has('dashboard'))
                    <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="flex items-center px-3 py-3 rounded-xl">
                        <span class="material-icons mr-3 text-lg w-5">space_dashboard</span>{{ __('Dashboard') }}
                    </x-responsive-nav-link>
                    @endif
                    
                    <div class="space-y-2">
                        <x-responsive-nav-link :href="route('profile.edit')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5">settings</span>{{ __('Settings') }}
                        </x-responsive-nav-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-responsive-nav-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();"
                                    class="flex items-center px-3 py-3 rounded-xl text-red-400 hover:text-red-300 hover:bg-red-500/10">
                                <span class="material-icons mr-3 text-lg w-5">logout</span>{{ __('Log Out') }}
                            </x-responsive-nav-link>
                        </form>
                    </div>
                </div>
            @endauth
            
            @guest
                <div class="pt-6 pb-2 border-t border-zinc-700 px-4 py-6 space-y-1">
                    <div class="space-y-2">
                        <x-responsive-nav-link :href="route('login')" class="flex items-center px-3 py-3 rounded-xl">
                            <span class="material-icons mr-3 text-lg w-5">login</span> {{ __('Log in') }}
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('register')"  class="flex items-center px-3 py-3 rounded-xl">
                           <span class="material-icons mr-3 text-lg w-5">person_add</span>  {{ __('Register') }}
                        </x-responsive-nav-link>
                    </div>
                </div>
            @endguest
        </div>
    </div>
</nav>
