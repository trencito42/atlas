@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-100">Edit Server</h1>
            <p class="text-zinc-400 mt-1">Update server configuration and settings</p>
        </div>
        
        @if($server->game_type === 'cs2' && $server->rcon_enabled && (auth()->user()->hasRole('Admin') || auth()->user()->hasPermission('access_server_console')))
            <a href="{{ route('admin.servers.console', $server) }}" 
               class="inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                <i class="fas fa-terminal mr-2"></i>
                Server Console
            </a>
        @endif
    </div>

    <div class="bg-zinc-800 rounded-lg p-6">
        <form method="POST" action="{{ route('servers.update', $server) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-zinc-300 mb-2">Server Name</label>
                    <input type="text" name="name" id="name"
                           class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                           value="{{ old('name', $server->name) }}" required>
                    @error('name')
                        <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="game_type" class="block text-sm font-medium text-zinc-300 mb-2">Game Type</label>
                    <select name="game_type" id="game_type"
                            class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500" required>
                        <option value="">Select Game Type</option>
                        <option value="minecraft" {{ old('game_type', $server->game_type) == 'minecraft' ? 'selected' : '' }}>Minecraft</option>
                        <option value="cs2" {{ old('game_type', $server->game_type) == 'cs2' ? 'selected' : '' }}>Counter-Strike 2</option>
                        <option value="cs16" {{ old('game_type', $server->game_type) == 'cs16' ? 'selected' : '' }}>Counter-Strike 1.6</option>
                        <option value="samp" {{ old('game_type', $server->game_type) == 'samp' ? 'selected' : '' }}>SA:MP</option>
                        <option value="ragemp" {{ old('game_type', $server->game_type) == 'ragemp' ? 'selected' : '' }}>RageMP</option>
                        <option value="fivem" {{ old('game_type', $server->game_type) == 'fivem' ? 'selected' : '' }}>FiveM</option>
                    </select>
                    @error('game_type')
                        <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ip" class="block text-sm font-medium text-zinc-300 mb-2">IP Address</label>
                    <p class="text-zinc-500 text-xs mb-1">Enter IP address only (e.g., 110.42.9.181) - do not include http:// or protocol</p>
                    <input type="text" name="ip" id="ip" placeholder="110.42.9.181"
                           class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                           value="{{ old('ip', $server->ip) }}" required pattern="^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$">
                    @error('ip')
                        <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="port" class="block text-sm font-medium text-zinc-300 mb-2">Port</label>
                    <input type="number" name="port" id="port"
                           class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                           value="{{ old('port', $server->port) }}" required>
                    @error('port')
                        <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6">
                <label for="description" class="block text-sm font-medium text-zinc-300 mb-2">Description</label>
                <textarea name="description" id="description" rows="4"
                          class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">{{ old('description', $server->description) }}</textarea>
                @error('description')
                    <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6">
                <label for="image" class="block text-sm font-medium text-zinc-300 mb-2">Server Image/Logo</label>
                @if($server->image)
                    <div class="mb-2">
                        <img src="{{ Storage::url($server->image) }}" alt="Current image" class="w-20 h-20 object-cover rounded">
                        <p class="text-sm text-zinc-400 mt-1">Current image</p>
                    </div>
                @endif
                <input type="file" name="image" id="image" accept="image/*"
                       class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                @error('image')
                    <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- SourceBans++ Database (per server, optional) -->
            <div class="mt-8 border-t border-zinc-700 pt-6">
                <h3 class="text-lg font-semibold text-white mb-2">SourceBans++ Database (optional)</h3>
                <p class="text-zinc-400 text-sm mb-4">If this server has its own SourceBans++ database, enter the read-only credentials here. Leave blank to keep unchanged.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="sb_db_host" class="block text-sm font-medium text-zinc-300 mb-2">Host</label>
                        <input type="text" name="sb_db_host" id="sb_db_host" value="{{ old('sb_db_host', $server->sb_db_host) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500" placeholder="127.0.0.1">
                    </div>
                    <div>
                        <label for="sb_db_port" class="block text-sm font-medium text-zinc-300 mb-2">Port</label>
                        <input type="number" name="sb_db_port" id="sb_db_port" value="{{ old('sb_db_port', $server->sb_db_port ?? 3306) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_database" class="block text-sm font-medium text-zinc-300 mb-2">Database</label>
                        <input type="text" name="sb_db_database" id="sb_db_database" value="{{ old('sb_db_database', $server->sb_db_database) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_username" class="block text-sm font-medium text-zinc-300 mb-2">Username</label>
                        <input type="text" name="sb_db_username" id="sb_db_username" value="{{ old('sb_db_username', $server->sb_db_username) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_password" class="block text-sm font-medium text-zinc-300 mb-2">Password</label>
                        <input type="password" name="sb_db_password" id="sb_db_password"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500" autocomplete="new-password" placeholder="Leave blank to keep current">
                        @if($server->sb_db_password)
                            <p class="text-xs text-zinc-500 mt-1">A password is already set. Enter a new one to replace it.</p>
                        @endif
                    </div>
                    <div>
                        <label for="sb_db_prefix" class="block text-sm font-medium text-zinc-300 mb-2">Table prefix</label>
                        <input type="text" name="sb_db_prefix" id="sb_db_prefix" value="{{ old('sb_db_prefix', $server->sb_db_prefix ?? 'sb_') }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                    <div>
                        <label for="sb_sid" class="block text-sm font-medium text-zinc-300 mb-2">SourceBans Server ID (sid)</label>
                        <input type="number" name="sb_sid" id="sb_sid" value="{{ old('sb_sid', $server->sb_sid) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <p class="text-xs text-zinc-500 mt-4">Note: Only read permissions are required. We will connect using a runtime connection dedicated to this server.</p>
            </div>

            <!-- CS 1.6 UltimateStats Database Integration -->
            <div id="cs16-db-section" class="mt-8 border-t border-zinc-700 pt-6" style="display: none;">
                <h3 class="text-lg font-medium text-zinc-300 mb-4">CS 1.6 UltimateStats Database (Optional)</h3>
                <p class="text-sm text-zinc-400 mb-4">If your CS 1.6 server uses UltimateStats plugin, you can connect to its database for player statistics.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="cs16_db_host" class="block text-sm font-medium text-zinc-200">Database Host</label>
                        <input type="text" name="cs16_db_host" id="cs16_db_host" value="{{ old('cs16_db_host', $server->cs16_db_host) }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_port" class="block text-sm font-medium text-zinc-200">Database Port</label>
                        <input type="number" name="cs16_db_port" id="cs16_db_port" value="{{ old('cs16_db_port', $server->cs16_db_port ?: 3306) }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_database" class="block text-sm font-medium text-zinc-200">Database Name</label>
                        <input type="text" name="cs16_db_database" id="cs16_db_database" value="{{ old('cs16_db_database', $server->cs16_db_database) }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_username" class="block text-sm font-medium text-zinc-200">Database Username</label>
                        <input type="text" name="cs16_db_username" id="cs16_db_username" value="{{ old('cs16_db_username', $server->cs16_db_username) }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_password" class="block text-sm font-medium text-zinc-200">Database Password</label>
                        <input type="password" name="cs16_db_password" id="cs16_db_password" value="{{ old('cs16_db_password', $server->cs16_db_password) }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                </div>

                <h4 class="text-md font-medium text-zinc-300 mt-4 mb-3">Table Configuration</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="cs16_tbl_stats" class="block text-sm font-medium text-zinc-200">Stats Table</label>
                        <input type="text" name="cs16_tbl_stats" id="cs16_tbl_stats" value="{{ old('cs16_tbl_stats', $server->cs16_tbl_stats ?: 'ultimate_stats') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label for="cs16_tbl_weapons" class="block text-sm font-medium text-zinc-200">Weapons Table</label>
                        <input type="text" name="cs16_tbl_weapons" id="cs16_tbl_weapons" value="{{ old('cs16_tbl_weapons', $server->cs16_tbl_weapons ?: 'ultimate_weapons') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label for="cs16_tbl_maps" class="block text-sm font-medium text-zinc-200">Maps Table</label>
                        <input type="text" name="cs16_tbl_maps" id="cs16_tbl_maps" value="{{ old('cs16_tbl_maps', $server->cs16_tbl_maps ?: 'ultimate_maps') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                </div>

                <p class="text-xs text-zinc-500 mt-4">Note: Only read permissions are required. We will connect using a runtime connection dedicated to this server.</p>
            </div>

            <!-- RCON Configuration -->
            <div id="rcon-section" class="mt-8 border-t border-zinc-700 pt-6" style="display: none;">
                <h3 class="text-lg font-medium text-zinc-300 mb-4">
                    <i class="fas fa-terminal mr-2 text-orange-400"></i>
                    RCON Configuration
                </h3>
                <p class="text-sm text-zinc-400 mb-4">Configure RCON access for server management and console access. This enables remote server administration.</p>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label for="rcon_enabled" class="flex items-center">
                            <input type="checkbox" name="rcon_enabled" id="rcon_enabled" value="1"
                                   {{ old('rcon_enabled', $server->rcon_enabled) ? 'checked' : '' }}
                                   class="w-4 h-4 text-orange-600 bg-zinc-700 border-zinc-600 rounded focus:ring-orange-500">
                            <span class="ml-2 text-sm text-zinc-300">Enable RCON</span>
                        </label>
                    </div>
                    
                    <div>
                        <label for="rcon_port" class="block text-sm font-medium text-zinc-300 mb-2">RCON Port</label>
                        <input type="number" name="rcon_port" id="rcon_port" min="1" max="65535"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                               value="{{ old('rcon_port', $server->rcon_port ?: 27015) }}" placeholder="27015">
                        @error('rcon_port')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="rcon_password" class="block text-sm font-medium text-zinc-300 mb-2">RCON Password</label>
                        <input type="password" name="rcon_password" id="rcon_password"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                               placeholder="{{ $server->rcon_password ? '••••••••' : 'Enter RCON password' }}">
                        @error('rcon_password')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        @if($server->rcon_password)
                            <p class="text-xs text-zinc-500 mt-1">Leave blank to keep current password</p>
                        @endif
                    </div>
                </div>

                @if($server->rcon_enabled && $server->rcon_password)
                    <div class="bg-orange-900/20 border border-orange-500/30 rounded-lg p-4">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fas fa-info-circle text-orange-400"></i>
                            <span class="text-orange-400 font-medium">RCON Access Available</span>
                        </div>
                        <p class="text-orange-300 text-sm">
                            Server console and management features are enabled. 
                            Admins with proper permissions can access the server console from the admin panel.
                        </p>
                    </div>
                @endif
            </div>

            <!-- Important Topics (IDs) -->
            @php
                $important = \App\Models\Setting::where('key', 'server_' . $server->id . '_important_topics')->value('value');
            @endphp
            <div class="mt-8 border-t border-zinc-700 pt-6">
                <h3 class="text-lg font-semibold text-white mb-2">Important Topics</h3>
                <p class="text-zinc-400 text-sm mb-4">Define topics to feature on the server page (comma-separated topic IDs). A nicer selector will be added later.</p>
                <input type="text" name="important_topics" value="{{ old('important_topics', $important) }}"
                       class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                       placeholder="e.g. 12,45,78" />
            </div>



            <div class="mt-8 flex items-center justify-between">
                <a href="{{ route('servers.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-zinc-600 hover:bg-zinc-500 text-white rounded-md">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Servers
                </a>
                <div class="flex gap-3">
                    <button type="button" onclick="confirmDelete()"
                            class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-md">
                        <i class="fas fa-trash mr-2"></i> Delete
                    </button>
                    <button type="submit"
                            class="inline-flex items-center px-6 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-md">
                        <i class="fas fa-save mr-2"></i> Update Server
                    </button>
                </div>
            </div>
        </form>

        <!-- Hidden delete form -->
        <form id="delete-form" action="{{ route('servers.destroy', $server) }}" method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

