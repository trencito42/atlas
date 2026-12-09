@php
    $themes = app(\App\Platform\Themes\ThemeManager::class);
    $theme = $themes->fallback();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Install {{ config('product.platform.name') }}</title>
    <style id="theme-tokens">{!! $themes->css($theme, 'light') !!}</style>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased">
<main class="mx-auto max-w-2xl px-4 py-12">
    <p class="text-sm font-semibold uppercase tracking-widest text-accent-strong">{{ config('product.platform.name') }} {{ config('product.platform.version') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Set up your community</h1>
    <p class="mt-2 text-muted">This creates the database tables, the default groups and your administrator account. It runs once.</p>

    @if (session('error'))
        <div class="mt-6 rounded-theme border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-300" role="alert">{{ session('error') }}</div>
    @endif

    <section class="mt-8 rounded-theme border border-line bg-surface p-6" aria-labelledby="req-heading">
        <h2 id="req-heading" class="text-lg font-bold">1. Server requirements</h2>
        <ul class="mt-4 divide-y divide-line text-sm">
            <li class="flex items-start justify-between gap-4 py-2">
                <span>Database connection</span>
                @if ($database['ok'])
                    <span class="font-semibold text-green-400">Connected</span>
                @else
                    <span class="text-right text-red-400">Not connected<br><span class="text-xs text-muted">Set DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD in <code>.env</code>, then reload.</span></span>
                @endif
            </li>
            @foreach ($checks as $check)
                <li class="flex items-start justify-between gap-4 py-2">
                    <span>{{ $check->label }}</span>
                    <span class="text-right {{ ['ok' => 'text-green-400', 'warning' => 'text-amber-400', 'error' => 'text-red-400'][$check->status] }}">
                        {{ $check->message }}
                        @if ($check->hint)<br><span class="text-xs text-muted">{{ $check->hint }}</span>@endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    @if ($ready && $database['ok'])
        <form method="POST" action="{{ url('/install') }}" class="mt-6 space-y-6 rounded-theme border border-line bg-surface p-6">
            @csrf
            <h2 class="text-lg font-bold">2. Community and administrator</h2>

            @if ($needsToken)
                <div>
                    <label for="token" class="ec-label">Install token</label>
                    <input id="token" name="token" type="password" required autocomplete="off" class="ec-input mt-1">
                    <p class="ec-help mt-1">The value of PLATFORM_INSTALL_TOKEN in .env.</p>
                    @error('token')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
                </div>
            @endif

            <div>
                <label for="community_name" class="ec-label">Community name</label>
                <input id="community_name" name="community_name" required maxlength="80" value="{{ old('community_name') }}" class="ec-input mt-1">
                @error('community_name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="admin_name" class="ec-label">Administrator username</label>
                    <input id="admin_name" name="admin_name" required maxlength="32" autocomplete="username" value="{{ old('admin_name') }}" class="ec-input mt-1">
                    @error('admin_name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="admin_email" class="ec-label">Administrator e-mail</label>
                    <input id="admin_email" name="admin_email" type="email" required autocomplete="email" value="{{ old('admin_email') }}" class="ec-input mt-1">
                    @error('admin_email')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="admin_password" class="ec-label">Password</label>
                    <input id="admin_password" name="admin_password" type="password" required minlength="10" autocomplete="new-password" class="ec-input mt-1">
                    <p class="ec-help mt-1">At least 10 characters, with letters and numbers.</p>
                    @error('admin_password')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="admin_password_confirmation" class="ec-label">Repeat password</label>
                    <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required autocomplete="new-password" class="ec-input mt-1">
                </div>
            </div>

            <button type="submit" class="ec-btn ec-btn-lg ec-btn-primary w-full justify-center">Install</button>
            <p class="text-xs text-muted">Prefer the command line? Run <code>php artisan platform:install</code>.</p>
        </form>
    @else
        <p class="mt-6 rounded-theme border border-line bg-raised p-4 text-sm">Fix the items above and reload this page to continue.</p>
    @endif
</main>
</body>
</html>
