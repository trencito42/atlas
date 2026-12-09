<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-6" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <!-- Avatar Upload -->
        <div>
            <x-input-label for="avatar" :value="__('Profile Avatar')" class="text-zinc-300" />
            <div class="mt-2 flex items-center space-x-4">
                <div class="flex-shrink-0">
                    <img id="avatar-preview" src="{{ $user->avatar_url }}" alt="Current avatar" class="w-20 h-20 rounded-full border-2 border-zinc-600">
                </div>
                <div class="flex-1">
                    <input id="avatar" name="avatar" type="file" accept="image/*" class="block w-full text-sm text-zinc-300
                        file:mr-4 file:py-2 file:px-4
                        file:rounded-lg file:border-0
                        file:text-sm file:font-medium
                        file:bg-orange-500 file:text-white
                        hover:file:bg-orange-600 file:cursor-pointer
                        cursor-pointer border border-zinc-600 rounded-lg bg-zinc-800 p-2" />
                    <p class="mt-1 text-xs text-zinc-400">Upload a new profile picture. Max size: 2MB. Formats: JPG, PNG, GIF.</p>
                    
                    @if($user->steam_id)
                        <div class="mt-2">
                            <label class="flex items-center">
                                <input type="checkbox" name="prefer_custom_avatar" value="1" 
                                       {{ $user->prefer_custom_avatar ? 'checked' : '' }}
                                       class="rounded border-zinc-600 text-orange-500 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                                <span class="ml-2 text-sm text-zinc-300">Use custom avatar instead of Steam avatar</span>
                            </label>
                        </div>
                    @endif
                </div>
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('avatar')" />
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" class="text-zinc-300" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full bg-zinc-800 border-zinc-600 text-white focus:border-orange-500 focus:ring-orange-500" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" class="text-zinc-300" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full bg-zinc-800 border-zinc-600 text-white focus:border-orange-500 focus:ring-orange-500" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 p-4 bg-yellow-500/10 border border-yellow-500/20 rounded-lg">
                    <p class="text-sm text-yellow-400">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-yellow-300 hover:text-yellow-200 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-400">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button class="bg-orange-500 hover:bg-orange-600 focus:bg-orange-500 active:bg-orange-700">{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-green-400"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const avatarInput = document.getElementById('avatar');
        const avatarPreview = document.getElementById('avatar-preview');
        
        if (avatarInput && avatarPreview) {
            avatarInput.addEventListener('change', function(event) {
                const file = event.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        avatarPreview.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Add cache-busting to avatar on page load to ensure fresh image
        if (avatarPreview && avatarPreview.src) {
            const originalSrc = avatarPreview.src;
            if (originalSrc.indexOf('?') > -1) {
                avatarPreview.src = originalSrc.split('?')[0] + '?v=' + new Date().getTime();
            } else {
                avatarPreview.src = originalSrc + '?v=' + new Date().getTime();
            }
        }
    });
    </script>
</section>
            