<script>
function confirmDelete() {
    if (confirm('Are you sure you want to delete this server? This action cannot be undone.')) {
        document.getElementById('delete-form').submit();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const ipInput = document.getElementById('ip');
    const gameTypeSelect = document.getElementById('game_type');
    const cs16DbSection = document.getElementById('cs16-db-section');
    const rconSection = document.getElementById('rcon-section');
    
    // Initial visibility check
    updateCs16DbVisibility();
    updateRconVisibility();
    
    // Update visibility when game type changes
    if (gameTypeSelect) {
        gameTypeSelect.addEventListener('change', function() {
            updateCs16DbVisibility();
            updateRconVisibility();
        });
    }
    
    function updateCs16DbVisibility() {
        if (gameTypeSelect && cs16DbSection) {
            if (gameTypeSelect.value === 'cs16') {
                cs16DbSection.style.display = 'block';
            } else {
                cs16DbSection.style.display = 'none';
            }
        }
    }
    
    function updateRconVisibility() {
        if (gameTypeSelect && rconSection) {
            // Show RCON for CS2 and CS16 servers
            if (gameTypeSelect.value === 'cs2' || gameTypeSelect.value === 'cs16') {
                rconSection.style.display = 'block';
            } else {
                rconSection.style.display = 'none';
            }
        }
    }

    ipInput.addEventListener('input', function() {
        let value = this.value;

        // Remove any protocol prefix if user tries to enter it
        if (value.startsWith('http://') || value.startsWith('https://')) {
            value = value.replace(/^https?:\/\//, '');
            this.value = value;
        }

        // Remove any trailing slash or port from URL format
        if (value.includes('/')) {
            value = value.split('/')[0];
            this.value = value;
        }

        // Basic IP validation feedback
        const ipPattern = /^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/;
        const isValid = ipPattern.test(value) || value === '';

        if (isValid) {
            this.classList.remove('border-orange-500');
            this.classList.add('border-zinc-600');
        } else if (value !== '') {
            this.classList.remove('border-zinc-600');
            this.classList.add('border-orange-500');
        }
    });
});
</script>
@endsection