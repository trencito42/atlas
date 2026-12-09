@php
    /** @var \App\Platform\Themes\ThemeManager $themes */
    $themes = app(\App\Platform\Themes\ThemeManager::class);
    $theme = $themes->resolve();
    $themeVariant = $themes->variant($theme, auth()->user());
    $themePreview = session(\App\Platform\Themes\ThemeManager::PREVIEW_SESSION_KEY);
    $siteName = config('product.community.name');
    $siteDescription = $community->get('community.description') ?: ($community->tagline() ?: $siteName);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme->id }}" data-variant="{{ $themeVariant }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', $siteName)</title>
        <meta name="description" content="@yield('description', $siteDescription)">

        <meta property="og:type" content="@yield('og_type', 'website')">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="@yield('title', $siteName)">
        <meta property="og:description" content="@yield('description', $siteDescription)">
        <meta property="og:image" content="@yield('og_image', $community->socialImageUrl() ?? '')">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta name="twitter:card" content="@yield('twitter_card', 'summary_large_image')">
        <meta name="twitter:title" content="@yield('title', $siteName)">
        <meta name="twitter:description" content="@yield('description', $siteDescription)">
        <meta name="twitter:image" content="@yield('twitter_image', $community->socialImageUrl() ?? '')">

        <meta name="theme-color" content="{{ $themes->metaColor($theme, $themeVariant) }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="{{ $siteName }}">
        <link rel="icon" href="{{ $community->faviconUrl() }}">
        <link rel="manifest" href="{{ route('pwa.manifest') }}">
        <link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
        <link rel="canonical" href="{{ url()->current() }}">
        @yield('meta')

        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@type": "Organization",
            "name": @json($siteName),
            "url": @json(config('app.url'))
        }
        </script>
        @hasSection('structured_data')
            @yield('structured_data')
        @endif

        {{-- Active theme tokens (validated by ThemeManager, so safe to inline). --}}
        <style id="theme-tokens">{!! $themes->css($theme, $themeVariant) !!}</style>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="{{ asset('css/post-anchor-highlight.css') }}">
        @stack('styles')
    </head>
    <body class="min-h-screen bg-canvas text-base leading-relaxed text-ink ec-scrollbar">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[1001] ec-btn ec-btn-md ec-btn-primary">Skip to content</a>

        @if ($themePreview && $themes->canPreview(auth()->user()))
            <div class="t-preview-bar" role="status">
                <span>Previewing the <strong>{{ $theme->name }}</strong> theme. Only you can see this.</span>
                <form method="POST" action="{{ route('admin.appearance.themes.activate', $theme->id) }}" data-confirm="Make {{ $theme->name }} the theme for everyone?">@csrf
                    <button class="rounded-md bg-ink px-2.5 py-1 font-semibold text-canvas">Apply to site</button>
                </form>
                <form method="POST" action="{{ route('admin.appearance.themes.preview.stop') }}">@csrf
                    <button class="underline">Exit preview</button>
                </form>
            </div>
        @endif

        <div class="flex min-h-screen flex-col">
            @include('layouts.navigation')

            @extensionSlot('layout.notices')
            @auth
                @if (Auth::user()->is_site_banned)
                    <div class="border-b border-amber-600/40 bg-amber-500/10" role="alert">
                        <div class="mx-auto flex max-w-7xl items-start justify-between gap-4 px-4 py-3 sm:px-6 md:items-center lg:px-8">
                            <div class="text-sm text-amber-300">
                                <strong class="text-amber-400">Your community account is currently banned.</strong>
                                Reason: <span class="text-ink">{{ Auth::user()->site_ban_reason ?? 'N/A' }}</span>
                                @if (Auth::user()->site_banned_until)
                                    &middot; Expires: <span class="text-ink">{{ Auth::user()->site_banned_until->diffForHumans() }}</span>
                                @else
                                    &middot; <span class="text-amber-400">Until further notice</span>
                                @endif
                            </div>
                            <a href="{{ route('appeals.create') }}" class="inline-flex shrink-0 items-center rounded bg-amber-600 px-3 py-1.5 text-sm text-white hover:bg-amber-500">Submit appeal</a>
                        </div>
                    </div>
                @endif
            @endauth

            @if (isset($header))
                <header class="border-b border-zinc-800 bg-surface">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">{{ $header }}</div>
                </header>
            @endif

            <main id="main" class="relative flex-1 pb-10">
                @isset($breadcrumbs)
                    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                        <x-breadcrumbs :items="$breadcrumbs" :json-ld="true" />
                    </div>
                @endisset

                @foreach (['success' => 'success', 'status' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $flashKey => $flashType)
                    @if (is_string(session($flashKey)) && session($flashKey) !== '')
                        <span hidden data-flash="{{ session($flashKey) }}" data-flash-type="{{ $flashType }}"></span>
                    @endif
                @endforeach

                @if (isset($errors) && $errors->any())
                    <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
                        <div class="rounded-theme border border-rose-500/30 bg-rose-500/10 p-4 text-rose-300" role="alert">
                            <div class="flex items-start gap-2">
                                <span class="material-icons" aria-hidden="true">warning</span>
                                <div>
                                    <div class="mb-1 font-semibold">There were some problems with your submission:</div>
                                    <ul class="list-inside list-disc space-y-1 text-sm">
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
                    @yield('content')
                    @isset($slot)
                        {{ $slot }}
                    @endisset
                </div>
            </main>

            @include('layouts.partials.activity')

            <footer class="border-t border-zinc-800 bg-surface">
                <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 gap-8 md:grid-cols-4">
                        <div class="md:col-span-2">
                            <div class="mb-4 flex items-center gap-3">
                                <x-application-logo class="h-9 w-9" />
                                <span class="text-2xl font-bold text-ink">{{ $siteName }}</span>
                            </div>
                            @if ($siteDescription !== $siteName)
                                <p class="mb-4 max-w-md text-sm text-muted">{{ $siteDescription }}</p>
                            @endif
                        </div>

                        <nav aria-label="Community">
                            <h3 class="mb-4 font-semibold text-ink">Community</h3>
                            <ul class="space-y-2 text-sm">
                                @if (Route::has('servers.index'))<li><a href="{{ route('servers.index') }}" class="text-muted hover:text-ink">Game servers</a></li>@endif
                                <li><a href="{{ route('forums.index') }}" class="text-muted hover:text-ink">Forums</a></li>
                                <li><a href="{{ route('members.index') }}" class="text-muted hover:text-ink">Members</a></li>
                                @guest
                                    <li><a href="{{ route('register') }}" class="text-muted hover:text-ink">Join the community</a></li>
                                @endguest
                            </ul>
                        </nav>

                        <nav aria-label="Support">
                            <h3 class="mb-4 font-semibold text-ink">Support</h3>
                            <ul class="space-y-2 text-sm">
                                <li><a href="{{ route('support.help') }}" class="text-muted hover:text-ink">Help center</a></li>
                                <li><a href="{{ route('support.contact') }}" class="text-muted hover:text-ink">Contact us</a></li>
                                <li><a href="{{ route('support.rules') }}" class="text-muted hover:text-ink">Rules &amp; guidelines</a></li>
                                <li><a href="{{ route('privacy') }}" class="text-muted hover:text-ink">Privacy policy</a></li>
                            </ul>
                        </nav>
                    </div>

                    <div class="mt-8 flex flex-col items-center justify-between gap-3 border-t border-zinc-800 pt-8 text-sm text-muted md:flex-row">
                        <p>&copy; {{ date('Y') }} <span class="font-semibold text-ink">{{ $siteName }}</span>. All rights reserved.</p>
                        @if (config('product.community.show_powered_by'))
                            <p class="text-xs">Powered by
                                @if (config('product.platform.url'))<a href="{{ config('product.platform.url') }}" rel="noopener" class="font-semibold text-ink hover:underline">{{ config('product.platform.name') }}</a>@else<span class="font-semibold text-ink">{{ config('product.platform.name') }}</span>@endif
                            </p>
                        @endif
                    </div>
                </div>
            </footer>
        </div>

        @include('components.mentions.script')

        @auth
            <meta name="user-authenticated" content="true">
            <script>
                window.userId = {{ (int) auth()->id() }};
                if ('serviceWorker' in navigator) {
                    window.addEventListener('load', () => navigator.serviceWorker.register('/service-worker.js').catch(() => {}));
                }
            </script>
            <script src="{{ asset('js/notifications-live.js') }}" defer></script>
        @endauth

        <script src="{{ asset('js/post-anchor-handler.js') }}" defer></script>

        {{-- Custom context menu --}}
        <div x-data="contextMenu" x-show="show" x-cloak x-ref="menu"
             :style="'position: fixed; left: ' + x + 'px; top: ' + y + 'px;'"
             x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-75" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed z-[999] min-w-[200px] rounded-lg border border-zinc-700 bg-surface/95 py-1 shadow-2xl backdrop-blur-sm"
             role="menu" @click.stop>
            <template x-for="(item, index) in menuItems" :key="index">
                <div>
                    <div x-show="item.type === 'separator'" class="my-1 border-t border-zinc-700"></div>
                    <div x-show="item.type !== 'separator'" role="menuitem"
                         class="flex cursor-pointer items-center gap-3 px-4 py-2 text-sm text-zinc-200 transition-colors hover:bg-zinc-800"
                         :class="{ 'text-zinc-500 cursor-not-allowed opacity-50': item.disabled, 'text-red-400': item.className === 'text-red-400' }"
                         @click="executeAction(item)">
                        <span class="material-icons w-5 flex-shrink-0 text-base text-orange-400" x-text="item.icon || 'more_horiz'"></span>
                        <span x-text="item.label"></span>
                        <span x-show="item.shortcut" class="ml-auto text-xs text-zinc-400" x-text="item.shortcut"></span>
                    </div>
                </div>
            </template>
        </div>

        @stack('scripts')

        <script>
            window.Laravel = window.Laravel || {};
            window.Laravel.user = @json(auth()->check() ? ['id' => auth()->id(), 'roles' => auth()->user()->roles->pluck('name')] : null);
        </script>
    </body>
</html>
