<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('product.community.name'))</title>
        <meta name="description" content="@yield('description', config('product.community.name') . ' community')">
        
        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="@yield('og_type', 'website')">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="@yield('title', config('product.community.name'))">
        <meta property="og:description" content="@yield('description', config('product.community.name') . ' community')">
        <meta property="og:image" content="@yield('og_image', asset('images/elitegames-social-card.jpg'))">
        <meta property="og:site_name" content="{{ config('product.community.name') }}">
        
        <!-- Twitter -->
        <meta property="twitter:card" content="@yield('twitter_card', 'summary_large_image')">
        <meta property="twitter:url" content="{{ url()->current() }}">
        <meta property="twitter:title" content="@yield('title', config('product.community.name'))">
        <meta property="twitter:description" content="@yield('description', config('product.community.name') . ' community')">
        <meta property="twitter:image" content="@yield('twitter_image', asset('images/elitegames-social-card.jpg'))">
        
        <!-- PWA Meta Tags -->
        <meta name="theme-color" content="#10b981">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="{{ config('product.community.name') }}">
        <link rel="manifest" href="/manifest.json">
        <link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">

        <!-- Brand Fonts -->
        <!-- Optimized font loading with preload and display=swap -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        
        <!-- Critical fonts loaded with high priority -->
        <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:ital,wght@0,400;0,500;0,600;0,700&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:ital,wght@0,400;0,500;0,600;0,700&display=swap" rel="stylesheet"></noscript>
        
        <!-- Non-critical fonts loaded asynchronously -->
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/icon?family=Material+Icons&display=swap" rel="stylesheet"></noscript>
        
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined&display=swap" rel="stylesheet"></noscript>
        
        <style>
            /* Material Icons styles */
            .material-icons {
                font-size: 1.25rem; /* 20px */
                line-height: 1;
                vertical-align: middle;
            }
            .material-icons.md-18 { font-size: 18px; }
            .material-icons.md-24 { font-size: 24px; }
            .material-icons.md-36 { font-size: 36px; }
            .material-icons.md-48 { font-size: 48px; }
          
        </style>

        <link rel="canonical" href="{{ url()->current() }}">
        @yield('meta')
        
        <!-- JSON-LD Structured Data -->
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "Organization",
            "name": @json(config('product.community.name')),
            "url": "{{ config('app.url') }}"
        }
        </script>
        
        @hasSection('structured_data')
            @yield('structured_data')
        @endif

        <!-- Assets: use Vite if built, otherwise fall back to CDNs -->
        <!-- Critical CSS to prevent flash of unstyled content -->
        <style>
            /* Base styles to prevent white flash */
            html, body {
                background-color: #09090b; /* zinc-950 */
                color: #fafafa; /* text color */
                font-family: 'Chakra Petch', system-ui, -apple-system, sans-serif;
            }
            
            /* Critical styles for conversation layout */
            .bg-zinc-900\/50 {
                background-color: rgba(24, 24, 27, 0.5);
            }
            
            .border-zinc-800 {
                border-color: rgb(39, 39, 42);
            }
            
            .bg-zinc-950 {
                background-color: rgb(9, 9, 11);
            }
            
            /* Common layout styles */
            .min-h-screen {
                min-height: 100vh;
            }
            
            .rounded-2xl {
                border-radius: 1rem;
            }
            
            .max-w-5xl {
                max-width: 64rem;
            }
            
            .mx-auto {
                margin-left: auto;
                margin-right: auto;
            }
        </style>

        <!-- Local Assets Only - No CDN Tailwind -->
        @php $viteManifest = public_path('build/manifest.json'); @endphp
        @if (file_exists($viteManifest))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <!-- Use local compiled CSS only -->
            <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        @endif

        <!-- SPA Router Styles -->
        <link rel="stylesheet" href="{{ asset('css/spa-router.css') }}">


        
        <!-- Load Toastr early to prevent undefined errors -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
        <script>
            // Configure toastr options
            toastr.options = {
                "closeButton": true,
                "debug": false,
                "newestOnTop": false,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "preventDuplicates": false,
                "onclick": null,
                "showDuration": "300",
                "hideDuration": "1000",
                "timeOut": "5000",
                "extendedTimeOut": "1000",
                "showEasing": "swing",
                "hideEasing": "linear",
                "showMethod": "fadeIn",
                "hideMethod": "fadeOut"
            };
        </script>
        
        <!-- Alpine.js Styles and Config -->
        <style>
            [x-cloak] { display: none !important; }
            /* Font loading optimization */
            @supports (font-display: swap) {
                @font-face {
                    font-family: 'GothamPro';
                    font-display: swap;
                }
            }
        </style>
 
