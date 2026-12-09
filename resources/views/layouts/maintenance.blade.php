<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="maintenance-secret" content="{{ Cache::get('maintenance_secret', '') }}">
    
    <title>@yield('title', '503 - Service Unavailable - ' . config('product.community.name'))</title>
    <meta name="description" content="@yield('description', config('product.community.name') . ' is temporarily unavailable for maintenance. Please check back soon.')">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    
    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        zinc: {
                            950: '#09090b',
                            900: '#18181b',
                            800: '#27272a',
                            700: '#3f3f46',
                            600: '#52525b',
                            500: '#71717a',
                            400: '#a1a1aa',
                            300: '#d4d4d8'
                        }
                    }
                }
            }
        }
    </script>
    
    @stack('styles')
</head>
<body class="font-sans antialiased bg-zinc-950 text-white min-h-screen">
    <!-- Maintenance Mode Layout - No Navigation or Authentication -->
    <div class="min-h-screen flex flex-col">
        <main class="flex-1">
            @yield('content')
        </main>
        
        <!-- Simple Footer -->
        <footer class="bg-zinc-900 border-t border-zinc-800 py-6 mt-8">
            <div class="max-w-4xl mx-auto px-4 text-center">
                <p class="text-zinc-400 text-sm">
                    &copy; {{ date('Y') }} {{ config('product.community.name') }}. All rights reserved.
                </p>
                <p class="text-zinc-500 text-xs mt-1">
                    Running on <span class="text-orange-400">Echo</span> v 0.2
                </p>
            </div>
        </footer>
    </div>
    
    @stack('scripts')
</body>
</html>