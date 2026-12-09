@php
    $themes = app(\App\Platform\Themes\ThemeManager::class);
    $theme = $themes->resolve();
    $themeVariant = $themes->variant($theme, auth()->user());
    $turnstileEnabled = app(\App\Services\Security\TurnstileVerifier::class)->enabled();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme->id }}" data-variant="{{ $themeVariant }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="{{ $themes->metaColor($theme, $themeVariant) }}">
        <title>{{ config('product.community.name') }}</title>
        <link rel="icon" href="{{ $community->faviconUrl() }}">

        <style id="theme-tokens">{!! $themes->css($theme, $themeVariant) !!}</style>
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @if ($turnstileEnabled)
            {{-- Loaded only when the community has configured Cloudflare Turnstile. --}}
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
        @stack('styles')
    </head>
    <body class="bg-canvas text-ink antialiased">
        <div class="flex min-h-screen flex-col items-center px-4 pt-10 sm:justify-center sm:pt-0">
            <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-theme focus-visible:outline-offset-4">
                <x-application-logo class="h-12 w-12" />
                <span class="text-xl font-extrabold tracking-tight text-ink">{{ config('product.community.name') }}</span>
            </a>

            <main class="mt-8 w-full overflow-hidden rounded-theme border border-zinc-800 bg-surface px-6 py-6 shadow-[0_18px_50px_-30px_rgb(0_0_0/0.35)] sm:max-w-md">
                {{ $slot }}
            </main>

            <p class="mt-6 text-xs text-muted">
                <a href="{{ route('privacy') }}" class="hover:text-ink">Privacy</a>
                <span aria-hidden="true">·</span>
                <a href="{{ route('support.rules') }}" class="hover:text-ink">Rules</a>
            </p>
        </div>

        @stack('scripts')
        <script>
            window.Laravel = window.Laravel || {};
            window.Laravel.user = null;
        </script>
    </body>
</html>
