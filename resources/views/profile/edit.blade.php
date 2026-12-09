@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8 mb-8">
            <h1 class="text-3xl font-bold text-white mb-2">Profile Settings</h1>
            <p class="text-zinc-400">Manage your account settings and preferences</p>
        </div>

        <!-- Settings Tabs -->
    <div class="mb-8" x-data="profileSettings()" x-init="init()" id="profile-tabs">
            <!-- Mobile Tabs -->
            <div class="md:hidden">
                <div class="flex bg-zinc-900/50 border border-zinc-800 rounded-xl p-1 mb-8 overflow-x-auto">
                    <button @click="setTab('profile')" :class="tab==='profile' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap">
                        <i class="material-icons !text-base mr-1 align-middle">person</i>Profile
                    </button>
                    <button @click="setTab('appearance')" :class="tab==='appearance' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                        <i class="material-icons !text-base mr-1 align-middle">palette</i>Appearance
                    </button>
                    <button @click="setTab('privacy')" :class="tab==='privacy' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                        <i class="material-icons !text-base mr-1 align-middle">shield</i>Privacy
                    </button>
                    <button @click="setTab('notifications')" :class="tab==='notifications' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'" class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                        <i class="material-icons !text-base mr-1 align-middle">notifications</i>Notifications
                    </button>
                    <button @click="setTab('cosmetics')" :class="tab==='cosmetics' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'" class="flex-shrink-0 px-3 py-2 text-xs font-medium rounded-lg transition-all whitespace-nowrap ml-1">
                        <i class="material-icons !text-base mr-1 align-middle">style</i>Cosmetics
                    </button>
                </div>
            </div>

            <!-- Desktop Tabs -->
            <div class="hidden md:block">
                <div class="flex gap-2 bg-zinc-900/50 border border-zinc-800 rounded-xl p-1.5 mb-8">
                    <button @click="setTab('profile')" :class="tab==='profile' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">person</i>Profile Information
                    </button>
                    <button @click="setTab('appearance')" :class="tab==='appearance' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">palette</i>Appearance
                    </button>
                    <button @click="setTab('privacy')" :class="tab==='privacy' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">shield</i>Privacy & Security
                    </button>
                    <button @click="setTab('notifications')" :class="tab==='notifications' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'"
                            class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">notifications</i>Notifications
                    </button>
                    <button @click="setTab('display')" :class="tab==='display' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'" class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">emoji_events</i>Display
                    </button>
                    <button @click="setTab('cosmetics')" :class="tab==='cosmetics' ? 'bg-orange-500 text-white' : 'text-zinc-400 hover:text-white hover:bg-zinc-800/50'" class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">style</i>Cosmetics
                    </button>
                </div>
            </div>

            <!-- Profile Information Tab -->
            <div x-show="tab==='profile'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                <h2 class="text-2xl font-bold text-white mb-8">Profile Information</h2>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="section" value="profile">

                    <!-- Avatar Section -->
                    <div class="mb-8">
                        <label class="block text-lg font-medium text-white mb-4">Profile Picture</label>
                        <div class="flex items-center gap-6">
                            <img src="{{ $user->avatar_url }}" alt="Current Avatar" class="w-20 h-20 rounded-2xl border-2 border-zinc-700">
                            <div class="flex-1">
                                <input type="file" name="avatar" accept="image/*"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                                @error('avatar')
                                    <p class="text-red-400 text-sm mt-2">{{ $message }}</p>
                                @enderror
                                <label class="inline-flex items-center mt-4 select-none">
                                    <input type="checkbox" name="prefer_custom_avatar" value="1" class="mr-3 rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('prefer_custom_avatar', $user->prefer_custom_avatar) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Use custom avatar instead of Steam avatar</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Basic Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                        <div>
                            <label class="block text-lg font-medium text-white mb-3">Display Name</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                        </div>

                        <div>
                            <label class="block text-lg font-medium text-white mb-3">Email Address</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                        </div>
                    </div>

                    <!-- Bio Section -->
                    <div class="mb-8">
                        <label class="block text-lg font-medium text-white mb-3">About Me</label>
                        <textarea name="bio" rows="4" placeholder="Tell us about yourself... (BBCode supported)"
                                  class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all resize-none">{{ old('bio', $user->bio) }}</textarea>
                        <p class="text-zinc-400 text-sm mt-2">
                            You can use BBCode formatting: [b]bold[/b], [i]italic[/i], [color=#ff0000]colored text[/color], [url=link]text[/url], etc.
                        </p>
                    </div>

                    <!-- Member Title -->
                    <div class="mb-8">
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-lg font-medium text-white">Member Title</label>
                            @if(!$memberTitleCanEdit)
                                <span class="text-xs text-zinc-400">Read-only</span>
                            @endif
                        </div>
                        <input type="text" name="member_title" value="{{ old('member_title', $user->member_title) }}"
                               @if(!$memberTitleCanEdit) disabled @endif
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all"
                               placeholder="e.g. Legendary Sniper">
                        <p class="text-zinc-400 text-sm mt-2">
                            @if($memberTitleCanEdit)
                                You can customize your member title. Keep it short and appropriate.
                            @else
                                This option is locked, increase your activity to unlock it.
                            @endif
                        </p>
                        @error('member_title')
                            <p class="text-red-400 text-sm mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Save Button -->
                    <div class="flex justify-end">
                        <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                            <i class="material-icons !text-base mr-2">save</i>Save Profile
                        </button>
                    </div>
                </form>
            </div>

            <!-- Appearance Tab -->
            <div x-show="tab==='appearance'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                <h2 class="text-2xl font-bold text-white mb-8">Appearance Settings</h2>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="section" value="appearance">

                    <!-- Cover Photo -->
                    <div class="mb-8">
                        <label class="block text-lg font-medium text-white mb-4">Cover Photo</label>
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            @if($user->cover_image)
                                <div class="mb-4">
                                    <img src="{{ $user->cover_image }}" alt="Current Cover" class="w-full h-32 object-cover rounded-lg">
                                </div>
                            @endif
                            <input type="file" name="cover_image" accept="image/*"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                            @error('cover_image')
                                <p class="text-red-400 text-sm mt-2">{{ $message }}</p>
                            @enderror
                            <p class="text-zinc-400 text-sm mt-2">Recommended size: 1200x400 pixels</p>
                        </div>
                    </div>

                    <!-- Theme Preference -->
                    <div class="mb-8">
                        <label class="block text-lg font-medium text-white mb-4">Theme Preference</label>
                        @php $theme = old('theme_preference', $user->theme_preference ?? 'dark'); @endphp
                        <select name="theme_preference" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                            <option value="dark" {{ $theme === 'dark' ? 'selected' : '' }}>Dark Theme</option>
                            <option value="light" {{ $theme === 'light' ? 'selected' : '' }}>Light Theme</option>
                        </select>
                    </div>

                    <!-- Save Button -->
                    <div class="flex justify-end">
                        <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                            <i class="material-icons !text-base mr-2">save</i>Save Appearance
                        </button>
                    </div>
                </form>
            </div>

            <!-- Privacy & Security Tab -->
            <div x-show="tab==='privacy'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                <h2 class="text-2xl font-bold text-white mb-8">Privacy & Security</h2>
                
                <!-- Change Password -->
                <div class="mb-8">
                    <h3 class="text-xl font-medium text-white mb-6">Change Password</h3>
                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf
                        @method('put')
                        
                        <div class="space-y-6">
                            <div>
                                <label class="block text-lg font-medium text-white mb-3">Current Password</label>
                                <input type="password" name="current_password" 
                                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                            </div>
                            <div>
                                <label class="block text-lg font-medium text-white mb-3">New Password</label>
                                <input type="password" name="password" 
                                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                            </div>
                            <div>
                                <label class="block text-lg font-medium text-white mb-3">Confirm New Password</label>
                                <input type="password" name="password_confirmation" 
                                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                            </div>
                        </div>
                        
                        <div class="flex justify-end mt-6">
                            <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                                <i class="material-icons !text-base mr-2">key</i>Update Password
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Steam Integration -->
                <div class="mb-8">
                    <h3 class="text-xl font-medium text-white mb-6">Steam Integration</h3>
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                        @if($user->steam_id)
                            <div class="flex items-center gap-4 mb-6">
                                <img src="{{ $user->steam_avatar ?? $user->avatar_url }}" alt="Steam Avatar" class="w-16 h-16 rounded-xl border-2 border-orange-400">
                                <div>
                                    <div class="text-white font-medium text-lg">{{ $user->steam_username ?? 'Steam User' }}</div>
                                    <div class="text-zinc-400">Steam ID: {{ $user->steam_id }}</div>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('auth.steam.unlink') }}">
                                @csrf
                                <button type="submit" class="px-6 py-3 bg-red-500 hover:bg-red-600 text-white rounded-xl font-medium transition-all duration-200">
                                    <i class="fab fa-steam mr-2"></i>Disconnect Steam
                                </button>
                            </form>
                        @else
                            <p class="text-zinc-400 mb-6">Connect your Steam account to sync your profile and game statistics.</p>
                            <a href="{{ route('auth.steam.get') }}" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium transition-all duration-200">
                                <i class="fab fa-steam mr-2"></i>Connect Steam Account
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Minecraft Integration -->
                <div class="mb-8">
                    <h3 class="text-xl font-medium text-white mb-6">Minecraft Integration</h3>
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                        @if($user->minecraft_uuid)
                            <div class="flex items-center gap-4 mb-6">
                                <div class="w-16 h-16 rounded-xl border-2 border-green-400 bg-green-500/20 flex items-center justify-center">
                                    <i class="material-icons text-green-400 !text-2xl">sports_esports</i>
                                </div>
                                <div>
                                    <div class="text-white font-medium text-lg">{{ $user->minecraft_username ?? 'Minecraft Player' }}</div>
                                    <div class="text-zinc-400">UUID: {{ $user->minecraft_uuid }}</div>
                                    @if($user->minecraft_linked_at)
                                        <div class="text-zinc-500 text-sm">Linked {{ $user->minecraft_linked_at->diffForHumans() }}</div>
                                    @endif
                                </div>
                            </div>
                            <form method="POST" action="{{ route('auth.minecraft.unlink') }}" onsubmit="return confirm('Are you sure you want to disconnect your Minecraft account? This will remove all Minecraft-related achievements and statistics from your profile.');">
                                @csrf
                                <button type="submit" class="px-6 py-3 bg-red-500 hover:bg-red-600 text-white rounded-xl font-medium transition-all duration-200">
                                    <i class="material-icons mr-2">link_off</i>Disconnect Minecraft
                                </button>
                            </form>
                        @else
                            <p class="text-zinc-400 mb-6">Connect your Minecraft account to sync your gameplay statistics and unlock achievements.</p>
                            <div class="flex flex-col sm:flex-row gap-4">
                                <a href="{{ url('/servers') }}#minecraft" class="inline-flex items-center px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-xl font-medium transition-all duration-200">
                                    <i class="material-icons mr-2">sports_esports</i>Connect Minecraft Account
                                </a>
                                <div class="text-zinc-500 text-sm flex items-center">
                                    <i class="material-icons mr-1 !text-sm">info</i>
                                    Link your account on any Minecraft server page
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Privacy Settings -->
                <div class="mb-8">
                    <h3 class="text-xl font-medium text-white mb-6">Privacy Settings</h3>
                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('patch')
                        <input type="hidden" name="section" value="privacy">

                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <div class="space-y-4">
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="profile_public" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('profile_public', $user->profile_public ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Make my profile public</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="show_online_status" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('show_online_status', $user->show_online_status ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Show my online status</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="allow_private_messages" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('allow_private_messages', $user->allow_private_messages ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Allow private messages from other users</span>
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-end mt-6">
                            <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                                <i class="material-icons !text-base mr-2">shield</i>Save Privacy Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Danger Zone -->
                <div class="bg-red-500/10 border border-red-500/30 rounded-xl p-6">
                    <h3 class="text-xl font-medium text-red-400 mb-4">Danger Zone</h3>
                    <p class="text-zinc-400 mb-6">Once you delete your account, all of your data will be permanently removed. This action cannot be undone.</p>
                    <button type="button" onclick="if(confirm('Are you sure you want to delete your account? This action cannot be undone.')) { document.getElementById('delete-form').submit(); }" 
                            class="px-6 py-3 bg-red-600 hover:bg-red-700 text-white rounded-xl font-medium transition-all duration-200">
                        <i class="material-icons !text-base mr-2">delete</i>Delete Account
                    </button>
                    <form id="delete-form" method="POST" action="{{ route('profile.destroy') }}" style="display: none;">
                        @csrf
                        @method('delete')
                    </form>
                </div>
            </div>

            <!-- Notifications Tab -->
            <div x-show="tab==='notifications'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                <h2 class="text-2xl font-bold text-white mb-8">Notification Preferences</h2>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="section" value="notifications">

                    <div class="space-y-6">
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <h3 class="text-lg font-medium text-white mb-4">Forum Notifications</h3>
                            <div class="space-y-4">
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_topic_replies" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_topic_replies', $user->notify_topic_replies ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when someone replies to my topic</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_mentions" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_mentions', $user->notify_mentions ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when I'm mentioned (@username)</span>
                                </label>
                            </div>
                        </div>

                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <h3 class="text-lg font-medium text-white mb-4">Social Notifications</h3>
                            <div class="space-y-4">
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_private_messages" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_private_messages', $user->notify_private_messages ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when I receive a private message</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_status_replies" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_status_replies', $user->notify_status_replies ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when someone replies to my status update</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_status_likes" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_status_likes', $user->notify_status_likes ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when someone likes my status update</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <h3 class="text-lg font-medium text-white mb-4">Chat Notifications</h3>
                            <div class="space-y-4">
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_chat_mentions" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_chat_mentions', $user->notify_chat_mentions ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when I'm mentioned in chat</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_chat_likes" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_chat_likes', $user->notify_chat_likes ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when someone likes my chat messages</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_pm_participants" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_pm_participants', $user->notify_pm_participants ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when I'm added to a private message conversation</span>
                                </label>
                            </div>
                        </div>

                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <h3 class="text-lg font-medium text-white mb-4">Achievement & Badge Notifications</h3>
                            <div class="space-y-4">
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_achievements" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_achievements', $user->notify_achievements ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when I earn new achievements</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_badges" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_badges', $user->notify_badges ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me when I earn new badges</span>
                                </label>
                            </div>
                        </div>

                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <h3 class="text-lg font-medium text-white mb-4">System Notifications</h3>
                            <div class="space-y-4">
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_announcements" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_announcements', $user->notify_announcements ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me about important announcements</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_server_updates" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_server_updates', $user->notify_server_updates ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me about server status updates</span>
                                </label>
                                <label class="flex items-center gap-4 select-none">
                                    <input type="checkbox" name="notify_moderation" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('notify_moderation', $user->notify_moderation ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300">Notify me about moderation actions on my content</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Save Button -->
                    <div class="flex justify-end mt-8">
                        <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                            <i class="material-icons !text-base mr-2">notifications</i>Save Notifications
                        </button>
                    </div>
                </form>
            </div>

            <!-- Display Preferences Tab -->
            <div x-show="tab==='display'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
                <h2 class="text-2xl font-bold text-white mb-8">Display Preferences</h2>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="section" value="display">

                    <div class="space-y-6">
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <h3 class="text-lg font-medium text-white mb-4">Post Display</h3>
                            <p class="text-zinc-400 text-sm mb-6">Choose your favorite achievement and badge to display on your posts</p>



                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Favorite Achievement -->
                                <div>
                                    <label class="block text-sm font-medium text-zinc-300 mb-3">Favorite Achievement</label>
                                    <select name="favorite_achievement_id" id="favorite_achievement_id" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                        <option value="">None</option>
                                        @foreach($user->achievements as $achievement)
                                            <option value="{{ $achievement->id }}" {{ old('favorite_achievement_id', $user->favorite_achievement_id) == $achievement->id ? 'selected' : '' }}>
                                                {{ $achievement->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('favorite_achievement_id')
                                        <p class="text-red-400 text-sm mt-2">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Favorite Badge -->
                                <div>
                                    <label class="block text-sm font-medium text-zinc-300 mb-3">Favorite Badge</label>
                                    <select name="favorite_badge_id" id="favorite_badge_id" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-4 py-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                        <option value="">None</option>
                                        @foreach($user->badges as $badge)
                                            <option value="{{ $badge->id }}" {{ old('favorite_badge_id', $user->favorite_badge_id) == $badge->id ? 'selected' : '' }}>
                                                {{ $badge->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('favorite_badge_id')
                                        <p class="text-red-400 text-sm mt-2">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Preview -->
                            <div class="mt-6 p-4 bg-zinc-900/50 border border-zinc-700 rounded-xl">
                                <h4 class="text-sm font-medium text-zinc-300 mb-3">Preview</h4>
                                <div id="display-preview" class="flex items-center gap-3">
                                    @if($user->favoriteAchievement)
                                        <div class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-medium"
                                             style="background-color: {{ $user->favoriteAchievement->color }}20; color: {{ $user->favoriteAchievement->color }}; border: 1px solid {{ $user->favoriteAchievement->color }}40;">
                                            @if($user->favoriteAchievement->icon)
                                                <i class="{{ $user->favoriteAchievement->icon }} mr-1"></i>
                                            @endif
                                            {{ $user->favoriteAchievement->name }}
                                        </div>
                                    @endif
                                    @if($user->favoriteBadge)
                                        <div class="inline-flex items-center">
                                            <img src="{{ $user->favoriteBadge->image_path }}"
                                                 alt="{{ $user->favoriteBadge->name }}"
                                                 class="h-6 w-6 rounded"
                                                 title="{{ $user->favoriteBadge->name }}">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-6">
                            <h3 class="text-lg font-medium text-white mb-4">Feed Content Preferences</h3>
                            <p class="text-zinc-400 text-sm mb-6">Select which activity types show up in your personalized feed on the dashboard.</p>
                            <div class="space-y-3">
                                <label class="flex items-center gap-3 select-none">
                                    <input type="checkbox" name="feed_show_posts" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('feed_show_posts', $user->feed_show_posts ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300 text-sm">Show replies/posts from followed users & topics</span>
                                </label>
                                <label class="flex items-center gap-3 select-none">
                                    <input type="checkbox" name="feed_show_topics" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('feed_show_topics', $user->feed_show_topics ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300 text-sm">Show new topics from followed users</span>
                                </label>
                                <label class="flex items-center gap-3 select-none">
                                    <input type="checkbox" name="feed_show_statuses" value="1" class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500" {{ old('feed_show_statuses', $user->feed_show_statuses ?? true) ? 'checked' : '' }}>
                                    <span class="text-zinc-300 text-sm">Show status updates from followed users</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end mt-8">
                        <button type="submit" class="px-8 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
                            <i class="material-icons !text-base mr-2">emoji_events</i>Save Display Preferences
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Cosmetics Tab -->
        <div x-show="tab==='cosmetics'" x-transition class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
            <h2 class="text-2xl font-bold text-white mb-8 flex items-center"><i class="material-icons mr-2 text-orange-400">style</i>Your Cosmetics</h2>
            <div class="mb-8 bg-zinc-900/60 border border-zinc-800 rounded-xl p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-zinc-400 mb-4">Live Preview</h3>
                <div id="cosmetic-live-preview">
                    @include('components.cosmetics.preview',['user'=>auth()->user()])
                </div>
            </div>
            @php $owned = auth()->user()->cosmetics()->withPivot('is_equipped')->get(); @endphp
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-6">
                @forelse($owned as $c)
                    <div class="relative group bg-zinc-800/40 border border-zinc-700 rounded-xl p-4 hover:border-orange-500/50 transition-all">
                        <div class="h-16 flex items-center justify-center mb-3 text-center w-full overflow-hidden text-xs text-zinc-300">
                            @if(!empty($c->image_path))
                                <img src="{{ $c->image_path }}" alt="{{ $c->name }}" class="max-h-16 mx-auto object-contain">
                            @else
                                <span class="text-zinc-400">{{ $c->type }}</span>
                            @endif
                        </div>
                        <div class="text-white font-medium text-sm mb-1 truncate" title="{{ $c->name }}">{{ $c->name }}</div>
                        <div class="text-[10px] uppercase tracking-wide text-zinc-500 mb-3">{{ str_replace('_',' ', $c->type) }}</div>
                        <div class="flex items-center justify-between">
                            @if($c->pivot->is_equipped)
                                <button data-equip-state="equipped" data-cosmetic-id="{{ $c->id }}" data-action="unequip" class="px-2 py-1 rounded-lg bg-orange-600/30 border border-orange-500/50 text-orange-300 text-[11px] equip-btn">Equipped</button>
                            @else
                                <button data-equip-state="unequipped" data-cosmetic-id="{{ $c->id }}" data-action="equip" class="px-2 py-1 rounded-lg bg-zinc-700 hover:bg-zinc-600 text-zinc-200 text-[11px] equip-btn">Equip</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-zinc-500 text-sm">You haven't obtained any cosmetics yet. Visit the <a href="{{ route('cosmetics.index') }}" class="text-orange-400 hover:text-orange-300">Cosmetics Marketplace</a>.</p>
                @endforelse
            </div>
        </div>
    </div>
@push('scripts')
<script>
// Alpine store for settings tabs persistence
function profileSettings(){
    return {
        tab: 'profile',
        init(){
            const hashTab = (location.hash || '').replace('#tab=','');
            const saved = localStorage.getItem('profile_tab');
            if(hashTab){ this.tab = hashTab; }
            else if(saved){ this.tab = saved; }
        },
        setTab(t){ this.tab = t; localStorage.setItem('profile_tab', t); history.replaceState(null,'', '#tab='+t); }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const achievementSelect = document.getElementById('favorite_achievement_id');
    const badgeSelect = document.getElementById('favorite_badge_id');
    const preview = document.getElementById('display-preview');

    // Check if all required elements exist
    if (!achievementSelect || !badgeSelect || !preview) {
        console.log('Display preference elements not found on this page');
    } else {
        // Achievement and badge data from server
        const achievements = @json($user->achievements->keyBy('id'));
        const badges = @json($user->badges->keyBy('id'));

        function updatePreview() {
            const selectedAchievementId = achievementSelect.value;
            const selectedBadgeId = badgeSelect.value;
            let previewHtml = '';
            if (selectedAchievementId && achievements[selectedAchievementId]) {
                const achievement = achievements[selectedAchievementId];
                previewHtml += `
                    <div class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-medium"
                         style="background-color: ${achievement.color}20; color: ${achievement.color}; border: 1px solid ${achievement.color}40;">
                        ${achievement.icon ? `<i class="${achievement.icon} mr-1"></i>` : ''}
                        ${achievement.name}
                    </div>
                `;
            }
            if (selectedBadgeId && badges[selectedBadgeId]) {
                const badge = badges[selectedBadgeId];
                const imageUrl = badge.image_path.startsWith('http') || badge.image_path.startsWith('/') ? badge.image_path : `/storage/badges/${badge.image_path}`;
                previewHtml += `
                    <div class="inline-flex items-center">
                        <img src="${imageUrl}" alt="${badge.name}" class="h-6 w-6 rounded" title="${badge.name}">
                    </div>
                `;
            }
            if (!previewHtml) { previewHtml = '<span class="text-zinc-500 text-sm">No items selected</span>'; }
            preview.innerHTML = previewHtml;
        }
        achievementSelect.addEventListener('change', updatePreview);
        badgeSelect.addEventListener('change', updatePreview);
        updatePreview();
    }

    // Cosmetic equip/unequip AJAX
    document.querySelectorAll('.equip-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const id = btn.dataset.cosmeticId;
            const action = btn.dataset.action;
            const url = `/cosmetics/${id}/${action}`;
            btn.disabled = true;
            btn.classList.add('opacity-50');
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });
                if(res.ok){
                    const data = await res.json();
                    // Refresh the preview HTML
                    if(data.html){
                        document.getElementById('cosmetic-live-preview').innerHTML = data.html;
                    }
                    // Toggle button states without full reload
                    if(action==='equip'){
                        // Unequip others of same type
                        document.querySelectorAll(`.equip-btn[data-equip-state='equipped']`).forEach(b=>{
                            if(b!==btn && b.closest('.relative')){
                                b.dataset.action='equip';
                                b.dataset.equipState='unequipped';
                                b.textContent='Equip';
                                b.className='px-2 py-1 rounded-lg bg-zinc-700 hover:bg-zinc-600 text-zinc-200 text-[11px] equip-btn';
                            }
                        });
                        btn.dataset.action='unequip';
                        btn.dataset.equipState='equipped';
                        btn.textContent='Equipped';
                        btn.className='px-2 py-1 rounded-lg bg-orange-600/30 border border-orange-500/50 text-orange-300 text-[11px] equip-btn';
                    } else {
                        btn.dataset.action='equip';
                        btn.dataset.equipState='unequipped';
                        btn.textContent='Equip';
                        btn.className='px-2 py-1 rounded-lg bg-zinc-700 hover:bg-zinc-600 text-zinc-200 text-[11px] equip-btn';
                    }
                }
            } catch(err) { console.error(err); }
            finally { btn.disabled = false; btn.classList.remove('opacity-50'); }
        });
    });
});

function profileCosmetics(parentTab) {
    return {
        loading: false,
        error: null,
        success: null,
        tab: parentTab, // Store reference to parent's tab
        
        async equipToggle(cosmetic_id, action) {
            this.loading = true;
            this.error = null;
            this.success = null;
            
            try {
                const endpoint = action === 'equip' ? 
                    `{{ route('cosmetics.equip', '__ID__') }}`.replace('__ID__', encodeURIComponent(cosmetic_id)) : 
                    `{{ route('cosmetics.unequip', '__ID__') }}`.replace('__ID__', encodeURIComponent(cosmetic_id));
                    
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                if (!response.ok) {
                    const data = await response.json();
                    throw new Error(data.error || 'Failed to update cosmetics');
                }
                
                this.success = 'Successfully updated your cosmetics';
                setTimeout(() => window.location.reload(), 1000);
                
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush

@endsection
