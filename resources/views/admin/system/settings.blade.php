@extends('admin.layouts.app')

@section('title', 'System Settings - Admin Panel')

@section('content')
    
    
<div class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-white mb-2 flex items-center">
                    <span class="material-icons text-orange-500 mr-3">settings</span>System Settings
                </h1>
                <p class="text-zinc-400">Configure system-wide settings and preferences</p>
            </div>
            
            <div class="flex gap-3">
                <button onclick="saveSettings()" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg">
                    <span class="material-icons mr-2">save</span>Save Changes
                </button>
                <a href="{{ route('admin.system.sync') }}" class="inline-flex items-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg">
                    <span class="material-icons mr-2">sync</span>Sync System
                </a>
            </div>
        </div>

        <form id="settingsForm" action="{{ route('admin.system.settings.update') }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Email Settings -->
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg overflow-hidden">
                    <div class="bg-zinc-800/50 px-4 py-3 border-b border-zinc-800">
                        <h3 class="text-lg font-semibold text-white">Email Settings</h3>
                    </div>
                    <div class="p-4 space-y-4">
                        <div>
                            <label class="flex items-center space-x-3">
                                <input type="hidden" name="settings[0][key]" value="email_verification_required">
                                <input type="hidden" name="settings[0][value]" value="0">
                                <input type="checkbox" name="settings[0][value]" value="1" 
                                       class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500"
                                       {{ old('settings.0.value', setting('email_verification_required', true)) ? 'checked' : '' }}>
                                <span class="text-zinc-300">Require Email Verification</span>
                            </label>
                            <p class="text-zinc-400 text-sm mt-1">Users must verify their email address before accessing the site</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-400 mb-1">From Email Address</label>
                            <input type="hidden" name="settings[1][key]" value="mail_from_address">
                            <input type="email" name="settings[1][value]" 
                                   value="{{ old('settings.1.value', setting('mail_from_address', config('mail.from.address'))) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-400 mb-1">From Name</label>
                            <input type="hidden" name="settings[2][key]" value="mail_from_name">
                            <input type="text" name="settings[2][value]" 
                                   value="{{ old('settings.2.value', setting('mail_from_name', config('mail.from.name'))) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        </div>
                    </div>
                </div>

                <!-- Forum Settings -->
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg overflow-hidden">
                    <div class="bg-zinc-800/50 px-4 py-3 border-b border-zinc-800">
                        <h3 class="text-lg font-semibold text-white">Forum Settings</h3>
                    </div>
                    <div class="p-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-zinc-400 mb-1">Topics Per Page</label>
                            <input type="hidden" name="settings[3][key]" value="topics_per_page">
                            <input type="number" name="settings[3][value]" 
                                   value="{{ old('settings.3.value', setting('topics_per_page', 20)) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-400 mb-1">Posts Per Page</label>
                            <input type="hidden" name="settings[4][key]" value="posts_per_page">
                            <input type="number" name="settings[4][value]" 
                                   value="{{ old('settings.4.value', setting('posts_per_page', 15)) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        </div>
                    </div>
                </div>

                <!-- Server Settings -->
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg overflow-hidden">
                    <div class="bg-zinc-800/50 px-4 py-3 border-b border-zinc-800">
                        <h3 class="text-lg font-semibold text-white">Server Settings</h3>
                    </div>
                    <div class="p-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-zinc-400 mb-1">Server Query Timeout (seconds)</label>
                            <input type="hidden" name="settings[5][key]" value="server_query_timeout">
                            <input type="number" name="settings[5][value]" 
                                   value="{{ old('settings.5.value', setting('server_query_timeout', 3)) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-400 mb-1">Cache Duration (minutes)</label>
                            <input type="hidden" name="settings[6][key]" value="server_cache_duration">
                            <input type="number" name="settings[6][value]" 
                                   value="{{ old('settings.6.value', setting('server_cache_duration', 5)) }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        </div>
                    </div>
                </div>

                <!-- Maintenance Settings -->
                <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg overflow-hidden">
                    <div class="bg-zinc-800/50 px-4 py-3 border-b border-zinc-800">
                        <h3 class="text-lg font-semibold text-white">Maintenance Settings</h3>
                    </div>
                    <div class="p-4 space-y-4">
                        <div>
                            <label class="flex items-center space-x-3">
                                <input type="hidden" name="settings[7][key]" value="maintenance_mode">
                                <input type="hidden" name="settings[7][value]" value="0">
                                <input type="checkbox" name="settings[7][value]" value="1"
                                       class="rounded border-zinc-700 bg-zinc-800 text-orange-500 focus:ring-orange-500"
                                       {{ old('settings.7.value', app()->isDownForMaintenance()) ? 'checked' : '' }}>
                                <span class="text-zinc-300">Enable Maintenance Mode</span>
                            </label>
                            <p class="text-zinc-400 text-sm mt-1">Only administrators can access the site when enabled</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-400 mb-1">Maintenance Message</label>
                            <input type="hidden" name="settings[8][key]" value="maintenance_message">
                            <textarea name="settings[8][value]" rows="3"
                                      class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">{{ old('settings.8.value', setting('maintenance_message', 'We are currently performing maintenance. Please check back soon.')) }}</textarea>
                        </div>

                        @if(session('maintenance_secret'))
                        <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-lg p-4">
                            <div class="flex items-start">
                                <span class="material-icons text-yellow-400 mr-2 mt-0.5">warning</span>
                                <div class="flex-1">
                                    <h4 class="font-semibold text-yellow-400 mb-2">⚠️ Maintenance Mode Activated</h4>
                                    <p class="text-yellow-200 text-sm mb-3">
                                        The site is now in maintenance mode. Save this bypass URL to access the admin panel:
                                    </p>
                                    <div class="bg-zinc-800/70 border border-zinc-700 rounded p-3">
                                        <p class="text-xs text-zinc-400 mb-1">Admin Bypass URL:</p>
                                        <div class="flex items-center space-x-2">
                                            <input type="text" value="{{ session('maintenance_bypass_url') }}" 
                                                   class="flex-1 bg-zinc-900 border border-zinc-600 text-white text-sm rounded px-2 py-1 font-mono" 
                                                   id="bypassUrl" readonly>
                                            <button type="button" onclick="copyBypassUrl()" 
                                                    class="px-3 py-1 bg-orange-600 hover:bg-orange-700 text-white text-sm rounded transition-colors">
                                                Copy
                                            </button>
                                        </div>
                                    </div>
                                    <p class="text-yellow-200 text-xs mt-2">
                                        <strong>Important:</strong> Bookmark this URL or you won't be able to access the admin panel while maintenance mode is active.
                                    </p>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function saveSettings() {
    document.getElementById('settingsForm').submit();
}

function copyBypassUrl() {
    const input = document.getElementById('bypassUrl');
    input.select();
    input.setSelectionRange(0, 99999); // For mobile devices
    
    navigator.clipboard.writeText(input.value).then(function() {
        // Show success feedback
        const button = event.target;
        const originalText = button.textContent;
        button.textContent = 'Copied!';
        button.classList.remove('bg-orange-600', 'hover:bg-orange-700');
        button.classList.add('bg-green-600');
        
        setTimeout(function() {
            button.textContent = originalText;
            button.classList.remove('bg-green-600');
            button.classList.add('bg-orange-600', 'hover:bg-orange-700');
        }, 2000);
    }, function(err) {
        console.error('Could not copy text: ', err);
        // Fallback for older browsers
        document.execCommand('copy');
    });
}
</script>
@endpush

@endsection