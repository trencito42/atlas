<x-guest-layout>
    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-white">Verify Your Email</h2>
        <p class="text-zinc-400 text-sm">Before continuing, please verify your email address.</p>
    </div>

    <div class="mb-4 text-sm text-zinc-300">
        {{ __('Thanks for signing up! We sent a verification link to the email address you provided. Please click the link in that email to verify your address.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-orange-500">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 grid grid-cols-1 gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded-md transition-colors w-full">
                {{ __('Resend Verification Email') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 border border-zinc-700 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>

    <div class="mt-6 text-center">
        <p class="text-zinc-400 text-sm">Need help? Contact our <a href="{{ route('support.contact') }}" class="text-orange-500 hover:text-orange-400">support team</a>.</p>
    </div>
</x-guest-layout>
