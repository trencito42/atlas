<x-admin-layout>
    <div class="bg-zinc-900 rounded-lg p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-white">Send New Notification</h1>
            <p class="text-zinc-400 mt-2">Send notifications to users or groups.</p>
        </div>

        <form method="POST" action="{{ route('admin.notifications.store') }}" class="space-y-6">
            @csrf

            <!-- Title -->
            <div>
                <x-input-label for="title" :value="__('Title')" class="text-zinc-300" />
                <x-text-input id="title" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500" type="text" name="title" :value="old('title')" required />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <!-- Message -->
            <div>
                <x-input-label for="message" :value="__('Message')" class="text-zinc-300" />
                <textarea id="message" name="message" rows="4" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500 rounded-md" required>{{ old('message') }}</textarea>
                <x-input-error :messages="$errors->get('message')" class="mt-2" />
            </div>

            <!-- Type -->
            <div>
                <x-input-label for="type" :value="__('Type')" class="text-zinc-300" />
                <select id="type" name="type" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500 rounded-md" required>
                    <option value="info" {{ old('type') === 'info' ? 'selected' : '' }}>Info</option>
                    <option value="warning" {{ old('type') === 'warning' ? 'selected' : '' }}>Warning</option>
                    <option value="success" {{ old('type') === 'success' ? 'selected' : '' }}>Success</option>
                    <option value="error" {{ old('type') === 'error' ? 'selected' : '' }}>Error</option>
                </select>
                <x-input-error :messages="$errors->get('type')" class="mt-2" />
            </div>

            <!-- Send To -->
            <div>
                <x-input-label for="send_to" :value="__('Send To')" class="text-zinc-300" />
                <select id="send_to" name="send_to" class="block mt-1 w-full bg-zinc-800 border-zinc-700 text-zinc-100 focus:border-orange-500 focus:ring-orange-500 rounded-md" required>
                    <option value="all" {{ old('send_to') === 'all' ? 'selected' : '' }}>All Users</option>
                    <option value="admins" {{ old('send_to') === 'admins' ? 'selected' : '' }}>Admins Only</option>
                    <option value="moderators" {{ old('send_to') === 'moderators' ? 'selected' : '' }}>Admins & Moderators</option>
                    <option value="members" {{ old('send_to') === 'members' ? 'selected' : '' }}>Members Only</option>
                </select>
                <x-input-error :messages="$errors->get('send_to')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end">
                <a href="{{ route('admin.notifications.index') }}" class="text-zinc-400 hover:text-orange-500 mr-4">Cancel</a>
                <x-primary-button class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded-md transition-colors">
                    Send Notification
                </x-primary-button>
            </div>
        </form>
    </div>
</x-admin-layout>