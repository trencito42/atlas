<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-white">Welcome Back</h2>
        <p class="text-zinc-400 text-sm">Sign in to your {{ config('product.community.name') }} account</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" class="text-zinc-300" />
            <x-text-input id="email" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" class="text-zinc-300" />
            <x-text-input id="password" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-zinc-600 bg-zinc-800 text-orange-500 shadow-sm focus:ring-orange-500" name="remember">
                <span class="ms-2 text-sm text-zinc-300">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-between mt-6">
            @if (Route::has('password.request'))
                <a class="text-sm text-zinc-400 hover:text-orange-500 transition-colors" href="{{ route('password.request') }}">
                    {{ __('Forgot password?') }}
                </a>
            @endif

            <x-primary-button class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded-md transition-colors">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    <!-- Steam Login Section -->
    <div class="mt-6">
        <div class="relative">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-zinc-700"></div>
            </div>
            <div class="relative flex justify-center text-sm">
                <span class="px-3 bg-zinc-900 text-zinc-400">Or continue with</span>
            </div>
        </div>

        <div class="mt-4">
            <a href="{{ route('auth.steam.get') }}" 
               class="w-full inline-flex justify-center items-center px-4 py-3 border border-zinc-700 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-white font-medium transition-colors group">
                <i class="fab fa-steam w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
                Continue with Steam
            </a>
        </div>
    </div>

    <div class="mt-6 text-center">
            <p class="text-zinc-400 text-sm">
                Don't have an account? 
                <a href="{{ route('register') }}" class="text-orange-500 hover:text-orange-400 transition-colors">Sign up</a>
            </p>
        </div>
    </form>
</x-guest-layout>
