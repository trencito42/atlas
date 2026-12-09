{{--
    Admin Control Panel layout.
    Independent of the public theme: own bundle (resources/admin/*), own tokens, no theme assets.
    Supports both @extends('admin.layouts.app') + @section('content') and <x-admin-layout> slots.
--}}
@php
    $acpNav = app(\App\Platform\Admin\AdminNavigation::class);
    $acpUser = auth()->user();
    $acpTree = $acpNav->tree($acpUser);
    $acpCrumbs = $acpNav->breadcrumbs($acpUser, request()->route()?->getName());
    $acpTitle = trim($__env->yieldContent('title')) ?: ($title ?? 'Admin');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ \Illuminate\Support\Str::before($acpTitle, ' - ') }} · Admin · {{ config('product.community.name') }}</title>
    <link rel="icon" href="{{ app(\App\Platform\Settings\CommunitySettings::class)->faviconUrl() }}">
    @vite(['resources/admin/admin.css', 'resources/admin/admin.js'])
    @stack('styles')
</head>
<body class="h-full" data-acp>
<a href="#acp-main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 acp-btn-primary">Skip to content</a>

<div x-data="{ nav: false }" class="min-h-full lg:grid lg:grid-cols-[16rem_1fr]">
    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full border-r border-acp-border bg-acp-surface transition-transform lg:static lg:translate-x-0"
           :class="nav && 'translate-x-0'" aria-label="Admin navigation">
        <div class="flex h-14 items-center gap-2.5 border-b border-acp-border px-4">
            <x-application-logo class="h-7 w-7 text-acp-accent" />
            <div class="min-w-0 leading-tight">
                <div class="truncate text-sm font-semibold">{{ config('product.community.name') }}</div>
                <div class="text-[11px] text-acp-muted">{{ config('product.platform.name') }} Admin CP</div>
            </div>
        </div>
        <nav class="h-[calc(100vh-3.5rem)] space-y-5 overflow-y-auto px-3 py-4">
            @foreach ($acpTree as $sectionKey => $section)
                <div>
                    <div class="mb-1.5 flex items-center gap-2 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-acp-muted">{{ $section['label'] }}</div>
                    <ul class="space-y-0.5">
                        @foreach ($section['items'] as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="acp-nav-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                                    <span class="material-icons" aria-hidden="true">{{ $item['icon'] ?? 'chevron_right' }}</span>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
    </aside>
    <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

    <div class="flex min-w-0 flex-col">
        {{-- Top bar --}}
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-acp-border bg-acp-bg/90 px-4 backdrop-blur">
            <button type="button" class="acp-btn-ghost px-2 lg:hidden" @click="nav = !nav" aria-label="Open navigation">
                <span class="material-icons">menu</span>
            </button>

            <div x-data="acpSearch(@js($acpNav->searchIndex($acpUser)))" class="relative w-full max-w-md"
                 @keydown.window.ctrl.k.prevent="toggle()" @keydown.window.meta.k.prevent="toggle()">
                <button type="button" @click="toggle()" class="flex w-full items-center gap-2 rounded-lg border border-acp-border bg-acp-surface px-3 py-1.5 text-sm text-acp-muted hover:border-acp-muted">
                    <span class="material-icons">search</span>
                    <span class="flex-1 text-left">Search settings, pages, members…</span>
                    <kbd class="hidden rounded border border-acp-border px-1.5 text-[10px] sm:inline">Ctrl K</kbd>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" @keydown.escape.window="open = false"
                     class="absolute left-0 right-0 top-11 z-50 overflow-hidden rounded-acp border border-acp-border bg-acp-surface shadow-2xl shadow-black/40"
                     role="dialog" aria-label="Admin search">
                    <input x-ref="input" x-model="query" @input.debounce.250ms="searchUsers()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="choose()"
                           type="search" class="w-full border-0 border-b border-acp-border bg-transparent px-4 py-3 text-sm focus:ring-0" placeholder="Type to search…" aria-label="Search">
                    <ul class="max-h-80 overflow-y-auto py-1" role="listbox">
                        <template x-for="(r, i) in results" :key="r.url">
                            <li role="option" :aria-selected="active === i">
                                <a :href="r.url" class="flex items-center gap-3 px-4 py-2 text-sm" :class="active === i ? 'bg-acp-raised text-acp-text' : 'text-acp-muted'">
                                    <span class="material-icons" x-text="r.icon"></span>
                                    <span class="flex-1" x-text="r.label"></span>
                                    <span class="text-xs" x-text="r.section"></span>
                                </a>
                            </li>
                        </template>
                        <template x-for="(u, j) in users" :key="'u' + u.id">
                            <li role="option" :aria-selected="active === results.length + j">
                                <a :href="'/admin/users/' + u.id + '/edit'" class="flex items-center gap-3 px-4 py-2 text-sm" :class="active === results.length + j ? 'bg-acp-raised text-acp-text' : 'text-acp-muted'">
                                    <span class="material-icons">person</span><span class="flex-1" x-text="u.name"></span><span class="text-xs">Member</span>
                                </a>
                            </li>
                        </template>
                        <li x-show="results.length === 0 && users.length === 0" class="px-4 py-6 text-center text-sm text-acp-muted">No matches.</li>
                    </ul>
                </div>
            </div>

            <div class="ml-auto flex items-center gap-2">
                <a href="{{ url('/') }}" class="acp-btn-ghost" target="_blank" rel="noopener"><span class="material-icons">open_in_new</span><span class="hidden sm:inline">View site</span></a>
                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" class="acp-btn-ghost" aria-haspopup="menu" :aria-expanded="open">
                        <span class="material-icons">account_circle</span><span class="hidden max-w-[10rem] truncate sm:inline">{{ $acpUser?->name }}</span>
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 top-11 w-48 rounded-acp border border-acp-border bg-acp-surface py-1 shadow-xl" role="menu">
                        @if (Route::has('profile.edit'))
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-acp-muted hover:bg-acp-raised hover:text-acp-text" role="menuitem">Your account</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="block w-full px-4 py-2 text-left text-sm text-acp-muted hover:bg-acp-raised hover:text-acp-text" role="menuitem">Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="acp-main" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @if ($acpCrumbs)
                <nav aria-label="Breadcrumb" class="mb-3 text-xs text-acp-muted">
                    <ol class="flex flex-wrap items-center gap-1.5">
                        <li><a href="{{ route('admin.dashboard') }}" class="hover:text-acp-text">Admin</a></li>
                        @foreach ($acpCrumbs as $crumb)
                            <li aria-hidden="true">/</li>
                            <li>@if (!empty($crumb['url']) && !$loop->last)<a href="{{ $crumb['url'] }}" class="hover:text-acp-text">{{ $crumb['label'] }}</a>@else<span @if ($loop->last) class="text-acp-text" aria-current="page" @endif>{{ $crumb['label'] }}</span>@endif</li>
                        @endforeach
                    </ol>
                </nav>
            @endif

            @foreach (['success' => 'success', 'status' => 'success', 'error' => 'error', 'warning' => 'warning'] as $key => $type)
                @if (session($key) && is_string(session($key)))
                    <span hidden data-flash="{{ session($key) }}" data-flash-type="{{ $type }}"></span>
                @endif
            @endforeach
            @if (isset($errors) && $errors->any())
                <div class="acp-alert-danger mb-4" role="alert">
                    <span class="material-icons">error</span>
                    <ul class="space-y-0.5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            @isset($header)
                <div class="mb-6">{{ $header }}</div>
            @endisset

            @yield('content')
            {{ $slot ?? '' }}
        </main>

        <footer class="border-t border-acp-border px-6 py-3 text-xs text-acp-muted">
            {{ config('product.platform.name') }} {{ config('product.platform.version') }} · {{ config('product.platform.vendor') }}
        </footer>
    </div>
</div>

<div id="acp-toasts" class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-80 flex-col gap-2" aria-live="polite"></div>
@stack('scripts')
@yield('scripts')
</body>
</html>
