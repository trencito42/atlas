{{--
    Maintenance layout.

    IMPORTANT: `php artisan down --render` renders this page ONCE, during the admin's
    request, and serves the stored HTML to every visitor. Never output anything that
    depends on the current user, the session or secrets (such as the bypass secret).
--}}
@php
    $themes = app(\App\Platform\Themes\ThemeManager::class);
    $theme = $themes->resolve();
    $themeVariant = $theme->defaultVariant;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme->id }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Down for maintenance · ' . config('product.community.name'))</title>
    <meta name="description" content="@yield('description', config('product.community.name') . ' is temporarily unavailable for maintenance.')">
    <link rel="icon" href="{{ $community->faviconUrl() }}">
    <style id="theme-tokens">{!! $themes->css($theme, $themeVariant) !!}</style>
    @vite(['resources/css/app.css'])
    @stack('styles')
</head>
<body class="flex min-h-screen flex-col bg-canvas font-sans text-ink antialiased">
    <main class="flex flex-1 items-center justify-center px-4 py-12">
        @yield('content')
    </main>
    <footer class="border-t border-zinc-800 py-6 text-center text-sm text-muted">
        &copy; {{ date('Y') }} {{ config('product.community.name') }}
    </footer>
    @stack('scripts')
</body>
</html>
