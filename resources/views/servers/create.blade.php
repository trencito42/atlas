@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-white">Add New Server</h1>
        <p class="text-zinc-400 text-sm mt-1">Create a new game server and auto-generate its forum category</p>
    </div>

    <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
        <form method="POST" action="{{ route('servers.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-zinc-300 mb-2">Server Name</label>
                    <input type="text" name="name" id="name"
                           class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                           value="{{ old('name') }}" required>
                    @error('name')
                        <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="game_type" class="block text-sm font-medium text-zinc-300 mb-2">Game Type</label>
                    <select name="game_type" id="game_type"
                            class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500" required>
                        <option value="">Select Game Type</option>
                        <option value="minecraft" {{ old('game_type') == 'minecraft' ? 'selected' : '' }}>Minecraft</option>
                        <option value="cs2" {{ old('game_type') == 'cs2' ? 'selected' : '' }}>Counter-Strike 2</option>
                        <option value="cs16" {{ old('game_type') == 'cs16' ? 'selected' : '' }}>Counter-Strike 1.6</option>
                        <option value="samp" {{ old('game_type') == 'samp' ? 'selected' : '' }}>SA:MP</option>
                        <option value="ragemp" {{ old('game_type') == 'ragemp' ? 'selected' : '' }}>RageMP</option>
                        <option value="fivem" {{ old('game_type') == 'fivem' ? 'selected' : '' }}>FiveM</option>
                    </select>
                    @error('game_type')
                        <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ip" class="block text-sm font-medium text-zinc-300 mb-2">IP Address</label>
                    <p class="text-zinc-500 text-xs mb-1">Enter IP address only (e.g., 110.42.9.181) - do not include http:// or protocol</p>
                    <input type="text" name="ip" id="ip" placeholder="110.42.9.181"
                           class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                           value="{{ old('ip') }}" required pattern="^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$">
                    @error('ip')
                        <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="port" class="block text-sm font-medium text-zinc-300 mb-2">Port</label>
                    <input type="number" name="port" id="port"
                           class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                           value="{{ old('port') }}" required>
                    @error('port')
                        <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6">
                <label for="description" class="block text-sm font-medium text-zinc-300 mb-2">Description</label>
                <textarea name="description" id="description" rows="4"
                          class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6">
                <label for="image" class="block text-sm font-medium text-zinc-300 mb-2">Server Image/Logo</label>
                <input type="file" name="image" id="image" accept="image/*"
                       class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                @error('image')
                    <p class="text-red-400 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- SourceBans++ Database (per server, optional) -->
            <div class="mt-8 border-t border-zinc-700 pt-6">
                <h3 class="text-lg font-semibold text-white mb-2">SourceBans++ Database (optional)</h3>
                <p class="text-zinc-400 text-sm mb-4">If this server has its own SourceBans++ database, enter the read-only credentials here. Leave blank to skip.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="sb_db_host" class="block text-sm font-medium text-zinc-300 mb-2">Host</label>
                        <input type="text" name="sb_db_host" id="sb_db_host" value="{{ old('sb_db_host') }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500" placeholder="127.0.0.1">
                    </div>
                    <div>
                        <label for="sb_db_port" class="block text-sm font-medium text-zinc-300 mb-2">Port</label>
                        <input type="number" name="sb_db_port" id="sb_db_port" value="{{ old('sb_db_port', 3306) }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_database" class="block text-sm font-medium text-zinc-300 mb-2">Database</label>
                        <input type="text" name="sb_db_database" id="sb_db_database" value="{{ old('sb_db_database') }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_username" class="block text-sm font-medium text-zinc-300 mb-2">Username</label>
                        <input type="text" name="sb_db_username" id="sb_db_username" value="{{ old('sb_db_username') }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label for="sb_db_password" class="block text-sm font-medium text-zinc-300 mb-2">Password</label>
                        <input type="password" name="sb_db_password" id="sb_db_password"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500" autocomplete="new-password">
                    </div>
                    <div>
                        <label for="sb_db_prefix" class="block text-sm font-medium text-zinc-300 mb-2">Table prefix</label>
                        <input type="text" name="sb_db_prefix" id="sb_db_prefix" value="{{ old('sb_db_prefix', 'sb_') }}"
                               class="w-full px-3 py-2 bg-zinc-700 border border-zinc-600 rounded-md text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                    <div>
                        <label for="sb_sid" class="block text-sm font-medium text-zinc-300 mb-2">SourceBans Server ID (sid)</label>
                        <input type="number" name="sb_sid" id="sb_sid" value="{{ old('sb_sid') }}"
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
                        <input type="text" name="cs16_db_host" id="cs16_db_host" value="{{ old('cs16_db_host') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_port" class="block text-sm font-medium text-zinc-200">Database Port</label>
                        <input type="number" name="cs16_db_port" id="cs16_db_port" value="{{ old('cs16_db_port', 3306) }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_database" class="block text-sm font-medium text-zinc-200">Database Name</label>
                        <input type="text" name="cs16_db_database" id="cs16_db_database" value="{{ old('cs16_db_database') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_username" class="block text-sm font-medium text-zinc-200">Database Username</label>
                        <input type="text" name="cs16_db_username" id="cs16_db_username" value="{{ old('cs16_db_username') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="cs16_db_password" class="block text-sm font-medium text-zinc-200">Database Password</label>
                        <input type="password" name="cs16_db_password" id="cs16_db_password" value="{{ old('cs16_db_password') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                </div>

                <h4 class="text-md font-medium text-zinc-300 mt-4 mb-3">Table Configuration</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="cs16_tbl_stats" class="block text-sm font-medium text-zinc-200">Stats Table</label>
                        <input type="text" name="cs16_tbl_stats" id="cs16_tbl_stats" value="{{ old('cs16_tbl_stats', 'ultimate_stats') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label for="cs16_tbl_weapons" class="block text-sm font-medium text-zinc-200">Weapons Table</label>
                        <input type="text" name="cs16_tbl_weapons" id="cs16_tbl_weapons" value="{{ old('cs16_tbl_weapons', 'ultimate_weapons') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label for="cs16_tbl_maps" class="block text-sm font-medium text-zinc-200">Maps Table</label>
                        <input type="text" name="cs16_tbl_maps" id="cs16_tbl_maps" value="{{ old('cs16_tbl_maps', 'ultimate_maps') }}"
                            class="mt-1 block w-full border-zinc-700 rounded-md shadow-sm bg-zinc-800 text-white focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                </div>

                <p class="text-xs text-zinc-500 mt-4">Note: Only read permissions are required. We will connect using a runtime connection dedicated to this server.</p>
            </div>

            <div class="mt-8 flex justify-end"
            </div>



            <div class="mt-8 flex items-center justify-between">
                <a href="{{ route('servers.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-zinc-600 hover:bg-zinc-500 text-white rounded-md">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Servers
                </a>
                <button type="submit"
                        class="inline-flex items-center px-6 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-md">
                    <i class="fas fa-plus mr-2"></i> Create Server
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ipInput = document.getElementById('ip');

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
    
    // CS 1.6 Database visibility control
    const gameTypeSelect = document.getElementById('game_type');
    const cs16DbSection = document.getElementById('cs16-db-section');
    
    // Initial visibility check
    updateCs16DbVisibility();
    
    // Update visibility when game type changes
    if (gameTypeSelect) {
        gameTypeSelect.addEventListener('change', updateCs16DbVisibility);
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
});
</script>
@endsection