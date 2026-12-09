<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', config('product.community.name')) }}</title>

        <!-- Brand Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">

        <!-- Material Icons -->
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">

        <!-- Cloudflare Turnstile - Use normal mode, not explicit render -->
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

        <!-- Local Assets Only - No CDN Fallback -->
        @php $viteManifest = public_path('build/manifest.json'); @endphp
        @if (file_exists($viteManifest))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <!-- Use local compiled CSS only -->
            <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        @endif
        <style>
/* Font Families */
.font-brshape { font-family: 'Manrope Variable', 'Chakra Petch', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }
.font-chakra { font-family: 'Chakra Petch', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }

/* Darker forest base (Threads-like depth) */
body { 
  background-color: #181411; 
  color: #e7efe9; 
  font-family: 'Manrope Variable', 'Chakra Petch', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
}

/* Surfaces mai închise */
.bg-zinc-950 { background-color: #181411 !important; }  /* surface 950 */
.bg-zinc-900 { background-color: #1c1917 !important; }  /* surface 900 */
.bg-zinc-900\/95 { background-color: rgba(28,25,23,0.95) !important; }
.bg-zinc-900\/50 { background-color: rgba(28,25,23,0.5) !important; }

.bg-zinc-800 { background-color: #292524 !important; }  /* surface 800 */
.bg-zinc-800\/50 { background-color: rgba(41,37,36,0.5) !important; }
.bg-zinc-800\/30 { background-color: rgba(41,37,36,0.3) !important; }

/* Borders: brown-zinc foarte discret */
.border-zinc-800,
.border-zinc-700 { border-color: #44403c !important; }
.border-zinc-800\/50 { border-color: rgba(68,64,60,0.5) !important; }
.divide-zinc-800 { border-color: #44403c !important; }

/* Text: contraste sigure pe dark */
.text-zinc-100,
.text-white { color: #f5f5f4 !important; }     /* ~AA/AAA pe aceste fundaluri */
.text-zinc-400 { color: #a8a29e !important; }  /* secondary, desaturat */
.text-zinc-500 { color: #78716c !important; }  /* tertiary */

/* Hover in-family */
.hover\:bg-zinc-800:hover { background-color: #292524 !important; }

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

/* Overlay grilă — orange foarte subtil, mai întunecat */
body:before{
  --size: 40px;
  --line: color-mix(in hsl, canvasText, transparent 90%);
  content: "";
  background:
    linear-gradient(90deg, #f973162e 1px, transparent 1px var(--size)) 17px 50% / var(--size) var(--size),
    linear-gradient(#f973162e 1px, transparent 1px var(--size)) 50% 19px / var(--size) var(--size);
  pointer-events: none;
  z-index: 1;
  width: 100vw; height: 100dvh; position: fixed; top: 0;
  -webkit-mask: linear-gradient(-30deg, #0000 70%, #fff);
  mask: linear-gradient(-30deg, #0000 70%, #fff);
}
        </style>

        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        
       
    </head>
    <body class="font-brshape text-zinc-100 antialiased bg-zinc-950">
      <div
    class="pointer-events-none absolute inset-0 z-[0]
           bg-[url('/images/cover-elite.webp')] bg-center bg-cover bg-no-repeat
           opacity-45 z-[0]
           mix-blend-luminosity">
           <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-[#181411]"></div>
  </div>
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 relative">
            <div>
                <a href="/" class="flex items-center space-x-3">
                    <svg width="25" height="35" viewBox="0 0 25 35" fill="none" xmlns="http://www.w3.org/2000/svg" class="select-none pointer-events-none  h-[64px] w-auto" draggable="false">
<path d="M10.5422 2.4616C9.61612 3.82134 8.83064 4.93492 8.79547 4.93492C8.7603 4.93492 7.69351 4.173 6.41569 3.23525C5.1496 2.29749 4.0828 1.54729 4.04763 1.55901C4.02418 1.58246 4.55172 3.44624 5.23166 5.69684C5.9116 7.95917 6.4743 9.81123 6.48602 9.82295C6.49775 9.82295 6.90802 9.76435 7.38867 9.68229C7.86932 9.60024 9.00648 9.45958 9.90916 9.38924C10.9173 9.29547 12.3476 9.27203 13.602 9.30719C14.7274 9.34236 16.099 9.43613 16.65 9.50646C17.201 9.57679 17.7286 9.64713 17.8223 9.65885C17.9513 9.67057 18.2913 8.70937 19.1939 5.69684C19.8622 3.50485 20.3897 1.67623 20.3663 1.61762C20.3546 1.57074 19.2877 2.29749 17.9982 3.23525C16.1342 4.59499 15.6301 4.91148 15.5128 4.79426C15.4425 4.71221 14.6688 3.59862 13.8013 2.32094L12.2187 0L10.5422 2.4616Z" fill="#F97316"></path>
<path d="M8.80373 10.9337C8.18243 11.0274 7.10394 11.2502 6.40058 11.4377C5.6855 11.6253 4.47807 12.0239 3.70437 12.3404C2.93067 12.6451 1.78185 13.1961 1.14883 13.5478L0 14.1925C0.0117227 15.1889 0.0586135 16.115 0.12895 16.8887C0.199286 17.6624 0.375126 18.905 0.527521 19.6435C0.679916 20.382 0.996427 21.566 1.23088 22.2811C1.46533 22.9844 1.96941 24.2036 2.34454 24.9773C2.71966 25.7509 3.30579 26.806 3.64575 27.3218C3.98571 27.8375 4.50151 28.5761 4.79457 28.9629C5.08764 29.3498 5.81444 30.1586 6.38886 30.7682C6.97499 31.366 7.84247 32.1866 8.33482 32.5969C8.81545 32.9955 9.60087 33.5816 10.0932 33.9098C10.5739 34.2263 11.16 34.6014 11.4062 34.7421L11.8516 35V26.7942C8.82717 26.7942 8.80373 26.7942 8.792 27.0521C8.792 27.2045 8.792 27.6265 8.792 27.9899C8.792 28.3651 8.76856 28.6698 8.74511 28.6698C8.70995 28.6698 8.45205 28.4237 8.18243 28.1306C7.91281 27.8258 7.38529 27.1811 7.02188 26.6887C6.65848 26.1964 6.09579 25.3172 5.76756 24.7428C5.4276 24.1567 5.15798 23.6526 5.15798 23.594C5.1697 23.5471 6.24818 23.5119 7.57285 23.5119H9.976V20.3468H3.88021C3.61058 19.116 3.48164 18.4244 3.42302 18.0023C3.35269 17.5803 3.27063 16.959 3.23546 16.6191L3.17685 16.0095C3.93882 15.6227 4.61873 15.3296 5.1697 15.1186C5.70895 14.9076 6.58814 14.638 7.10394 14.509C7.61974 14.3801 8.18243 14.2394 8.35827 14.2042L8.6865 14.1339L8.74511 16.4198L11.8516 16.4784V10.7344C10.3511 10.7461 9.41331 10.8399 8.80373 10.9337ZM12.555 22.8672V35C13.2349 34.6014 13.821 34.2263 14.3134 33.8981C14.794 33.5816 15.556 33.0189 16.0132 32.6555C16.4586 32.2804 17.3613 31.4364 18.006 30.7682C18.6508 30.1 19.5534 29.0215 20.0106 28.3768C20.4678 27.732 21.1008 26.7591 21.4056 26.2081C21.7104 25.6572 22.1559 24.7662 22.402 24.2153C22.6365 23.6643 22.9999 22.7382 23.1875 22.1638C23.3867 21.5777 23.5743 20.933 23.6095 20.722L23.6915 20.3468H17.0096V23.5119C18.7328 23.5119 19.2369 23.5471 19.2369 23.594C19.2369 23.6526 18.9673 24.1567 18.6391 24.7428C18.3108 25.3172 17.7599 26.1612 17.4199 26.6184C17.0917 27.0639 16.5641 27.7203 16.2594 28.0486C15.9663 28.3885 15.7201 28.6347 15.7084 28.5761C15.7084 28.5292 15.7201 25.2703 15.7201 21.3433C15.7201 17.4045 15.7318 14.1808 15.7435 14.1691C15.767 14.1456 16.4117 14.298 17.1854 14.4856C17.9591 14.6849 19.1666 15.0952 19.8817 15.3999L21.1712 15.9509C21.1008 17.1349 21.0305 17.8265 20.9484 18.2602L20.8195 19.0574H23.9846C24.2073 17.5569 24.3011 16.4667 24.348 15.6578L24.4183 14.1925C22.531 13.1609 21.5346 12.6803 20.9953 12.4576C20.4444 12.2349 19.5769 11.9183 19.0611 11.7542C18.5453 11.5901 17.7481 11.3674 17.3027 11.2619C16.8455 11.1564 15.9546 10.9923 15.3098 10.9102C14.6651 10.8164 13.7741 10.7344 13.3404 10.7344H12.555V22.8672Z" fill="#F0F1F1"></path>
</svg>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-zinc-900 border border-zinc-800 overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
        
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
