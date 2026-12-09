<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-white mb-3">Reset Password</h2>
        <p class="text-zinc-400 text-sm leading-relaxed">
            Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" class="text-zinc-300" />
            <x-text-input id="email" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6">
            <a class="text-sm text-zinc-400 hover:text-orange-500 transition-colors" href="{{ route('login') }}">
                {{ __('Back to login') }}
            </a>
            
            <x-primary-button class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded-md transition-colors">
                {{ __('Email Password Reset Link') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
