<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-white">Join {{ config('product.community.name') }}</h2>
        <p class="text-zinc-400 text-sm">Create your gaming community account</p>
    </div>

    <!-- Display general errors -->
    @if ($errors->any())
        <div class="mb-4 bg-red-500/10 border border-red-500/20 rounded p-3">
            <div class="text-sm text-red-400">
                <strong>Please fix the following errors:</strong>
                <ul class="mt-2 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" id="register-form">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" class="text-zinc-300" />
            <x-text-input id="name" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" class="text-zinc-300" />
            <x-text-input id="email" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" class="text-zinc-300" />
            <x-text-input id="password" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" class="text-zinc-300" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        @php($turnstileKey = app(\App\Services\Security\TurnstileVerifier::class)->enabled() ? config('services.turnstile.sitekey') : null)
        @if ($turnstileKey)
        <!-- Cloudflare Turnstile -->
        <div class="mt-4">
            <div id="cf-turnstile-container" class="flex justify-center">
                <div id="turnstile-loading" class="text-zinc-400 text-sm">Loading security check...</div>
            </div>
            <x-input-error :messages="$errors->get('cf-turnstile-response')" class="mt-2" />
            <input type="hidden" name="cf-turnstile-response" id="cf-turnstile-response" value="">
        </div>

        <script>
            var turnstileWidgetId = null;

            function initTurnstile() {
                if (turnstileWidgetId !== null) { return; }
                var container = document.getElementById('cf-turnstile-container');
                if (!container) { return; }
                var loadingDiv = document.getElementById('turnstile-loading');
                if (loadingDiv) { loadingDiv.remove(); }

                if (typeof turnstile === 'undefined') {
                    container.innerHTML = '<div class="bg-red-500/10 border border-red-500/20 rounded p-3 text-center"><p class="text-sm text-red-500">Security verification failed to load. Please refresh the page and try again.</p></div>';
                    return;
                }

                window.onTurnstileToken = function (token) {
                    document.getElementById('cf-turnstile-response').value = token;
                };

                try {
                    turnstileWidgetId = turnstile.render('#cf-turnstile-container', {
                        sitekey: @json($turnstileKey),
                        callback: 'onTurnstileToken',
                        theme: 'dark'
                    });
                } catch (e) {
                    container.innerHTML = '<div class="bg-red-500/10 border border-red-500/20 rounded p-3 text-center"><p class="text-sm text-red-500">Error loading security verification. Please refresh the page and try again.</p></div>';
                }
            }

            document.getElementById('register-form').addEventListener('submit', function (e) {
                if (!document.getElementById('cf-turnstile-response').value) {
                    e.preventDefault();
                    alert('Please complete the security check before submitting.');
                    if (turnstileWidgetId !== null && typeof turnstile !== 'undefined') {
                        try { turnstile.reset(turnstileWidgetId); } catch (err) { initTurnstile(); }
                    } else {
                        initTurnstile();
                    }
                }
            });

            document.addEventListener('DOMContentLoaded', function () { setTimeout(initTurnstile, 1000); });
        </script>
        @endif

        <div class="flex items-center justify-between mt-6">
            <a class="text-sm text-zinc-400 hover:text-orange-500 transition-colors" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button id="register-button" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded-md transition-colors">
                {{ __('Register') }}
            </x-primary-button>
        </div>

        <div class="mt-6 text-center">
            <p class="text-zinc-400 text-sm">
                By registering, you agree to our terms and join the {{ config('product.community.name') }} gaming community.
            </p>
        </div>
    </form>
</x-guest-layout>