<style>
/* Font Families */
.font-brshape { font-family: 'Manrope Variable', 'Chakra Petch', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }
.font-chakra { font-family: 'Chakra Petch', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }

/* Dark theme base (scoped to .theme-dark) */
body.theme-dark { 
  background-color: #181411; 
  color: #e7efe9; 
  font-family: 'Manrope Variable', 'Chakra Petch', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
}

/* Surfaces mai închise */
body.theme-dark .bg-zinc-950 { background-color: #181411 !important; }
body.theme-dark .bg-zinc-900 { background-color: #1c1917 !important; }
body.theme-dark .bg-zinc-900\/95 { background-color: rgba(28,25,23,0.95) !important; }
body.theme-dark .bg-zinc-900\/50 { background-color: rgba(28,25,23,0.5) !important; }
body.theme-dark .bg-zinc-800 { background-color: #292524 !important; }
body.theme-dark .bg-zinc-800\/50 { background-color: rgba(41,37,36,0.5) !important; }
body.theme-dark .bg-zinc-800\/30 { background-color: rgba(41,37,36,0.3) !important; }

/* Borders: brown-zinc foarte discret */
body.theme-dark .border-zinc-800,
body.theme-dark .border-zinc-700 { border-color: #44403c !important; }
body.theme-dark .border-zinc-800\/50 { border-color: rgba(68,64,60,0.5) !important; }
body.theme-dark .divide-zinc-800 { border-color: #44403c !important; }

/* Text: contraste sigure pe dark */
body.theme-dark .text-zinc-100,
body.theme-dark .text-white { color: #f5f5f4 !important; }
body.theme-dark .text-zinc-400 { color: #a8a29e !important; }
body.theme-dark .text-zinc-500 { color: #78716c !important; }

/* Hover in-family */
body.theme-dark .hover\:bg-zinc-800:hover { background-color: #292524 !important; }

/* Gradient subtil */
.hero-gradient { background: linear-gradient(to bottom, #181411, #1c1917) !important; }

/* Accent orange temperat */
:root{
  --accent: #f97316;       /* primary orange */
  --accent-600: #ea580c;   /* hover */
  --accent-700: #c2410c;   /* active/focus ring */
}

/* Utilitare accent */
.text-accent { color: var(--accent) !important; }
.bg-accent { background-color: var(--accent) !important; }
.border-accent { border-color: var(--accent) !important; }
.hover\:bg-accent-600:hover { background-color: var(--accent-600) !important; }
.focus\:ring-accent:focus { box-shadow: 0 0 0 3px color-mix(in oklab, var(--accent) 35%, transparent); }

/* Overlay grilă — portocaliu foarte subtil, mai întunecat */
body.theme-dark:before {
  --size: 40px;
  --line-color: hsl(25deg 95% 53% / 20%);
  content: "";
  background: linear-gradient(90deg, var(--line-color) 1px, transparent 1px var(--size)) 0 100% / var(--size) var(--size),
              linear-gradient(var(--line-color) 1px, transparent 1px var(--size)) 100% 0 / var(--size) var(--size);
  pointer-events: none;
  z-index: 0;
  width: 100vw;
  height: 100dvh;
  position: fixed;
  top: 0;
  right: 0;
  -webkit-mask: linear-gradient(135deg, #0000 70%, #fff);
  mask: linear-gradient(135deg, #0000 70%, #fff);
  animation: pulseGrid 4s ease-in-out 1s infinite;
  will-change: opacity;
}

@keyframes pulsateGradient {
  0% {
    background-position: 0% 100%, 100% 0;
    opacity: 0.5;
  }
  50% {
    background-position: 50% 50%, 50% 50%;
    opacity: 1;
  }
  100% {
    background-position: 100% 0, 0% 100%;
    opacity: 0.5;
  }
}

body.theme-dark::after {
  --size: 40px;
  --line-color: hsl(25deg 95% 53% / 20%);
  content: "";
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100dvh;
  z-index: 0;
  pointer-events: none;

  background-image:
    linear-gradient(90deg, hsl(25deg 95% 53% / 20%) 1px, transparent 1px),
    linear-gradient(hsl(25deg 95% 53% / 20%) 1px, transparent 1px);
  background-size: var(--size) var(--size);
  background-position: 17px 50%, 50% 19px;

  -webkit-mask: linear-gradient(-30deg, #0000 70%, #fff);
  mask: linear-gradient(-30deg, #0000 70%, #fff);

  animation: pulseGrid 4s ease-in-out 2s infinite;
  will-change: opacity;
}

main {  position: relative; z-index: 1;}
@keyframes pulseGrid {
  0%, 100% {
    opacity: 0.3;
  }
  50% {
    opacity: 0.8;
  }
}
/* quick fix */
div.min-h-screen.bg-zinc-950, main.min-h-screen.bg-zinc-950 {
    background: unset !important;
}
div {
}
  </style>




    </head>
    @php $themePref = auth()->check() ? (auth()->user()->theme_preference ?? 'dark') : 'dark'; @endphp
    <body class="font-brshape antialiased ec-scrollbar {{ $themePref === 'light' ? 'theme-light' : 'theme-dark' }}  text-base leading-relaxed antialiased selection:bg-orange-600 selection:text-white">
<div
    class="pointer-events-none absolute inset-0 z-[0]
           bg-[url('/images/cover-elite.webp')] bg-center bg-cover bg-no-repeat
           opacity-45 z-[0]
           mix-blend-luminosity">
           <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-[#181411]"></div>
  </div>
        <!-- Preloader -->
        <div id="preloader" class="fixed inset-0 bg-zinc-950 z-50 flex items-center justify-center z-[999999999]">
            <div class="text-center">
                <!-- Simple logo with fade-in animation -->
                <div class="animate-pulse">
                    <x-application-logo class="h-20 w-32 mx-auto opacity-90" />
                </div>
            </div>
        </div>
        <script>window.addEventListener('load', ()=>{ document.getElementById('preloader')?.remove(); });</script>

        <div class="min-h-screen ">
            @include('layouts.navigation')




            @if(session()->has('sourcebans.ban_notice'))
                @php $ban = session('sourcebans.ban_notice'); @endphp
                <div class="bg-rose-600/10 border-b border-rose-700/40">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-start md:items-center justify-between gap-4">
                        <div class="text-sm text-rose-300">
                            <strong class="text-rose-400">You are currently banned on our servers.</strong>
                            Reason: <span class="text-white">{{ $ban['reason'] ?? 'N/A' }}</span>
                            @if(($ban['ends'] ?? 0) === 0)
                                &middot; <span class="text-rose-400">Permanent</span>
                            @else
                                &middot; Expires: <span class="text-white">{{ \Carbon\Carbon::createFromTimestamp($ban['ends'])->diffForHumans() }}</span>
                            @endif
                        </div>
                        <a href="{{ route('appeals.create', ['bid' => $ban['bid'] ?? null]) }}" class="shrink-0 inline-flex items-center px-3 py-1.5 rounded bg-rose-600 text-white text-sm hover:bg-rose-500">Appeal Ban</a>
                    </div>
                </div>
            @endif
            @auth
            @if(Auth::user()->is_site_banned)
                <div class="bg-amber-500/10 border-b border-amber-600/40">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-start md:items-center justify-between gap-4">
                        <div class="text-sm text-amber-300">
                            <strong class="text-amber-400">Your community account is currently banned.</strong>
                            Reason: <span class="text-white">{{ Auth::user()->site_ban_reason ?? 'N/A' }}</span>
                            @if(Auth::user()->site_banned_until)
                                &middot; Expires: <span class="text-white">{{ Auth::user()->site_banned_until->diffForHumans() }}</span>
                            @else
                                &middot; <span class="text-amber-400">Until further notice</span>
                            @endif
                        </div>
                        <a href="{{ route('appeals.create') }}" class="shrink-0 inline-flex items-center px-3 py-1.5 rounded bg-amber-600 text-white text-sm hover:bg-amber-500">Submit Appeal</a>
                    </div>
                </div>
            @endif
            @endauth


            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-zinc-900 border-b border-zinc-800">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main class="text-zinc-100">
                @isset($breadcrumbs)
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                        <x-breadcrumbs :items="$breadcrumbs" :json-ld="true" />
                    </div>
                @endisset
                
                @if (session('status'))
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                        <div class="p-4 bg-orange-500/15 border border-orange-500/30 text-orange-300 rounded-xl flex items-start">
                            <span class="material-icons mr-2">check_circle</span>
                            <span>{{ session('status') }}</span>
                        </div>
                    </div>
                @endif

                @if (isset($errors) && $errors->any())
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                        <div class="p-4 bg-rose-500/15 border border-rose-500/30 text-rose-300 rounded-xl">
                            <div class="flex items-start">
                                <span class="material-icons mr-2">warning</span>
                                <div>
                                    <div class="font-semibold mb-1">There were some problems with your submission:</div>
                                    <ul class="list-disc list-inside text-sm space-y-1">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                
                <div id="app-content" class="container mx-auto px-4 sm:px-6 lg:px-8">
                    @hasSection('disable_sidebar')
                        <!-- Sidebar disabled for this view -->
                        @yield('content')
                        @isset($slot)
                            {{ $slot }}
                        @endisset
                    @else
                        <div class="flex flex-col lg:flex-row gap-6">
                            <div class="lg:w-full">
                                @yield('content')
                                @isset($slot)
                                    {{ $slot }}
                                @endisset
                            </div>
                        </div>
                    @endif
                </div>
            </main>

            <!-- Online Users Section -->
            <section class="relative backdrop-blur-md bg-zinc-900/50 border-t border-zinc-800 z-1">
                <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
                    <div id="activity-toggles" class="flex flex-col lg:flex-row justify-between items-start lg:items-center space-y-4 lg:space-y-0" data-minimal="false">
                        <!-- Online Users -->
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold text-white mb-3 flex items-center">
                                <div class="w-3 h-3 bg-orange-500 rounded-full mr-2 animate-pulse"></div>
                                ONLINE MEMBERS

                            </h3>
                            @php
                                $onlineUsers = App\Models\User::where('last_seen', '>=', now()->subMinutes(5))
                                    ->orderBy('last_seen', 'desc')
                                    ->take(15)
                                    ->get();
                            @endphp
                            <!-- Rich chips view -->
                            <div id="online-rich" class="flex flex-wrap items-center gap-1.5 hidden">
                                @forelse($onlineUsers as $user)
                                    <div class="flex items-center space-x-1.5 bg-zinc-800 rounded-full px-2 py-0.5 text-xs">
                                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                                             class="w-5 h-5 rounded-full">
                                        <x-user-link :user="$user" class="font-medium truncate max-w-[120px] hover:underline" />
                                        <div class="w-1.5 h-1.5 bg-orange-400 rounded-full"></div>
                                    </div>
                                @empty
                                    <p class="text-zinc-400 text-xs">No members currently online</p>
                                @endforelse
                                @if($onlineUsers->count() >= 15)
                                    <span class="text-zinc-500 text-xs">+{{ App\Models\User::where('last_seen', '>=', now()->subMinutes(5))->count() - 15 }} more</span>
                                @endif
                            </div>
                            <!-- Minimal usernames view -->
                            <div id="online-minimal" class="text-sm text-zinc-400">
                                @if($onlineUsers->isNotEmpty())
                                    @foreach($onlineUsers as $user)
                                        <x-user-link :user="$user" class="hover:underline" />@if(!$loop->last), @endif
                                    @endforeach
                                @else
                                    <span class="text-zinc-400 text-xs">No members currently online</span>
                                @endif
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="flex-1 lg:ml-8">
                            <h3 class="text-lg font-semibold text-white mb-3 flex items-center">
                                <span class="material-icons text-zinc-400 mr-2">schedule</span>
                                RECENT ACTIVITY (24h)
                            </h3>
                            @php
                                $recentUsers = App\Models\User::where('last_seen', '>=', now()->subDay())
                                    ->where('last_seen', '<', now()->subMinutes(5))
                                    ->orderBy('last_seen', 'desc')
                                    ->take(10)
                                    ->get();
                            @endphp
                            <!-- Rich chips view -->
                            <div id="recent-rich" class="flex flex-wrap items-center gap-1.5 hidden">
                                @forelse($recentUsers as $user)
                                    <div class="flex items-center space-x-1.5 bg-zinc-800/50 rounded-full px-2 py-0.5 text-xs">
                                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                                             class="w-5 h-5 rounded-full opacity-75">
                                        <x-user-link :user="$user" class="font-medium truncate max-w-[120px] hover:underline" />
                                        <div class="w-1.5 h-1.5 bg-zinc-500 rounded-full"></div>
                                    </div>
                                @empty
                                    <p class="text-zinc-500 text-xs">No recent activity</p>
                                @endforelse
                                @if($recentUsers->count() >= 10)
                                    <span class="text-zinc-600 text-xs">+{{ App\Models\User::where('last_seen', '>=', now()->subDay())->where('last_seen', '<', now()->subMinutes(5))->count() - 10 }} more</span>
                                @endif
                            </div>
                            <!-- Minimal usernames view -->
                            <div id="recent-minimal" class="text-sm text-zinc-400">
                                @if($recentUsers->isNotEmpty())
                                    @foreach($recentUsers as $user)
                                        <x-user-link :user="$user" class="hover:underline" />@if(!$loop->last), @endif
                                    @endforeach
                                @else
                                    <span class="text-zinc-500 text-xs">No recent activity</span>
                                @endif
                            </div>
                        </div>

                        <!-- Stats -->
                        <div class="flex space-x-5 text-center lg:text-left">
                            <div>
                                <div class="text-xl font-bold text-orange-400">{{ App\Models\User::where('last_seen', '>=', now()->subMinutes(5))->count() }}</div>
                                <div class="text-[11px] text-zinc-500">Online</div>
                            </div>
                            <div>
                                <div class="text-xl font-bold text-zinc-400">{{ App\Models\User::where('last_seen', '>=', now()->subDay())->count() }}</div>
                                <div class="text-[11px] text-zinc-500">Today</div>
                            </div>
                            <div>
                                <div class="text-xl font-bold text-zinc-500">{{ App\Models\User::count() }}</div>
                                <div class="text-[11px] text-zinc-500">Total</div>
                            </div>
                        </div>
                    </div>
                        <!-- Groups Legend -->
                        <div class="mt-8">
                            <x-group-legend />
                        </div>

                </div>
            </section>

            <!-- Footer -->
            <footer class="backdrop-blur-m relative bg-zinc-900 border-t border-zinc-800 z-1">
                <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                        <!-- Brand -->
                        <div class="md:col-span-2">
                            <div class="flex items-center space-x-3 mb-4">
                                <x-application-logo class="h-8 w-12" />
                                <span class="text-2xl font-bold text-white">{{ config('product.community.name') }}</span>
                            </div>
                            <p class="text-zinc-400 text-sm mb-4 max-w-md">
                                Join the ultimate gaming community. Connect with players, monitor servers, and engage in discussions across multiple gaming platforms.
                            </p>
                            <div class="flex space-x-4">
                                <a href="#" class="text-zinc-500 hover:text-orange-400 transition-colors">
                                    <i class="fab fa-discord text-xl"></i>
                                </a>
                                <a href="#" class="text-zinc-500 hover:text-orange-400 transition-colors">
                                    <i class="fab fa-steam text-xl"></i>
                                </a>
                                <a href="#" class="text-zinc-500 hover:text-orange-400 transition-colors">
                                    <i class="fab fa-twitter text-xl"></i>
                                </a>
                                <a href="#" class="text-zinc-500 hover:text-orange-400 transition-colors">
                                    <i class="fab fa-youtube text-xl"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Quick Links -->
                        <div>
                            <h3 class="text-white font-semibold mb-4">Community</h3>
                            <ul class="space-y-2 text-sm">
                                <li><a href="{{ route('servers.index') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Game Servers</a></li>
                                <li><a href="{{ route('forums.index') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Forums</a></li>
                                <li><a href="{{ route('members.index') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Members</a></li>
                                @guest
                                <li><a href="{{ route('register') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Join Community</a></li>
                                @endguest
                            </ul>
                        </div>

                        <!-- Support -->
                        <div>
                            <h3 class="text-white font-semibold mb-4">Support</h3>
                            <ul class="space-y-2 text-sm">
                                <li><a href="{{ route('support.help') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Help Center</a></li>
                                <li><a href="{{ route('support.contact') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Contact Us</a></li>
                                <li><a href="{{ route('support.rules') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Rules & Guidelines</a></li>
                                <li><a href="{{ route('privacy') }}" class="text-zinc-400 hover:text-orange-400 transition-colors">Privacy Policy</a></li>
                            </ul>
                        </div>
                    </div>

                    <!-- Bottom Bar -->
                    <div class="mt-8 pt-8 border-t border-zinc-800">
                        <div class="flex flex-col md:flex-row justify-between items-center">
                            <div class="text-zinc-400 text-sm">
                                <p>&copy; {{ date('Y') }} <span class="text-orange-400 font-bold">{{ config('product.community.name') }}</span>. All rights reserved.</p>
                            </div>
                            <div class="flex items-center space-x-6 mt-4 md:mt-0 text-sm text-orange-300 inline-flex items-center gap-1 px-3 py-1 rounded-lg text-[10px] ">
                                @if (config('product.community.show_powered_by'))
                                <span class="text-zinc-500 flex gap-2">Powered by
                                    @if (config('product.platform.url'))<a href="{{ config('product.platform.url') }}" rel="noopener" class="text-white font-bold hover:underline">{{ config('product.platform.name') }}</a>@else<span class="text-white font-bold">{{ config('product.platform.name') }}</span>@endif
                                </span>
                                @endif
                                <!-- <div class="flex items-center space-x-1">
                                    <div class="w-2 h-2 bg-orange-500 rounded-full animate-pulse"></div>
                                    <span class="text-zinc-500">All systems operational</span>
                                </div>--> 
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>

        <script>
            (function(){
                const root = document.getElementById('activity-toggles');
                const btn = document.getElementById('toggle-activity-view');
                const onlineRich = document.getElementById('online-rich');
                const onlineMin = document.getElementById('online-minimal');
                const recentRich = document.getElementById('recent-rich');
                const recentMin = document.getElementById('recent-minimal');
                function apply(){
                    const minimal = root?.getAttribute('data-minimal') === 'true';
                    if(!onlineRich||!onlineMin||!recentRich||!recentMin) return;
                    onlineRich.classList.toggle('hidden', minimal);
                    recentRich.classList.toggle('hidden', minimal);
                    onlineMin.classList.toggle('hidden', !minimal);
                    recentMin.classList.toggle('hidden', !minimal);
                }
                btn?.addEventListener('click', ()=>{
                    if(!root) return;
                    const current = root.getAttribute('data-minimal') === 'true';
                    root.setAttribute('data-minimal', current ? 'false' : 'true');
                    apply();
                });
                // initialize on load
                apply();
            })();
        </script>

        <style>
        /* Light theme (pale green / white) overrides */
        body.theme-light {
            --lt-bg:#f5faf8; --lt-surface:#edf6f2; --lt-surface-alt:#e3efe9; --lt-border:#b6d4c9; --lt-border-strong:#8ab7a7;
            --lt-text-primary:#1c2925; --lt-text-secondary:#4b675e; --lt-text-tertiary:#6e8981; --lt-accent:#14b458; --lt-accent-hover:#0f9b4c;
            background:var(--lt-bg); color:var(--lt-text-primary);
        }
        body.theme-light .bg-zinc-950,
        body.theme-light .bg-zinc-900,
        body.theme-light .bg-zinc-900\/95,
        body.theme-light .bg-zinc-900\/50 { background:var(--lt-bg)!important; }
        body.theme-light .bg-zinc-800 { background:var(--lt-surface)!important; }
        body.theme-light .bg-zinc-800\/50 { background:color-mix(in oklab,var(--lt-surface) 80%,transparent)!important; }
        body.theme-light .bg-zinc-800\/30 { background:color-mix(in oklab,var(--lt-surface) 60%,transparent)!important; }
        body.theme-light .border-zinc-800, body.theme-light .border-zinc-700 { border-color:var(--lt-border)!important; }
        body.theme-light .border-zinc-800\/50 { border-color:color-mix(in oklab,var(--lt-border) 60%,transparent)!important; }
        body.theme-light .divide-zinc-800 { border-color:var(--lt-border)!important; }
        body.theme-light .text-white, body.theme-light .text-zinc-100 { color:var(--lt-text-primary)!important; }
        body.theme-light .text-zinc-400 { color:var(--lt-text-secondary)!important; }
        body.theme-light .text-zinc-500 { color:var(--lt-text-tertiary)!important; }
        body.theme-light .hover\:bg-zinc-800:hover { background:var(--lt-surface-alt)!important; }
        body.theme-light .bg-orange-500 { background:var(--lt-accent)!important; color:#fff!important; }
        body.theme-light .hover\:bg-orange-600:hover { background:var(--lt-accent-hover)!important; }
        /* Light theme decorative grid (subtle, pale) */
        body.theme-light:before {
            --size:42px;
            --line-color: rgba(20,180,88,0.12);
            content:"";
            position:fixed; inset:0; pointer-events:none; z-index:0;
            background:
                linear-gradient(90deg,var(--line-color) 1px,transparent 1px) 0 0/var(--size) var(--size),
                linear-gradient(var(--line-color) 1px,transparent 1px) 0 0/var(--size) var(--size);
            mask:linear-gradient(160deg,#000 60%,transparent 95%);
            -webkit-mask:linear-gradient(160deg,#000 60%,transparent 95%);
            animation: ltGridPulse 6s ease-in-out infinite;
        }
        body.theme-light:after {
            --size:84px;
            --line-color: rgba(20,180,88,0.07);
            content:""; position:fixed; inset:0; pointer-events:none; z-index:0;
            background:
                linear-gradient(90deg,var(--line-color) 1px,transparent 1px) 0 0/var(--size) var(--size),
                linear-gradient(var(--line-color) 1px,transparent 1px) 0 0/var(--size) var(--size);
            mix-blend-mode: multiply;
            opacity:.7;
            animation: ltGridPulse 10s ease-in-out infinite reverse;
        }
        @keyframes ltGridPulse { 0%,100%{opacity:.35; transform:scale(1);} 50%{opacity:.7; transform:scale(1.015);} }
        body.theme-light input, body.theme-light select, body.theme-light textarea { background:var(--lt-surface); border-color:var(--lt-border); color:var(--lt-text-primary); }
        body.theme-light input:focus, body.theme-light select:focus, body.theme-light textarea:focus { border-color:var(--lt-accent); box-shadow:0 0 0 2px color-mix(in srgb,var(--lt-accent) 40%,transparent); }
        body.theme-light .ec-badge, body.theme-light .ec-pill { background:var(--lt-surface); border-color:var(--lt-border); color:var(--lt-text-secondary); }
        body.theme-light a { color:var(--lt-accent-hover); }
        body.theme-light a:hover { color:var(--lt-accent); }
        body.theme-light .bg-blue-500\/10 { background:#cde7ff!important; }
        body.theme-light .border-blue-500\/20 { border-color:#9ecdfc!important; }
        body.theme-light pre, body.theme-light code { background:var(--lt-surface-alt); color:#16442f; }
        </style>

        <!-- Mentions Autocomplete Script -->
        @include('components.mentions.script')

        <!-- Real-time notifications setup -->
        @auth
        <script>
            window.userId = {{ auth()->id() }};
        </script>
        
        <!-- PWA Service Worker Registration -->
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function() {
                    navigator.serviceWorker.register('/service-worker.js')
                        .then(function(registration) {
                            console.log('ServiceWorker registration successful with scope: ', registration.scope);
                            
                            // Request notification permission when user is logged in
                            if (Notification.permission !== 'granted' && Notification.permission !== 'denied') {
                                Notification.requestPermission().then(function(permission) {
                                    if (permission === 'granted') {
                                        console.log('Notification permission granted.');
                                        // Could subscribe to push notifications here
                                    }
                                });
                            }
                        })
                        .catch(function(error) {
                            console.log('ServiceWorker registration failed: ', error);
                        });
                });
            }
        </script>
        <script src="{{ asset('js/notifications-live.js') }}"></script>
        @endauth

        @auth
        <!-- Advanced Activity Tracking - TEMPORARILY DISABLED FOR PERFORMANCE -->
        <meta name="user-authenticated" content="true">
        {{-- <script src="{{ asset('js/advanced-activity-tracker.js') }}"></script> --}}
        @endauth

        <!-- Post Anchor Handler (Minimal, Safe) -->
        <link rel="stylesheet" href="{{ asset('css/post-anchor-highlight.css') }}">
        <script src="{{ asset('js/post-anchor-handler.js') }}"></script>

        <!-- Custom Context Menu -->
        <div x-data="contextMenu" 
             x-show="show" 
             x-cloak
             x-ref="menu"
             :style="'position: fixed; left: ' + x + 'px; top: ' + y + 'px; z-index: 999999;'"
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="fixed bg-zinc-900/95 backdrop-blur-sm border border-zinc-700 rounded-lg shadow-2xl py-1 min-w-[200px] z-[999999]"
             @click.stop>
            
            <template x-for="(item, index) in menuItems" :key="index">
                <div>
                    <div x-show="item.type === 'separator'" class="border-t border-zinc-700 my-1"></div>
                    
                    <div x-show="item.type !== 'separator'" 
                         class="flex items-center gap-3 px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-800 transition-colors cursor-pointer"
                         :class="{ 'text-zinc-500 cursor-not-allowed opacity-50': item.disabled, 'text-red-400': item.className === 'text-red-400' }"
                         @click="executeAction(item)">
                        <span class="material-icons text-orange-400 text-base w-5 flex-shrink-0" x-text="item.icon || 'more_horiz'"></span>
                        <span x-text="item.label"></span>
                        <span x-show="item.shortcut" class="text-xs text-zinc-400 ml-auto" x-text="item.shortcut"></span>
                    </div>
                </div>
            </template>
        </div>

        <!-- Scripts Stack -->
        @stack('scripts')
        
        <!-- Context Menu Data -->
        <script>
            window.Laravel = window.Laravel || {};
            window.Laravel.user = {!! auth()->check() ? json_encode(['id' => auth()->id(), 'roles' => auth()->user()->roles->pluck('name')]) : 'null' !!};
        </script>
    </body>
</html>
