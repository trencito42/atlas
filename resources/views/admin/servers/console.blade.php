@extends('admin.layouts.app')

@section('title', 'Server Console - ' . $server->name)

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 lg:mb-8">
            <div class="flex items-center text-sm text-zinc-400 mb-4">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">dashboard</span>Admin
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <a href="{{ route('admin.servers.index') }}" class="hover:text-orange-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">dns</span>Servers
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <span class="text-white">{{ $server->name }} Console</span>
            </div>
            <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                <span class="material-icons text-orange-500 mr-3">terminal</span>
                Server Console
            </h1>
            <p class="text-zinc-400 text-sm lg:text-base">{{ $server->name }} ({{ $server->ip }}:{{ $server->port }})</p>
        </div>

        <!-- Server Status Card -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-white flex items-center">
                    <span class="material-icons mr-2">info</span>
                    Server Status
                </h2>
                <button id="refresh-status" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <span class="material-icons mr-1">refresh</span>
                    Refresh
                </button>
            </div>
            
                            <div id="server-status" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-zinc-800 rounded-lg p-4">
                        <div class="text-zinc-400 text-sm">Status</div>
                        <div id="status-indicator" class="text-lg font-bold">
                            <span class="text-yellow-400">Checking...</span>
                        </div>
                    </div>
                    <div class="bg-zinc-800 rounded-lg p-4">
                        <div class="text-zinc-400 text-sm">Players</div>
                        <div id="players-count" class="text-lg font-bold text-white">-/-</div>
                    </div>
                    <div class="bg-zinc-800 rounded-lg p-4">
                        <div class="text-zinc-400 text-sm">Current Map</div>
                        <div id="current-map" class="text-lg font-bold text-white">-</div>
                    </div>
                    <div class="bg-zinc-800 rounded-lg p-4">
                        <div class="text-zinc-400 text-sm">Server FPS</div>
                        <div id="server-fps" class="text-lg font-bold text-white">-</div>
                    </div>
                </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Console Output -->
            <div class="lg:col-span-2">
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
                    <div class="bg-zinc-800 px-4 py-3 border-b border-zinc-700">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <span class="material-icons mr-2">code</span>
                            Console Output
                        </h3>
                    </div>
                    
                    <div id="console-output" class="h-96 overflow-y-auto bg-black p-4 font-mono text-sm text-green-400">
                        <div class="text-zinc-500">Console ready. Execute commands below...</div>
                    </div>
                    
                    <div class="border-t border-zinc-700 p-4">
                        <form id="command-form" class="flex gap-2">
                            <div class="flex-1 relative">
                                <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-orange-400 font-mono">></span>
                                <input type="text" 
                                       id="command-input" 
                                       placeholder="Enter RCON command..."
                                       class="w-full pl-8 pr-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors font-mono"
                                       autocomplete="off">
                            </div>
                            <button type="submit" 
                                    class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-colors">
                                <span class="material-icons">send</span>
                            </button>
                        </form>
                        
                        <div class="mt-2 text-xs text-zinc-500">
                            CS2 commands: status, users, changelevel &lt;map&gt;, say "&lt;message&gt;", mp_restartgame 1<br>
                            Match control: mp_pause_match, mp_unpause_match, mp_warmup_end<br>
                            Special: debug (show raw server responses)
                        </div>
                        
                        <div class="mt-3 pt-3 border-t border-zinc-700">
                            <div class="text-xs text-zinc-400 mb-2">Quick Commands:</div>
                            <div class="grid grid-cols-2 gap-1">
                                <button id="cmd-status" class="px-2 py-1 bg-zinc-700 hover:bg-zinc-600 text-white rounded text-xs">Status</button>
                                <button id="cmd-users" class="px-2 py-1 bg-zinc-700 hover:bg-zinc-600 text-white rounded text-xs">Users</button>
                                <button id="cmd-stats" class="px-2 py-1 bg-zinc-700 hover:bg-zinc-600 text-white rounded text-xs">Stats</button>
                                <button id="cmd-version" class="px-2 py-1 bg-zinc-700 hover:bg-zinc-600 text-white rounded text-xs">Version</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="space-y-6">
                <!-- Server Controls -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                        <span class="material-icons mr-2">settings</span>
                        Server Controls
                    </h3>
                    
                    <div class="space-y-3">
                        @if(auth()->user()->hasRole('Admin') || auth()->user()->hasPermission('manage_servers'))
                            <button id="restart-server" class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                                <span class="material-icons mr-2">restart_alt</span>
                                Restart Server
                            </button>
                            
                            <button id="restart-round" class="w-full px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-colors">
                                <span class="material-icons mr-2">refresh</span>
                                Restart Round
                            </button>
                            
                            <button id="end-warmup" class="w-full px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg transition-colors">
                                <span class="material-icons mr-2">play_circle</span>
                                End Warmup
                            </button>
                            
                            <div class="flex gap-2">
                                <button id="pause-server" class="flex-1 px-3 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg transition-colors">
                                    <span class="material-icons mr-1">pause</span>
                                    Pause
                                </button>
                                <button id="unpause-server" class="flex-1 px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                    <span class="material-icons mr-1">play_arrow</span>
                                    Unpause
                                </button>
                            </div>
                        @endif
                        
                        <button id="get-players" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                            <span class="material-icons mr-2">people</span>
                            List Players
                        </button>
                        
                        <button id="get-server-info" class="w-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition-colors">
                            <span class="material-icons mr-2">info</span>
                            Server Info
                        </button>
                        
                        <div class="border-t border-zinc-700 pt-3">
                            <div class="flex gap-2">
                                <select id="map-select" class="flex-1 px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white text-sm">
                                    <option value="">Select map...</option>
                                    <optgroup label="Popular CS2 Maps">
                                        <option value="de_dust2">de_dust2</option>
                                        <option value="de_mirage">de_mirage</option>
                                        <option value="de_inferno">de_inferno</option>
                                        <option value="de_cache">de_cache</option>
                                        <option value="de_overpass">de_overpass</option>
                                        <option value="de_train">de_train</option>
                                        <option value="de_nuke">de_nuke</option>
                                        <option value="de_vertigo">de_vertigo</option>
                                        <option value="de_ancient">de_ancient</option>
                                        <option value="de_anubis">de_anubis</option>
                                    </optgroup>
                                </select>
                                <input type="text" 
                                       id="map-input" 
                                       placeholder="Or type map name..."
                                       class="flex-1 px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors text-sm">
                                <button id="change-map" class="px-3 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                                    <span class="material-icons">map</span>
                                </button>
                            </div>
                            <button id="load-maps" class="w-full mt-2 px-3 py-1 bg-gray-600 hover:bg-gray-700 text-white rounded text-xs transition-colors">
                                Load Server Maps
                            </button>
                        </div>
                        
                        <div class="border-t border-zinc-700 pt-3">
                            <div class="flex gap-2">
                                <input type="text" 
                                       id="message-input" 
                                       placeholder="Message to all players..."
                                       class="flex-1 px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors text-sm">
                                <button id="send-message" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                    <span class="material-icons">chat</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Players -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                        <span class="material-icons mr-2">people</span>
                        Players Online
                    </h3>
                    
                    <div id="players-list" class="space-y-2">
                        <div class="text-zinc-500 text-sm">No players online</div>
                    </div>
                </div>

                <!-- Connection Test -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                        <span class="material-icons mr-2">wifi_tethering</span>
                        Connection Test
                    </h3>
                    
                    <button id="test-connection" class="w-full px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-colors">
                        <span class="material-icons mr-2">network_check</span>
                        Test RCON Connection
                    </button>
                    
                    <div id="connection-result" class="mt-3 hidden"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Global variables and functions for onclick handlers
const serverId = {{ $server->id }};
let addToConsole, getStatus; // Will be set when DOM is loaded

// Quick command execution - needs to be global for onclick handlers
function executeQuickCommand(command) {
    document.getElementById('command-input').value = command;
    document.getElementById('command-form').dispatchEvent(new Event('submit'));
}

// Player kick function - needs to be global for onclick handlers
function kickPlayerById(playerId, playerName) {
    // Ensure playerName is properly sanitized for display in confirm dialog
    const displayName = playerName.replace(/"/g, '\\"');
    
    if (confirm(`Are you sure you want to kick ${displayName}?`)) {
        fetch(`/admin/servers/${serverId}/kick-player`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ 
                player_id: playerId,
                reason: 'Kicked by admin' 
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && addToConsole) {
                addToConsole(`Player ${displayName} kicked successfully`, 'info');
                if (getStatus) getStatus(); // Refresh status
            } else if (addToConsole) {
                addToConsole(`Error kicking player: ${data.error}`, 'error');
            }
        });
    }
}

// Helper function for escaping HTML
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', function() {
    const consoleOutput = document.getElementById('console-output');
    const commandForm = document.getElementById('command-form');
    const commandInput = document.getElementById('command-input');
    
    // Set up quick command buttons
    document.getElementById('cmd-status').addEventListener('click', function() {
        commandInput.value = 'status';
        commandForm.dispatchEvent(new Event('submit'));
    });
    
    document.getElementById('cmd-users').addEventListener('click', function() {
        commandInput.value = 'users';
        commandForm.dispatchEvent(new Event('submit'));
    });
    
    document.getElementById('cmd-stats').addEventListener('click', function() {
        commandInput.value = 'stats';
        commandForm.dispatchEvent(new Event('submit'));
    });
    
    document.getElementById('cmd-version').addEventListener('click', function() {
        commandInput.value = 'version';
        commandForm.dispatchEvent(new Event('submit'));
    });
    
    // Auto-scroll console to bottom
    function scrollToBottom() {
        consoleOutput.scrollTop = consoleOutput.scrollHeight;
    }
    
    // Add message to console - make this global
    addToConsole = function(message, type = 'info', timestamp = true) {
        const time = timestamp ? `[${new Date().toLocaleTimeString()}] ` : '';
        const color = {
            'info': 'text-green-400',
            'error': 'text-red-400',
            'warning': 'text-yellow-400',
            'command': 'text-blue-400'
        }[type] || 'text-green-400';
        
        const div = document.createElement('div');
        div.className = color;
        div.textContent = time + message;
        consoleOutput.appendChild(div);
        scrollToBottom();
    }
    
    // Execute command
    commandForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const command = commandInput.value.trim();
        if (!command) return;
        
        addToConsole(`> ${command}`, 'command');
        commandInput.value = '';
        
        // Special debug command
        if (command === 'debug') {
            fetch(`/admin/servers/${serverId}/status`)
            .then(response => response.json())
            .then(data => {
                if (data.debug) {
                    addToConsole('=== RAW STATUS RESPONSE ===', 'info');
                    addToConsole(data.debug.raw_status || 'No status response', 'info');
                    addToConsole('=== RAW PLAYERS RESPONSE ===', 'info');
                    addToConsole(data.debug.raw_players || 'No players response', 'info');
                    addToConsole('=== PARSED DATA ===', 'info');
                    addToConsole(JSON.stringify(data.status.parsed, null, 2), 'info');
                }
            });
            return;
        }
        
        fetch(`/admin/servers/${serverId}/execute-command`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ command: command })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.response && data.response.trim()) {
                    addToConsole(data.response);
                } else {
                    addToConsole('Command executed (no output)');
                }
            } else {
                addToConsole(`Error: ${data.error}`, 'error');
            }
        })
        .catch(error => {
            addToConsole(`Network error: ${error.message}`, 'error');
        });
    });
    
    // Get server status - make this global
    getStatus = function() {
        fetch(`/admin/servers/${serverId}/status`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStatusDisplay(data.status, data.players);
                
                // Debug: show raw response if status is not being parsed correctly
                if (data.debug && (data.status.parsed.players === 0 && data.debug.raw_status)) {
                    console.log('Raw status response:', data.debug.raw_status);
                    console.log('Parsed status:', data.status.parsed);
                    console.log('Raw players response:', data.debug.raw_players);
                }
            } else {
                document.getElementById('status-indicator').innerHTML = '<span class="text-red-400">Offline</span>';
                addToConsole(`Status check failed: ${data.error}`, 'error');
            }
        })
        .catch(error => {
            document.getElementById('status-indicator').innerHTML = '<span class="text-red-400">Error</span>';
            addToConsole(`Status check error: ${error.message}`, 'error');
        });
    }
    
    function updateStatusDisplay(status, players) {
        const statusEl = document.getElementById('status-indicator');
        const playersEl = document.getElementById('players-count');
        const mapEl = document.getElementById('current-map');
        const fpsEl = document.getElementById('server-fps');
        const playersListEl = document.getElementById('players-list');
        
        if (status.online) {
            statusEl.innerHTML = '<span class="text-green-400">Online</span>';
            
            if (status.parsed) {
                playersEl.textContent = `${status.parsed.players}/${status.parsed.max_players || '?'}`;
                mapEl.textContent = status.parsed.map || '-';
                fpsEl.textContent = status.parsed.fps ? status.parsed.fps.toFixed(1) : '-';
            }
            
            // Update players list
            if (players && players.success && players.parsed && players.parsed.length > 0) {
                playersListEl.innerHTML = '';
                players.parsed.forEach(player => {
                    const div = document.createElement('div');
                    div.className = 'bg-zinc-800 rounded p-2 text-sm flex justify-between items-center';
                    
                    const playerNameEl = document.createElement('div');
                    playerNameEl.className = 'text-white font-medium';
                    playerNameEl.textContent = player.name;
                    
                    const playerInfoEl = document.createElement('div');
                    playerInfoEl.className = 'text-zinc-400 text-xs';
                    playerInfoEl.textContent = `ID: ${player.id} | Ping: ${player.ping}ms`;
                    
                    const playerDetailsEl = document.createElement('div');
                    playerDetailsEl.appendChild(playerNameEl);
                    playerDetailsEl.appendChild(playerInfoEl);
                    
                    const kickBtn = document.createElement('button');
                    kickBtn.className = 'px-2 py-1 bg-red-600 hover:bg-red-700 text-white rounded text-xs';
                    kickBtn.textContent = 'Kick';
                    
                    // Safely create an event handler with escaping in place
                    kickBtn.addEventListener('click', function() {
                        kickPlayerById(player.id, player.name);
                    });
                    
                    div.appendChild(playerDetailsEl);
                    div.appendChild(kickBtn);
                    playersListEl.appendChild(div);
                });
            } else {
                playersListEl.innerHTML = '<div class="text-zinc-500 text-sm">No players online</div>';
            }
        } else {
            statusEl.innerHTML = '<span class="text-red-400">Offline</span>';
            playersEl.textContent = '-/-';
            mapEl.textContent = '-';
            fpsEl.textContent = '-';
            playersListEl.innerHTML = '<div class="text-zinc-500 text-sm">Server offline</div>';
        }
    }
    
    // Event listeners
    document.getElementById('refresh-status').addEventListener('click', getStatus);
    
    document.getElementById('restart-server')?.addEventListener('click', function() {
        if (confirm('Are you sure you want to restart the server?')) {
            fetch(`/admin/servers/${serverId}/restart`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addToConsole(data.message, 'warning');
                } else {
                    addToConsole(`Error: ${data.error}`, 'error');
                }
            });
        }
    });
    
    document.getElementById('get-players').addEventListener('click', function() {
        commandInput.value = 'users';
        commandForm.dispatchEvent(new Event('submit'));
    });
    
    document.getElementById('get-server-info')?.addEventListener('click', function() {
        fetch(`/admin/servers/${serverId}/info`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                addToConsole('=== Server Information ===', 'info');
                addToConsole(data.status, 'info');
                if (data.stats) {
                    addToConsole('=== Server Statistics ===', 'info');
                    addToConsole(data.stats, 'info');
                }
            } else {
                addToConsole(`Error getting server info: ${data.error}`, 'error');
            }
        });
    });
    
    document.getElementById('restart-round')?.addEventListener('click', function() {
        if (confirm('Are you sure you want to restart the current round?')) {
            fetch(`/admin/servers/${serverId}/restart-round`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addToConsole(data.message, 'warning');
                } else {
                    addToConsole(`Error: ${data.error}`, 'error');
                }
            });
        }
    });
    
    document.getElementById('end-warmup')?.addEventListener('click', function() {
        const button = this;
        button.disabled = true;
        button.innerHTML = '<span class="material-icons mr-2 animate-spin">hourglass_empty</span>Ending...';
        
        fetch(`/admin/servers/${serverId}/execute-command`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ command: 'mp_warmup_end' })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                addToConsole('Warmup ended - match starting', 'info');
                if (data.response && data.response.trim()) {
                    addToConsole(data.response);
                }
            } else {
                addToConsole(`Error: ${data.error}`, 'error');
            }
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = '<span class="material-icons mr-2">play_circle</span>End Warmup';
        });
    });
    
    document.getElementById('pause-server')?.addEventListener('click', function() {
        const button = this;
        button.disabled = true;
        button.innerHTML = '<span class="material-icons mr-1 animate-spin">hourglass_empty</span>Pausing...';
        
        fetch(`/admin/servers/${serverId}/pause`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ pause: true })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                addToConsole(data.message, 'warning');
                addToConsole('Note: Pause may not be immediately visible in all CS2 servers', 'info');
            } else {
                addToConsole(`Error: ${data.error}`, 'error');
            }
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = '<span class="material-icons mr-1">pause</span>Pause';
        });
    });
    
    document.getElementById('unpause-server')?.addEventListener('click', function() {
        const button = this;
        button.disabled = true;
        button.innerHTML = '<span class="material-icons mr-1 animate-spin">hourglass_empty</span>Unpausing...';
        
        fetch(`/admin/servers/${serverId}/pause`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ pause: false })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                addToConsole(data.message, 'info');
            } else {
                addToConsole(`Error: ${data.error}`, 'error');
            }
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = '<span class="material-icons mr-1">play_arrow</span>Unpause';
        });
    });
    
    document.getElementById('load-maps')?.addEventListener('click', function() {
        const button = this;
        button.disabled = true;
        button.textContent = 'Loading...';
        
        fetch(`/admin/servers/${serverId}/maps`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const mapSelect = document.getElementById('map-select');
                
                // Remove existing server maps optgroup if it exists
                const existingOptgroup = mapSelect.querySelector('optgroup[label="Server Maps"]');
                if (existingOptgroup) {
                    existingOptgroup.remove();
                }
                
                addToConsole('=== AVAILABLE MAPS ===', 'info');
                addToConsole(data.response, 'info');
                
                // Parse map list from response - try multiple patterns
                const lines = data.response.split('\n');
                let mapCount = 0;
                const serverMaps = [];
                
                lines.forEach(line => {
                    line = line.trim();
                    if (!line) return;
                    
                    // Pattern 1: map.bsp format
                    let mapMatch = line.match(/(\w+)\.bsp/);
                    if (!mapMatch) {
                        // Pattern 2: just map name
                        mapMatch = line.match(/^(\w+)$/);
                    }
                    if (!mapMatch) {
                        // Pattern 3: maps folder listing
                        mapMatch = line.match(/maps\/(\w+)\.bsp/);
                    }
                    
                    if (mapMatch) {
                        const mapName = mapMatch[1];
                        if (mapName && mapName.length > 2) { // Filter out very short matches
                            serverMaps.push(mapName);
                            mapCount++;
                        }
                    }
                });
                
                if (serverMaps.length > 0) {
                    const optgroup = document.createElement('optgroup');
                    optgroup.label = 'Server Maps';
                    
                    serverMaps.forEach(mapName => {
                        const option = document.createElement('option');
                        option.value = mapName;
                        option.textContent = mapName;
                        optgroup.appendChild(option);
                    });
                    
                    mapSelect.appendChild(optgroup);
                }
                
                addToConsole(`Found ${mapCount} server maps`, 'info');
                
                if (mapCount === 0) {
                    addToConsole('No maps found in response. Try manual commands: "maps *", "find . -name *.bsp", or "dir maps"', 'warning');
                }
            } else {
                addToConsole(`Error loading maps: ${data.error}`, 'error');
            }
        })
        .finally(() => {
            button.disabled = false;
            button.textContent = 'Load Server Maps';
        });
    });
    
    document.getElementById('map-select')?.addEventListener('change', function() {
        if (this.value) {
            document.getElementById('map-input').value = this.value;
        }
    });
    
    document.getElementById('change-map').addEventListener('click', function() {
        const mapSelect = document.getElementById('map-select');
        const mapInput = document.getElementById('map-input');
        const map = mapSelect.value || mapInput.value.trim();
        
        if (map) {
            fetch(`/admin/servers/${serverId}/change-map`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ map: map })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addToConsole(data.message, 'warning');
                    mapInput.value = '';
                    mapSelect.value = '';
                } else {
                    addToConsole(`Error: ${data.error}`, 'error');
                }
            });
        }
    });
    
    document.getElementById('send-message').addEventListener('click', function() {
        const message = document.getElementById('message-input').value.trim();
        if (message) {
            fetch(`/admin/servers/${serverId}/say`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ message: message })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addToConsole(`Message sent: "${message}"`, 'info');
                    document.getElementById('message-input').value = '';
                } else {
                    addToConsole(`Error: ${data.error}`, 'error');
                }
            });
        }
    });
    
    document.getElementById('test-connection').addEventListener('click', function() {
        const button = this;
        const resultDiv = document.getElementById('connection-result');
        
        button.disabled = true;
        button.innerHTML = '<span class="material-icons mr-2 animate-spin">refresh</span>Testing...';
        
        fetch(`/admin/servers/${serverId}/test-connection`)
        .then(response => response.json())
        .then(data => {
            resultDiv.className = `mt-3 p-3 rounded text-sm ${data.success ? 'bg-green-900/30 text-green-300' : 'bg-red-900/30 text-red-300'}`;
            resultDiv.textContent = data.success ? data.message : data.error;
            resultDiv.classList.remove('hidden');
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = '<span class="material-icons mr-2">network_check</span>Test RCON Connection';
        });
    });
    
    // Initial status check
    getStatus();
    
    // Auto-refresh status every 30 seconds
    setInterval(getStatus, 30000);
    
    // Command history
    let commandHistory = [];
    let historyIndex = -1;
    
    commandInput.addEventListener('keydown', function(e) {
        if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (historyIndex < commandHistory.length - 1) {
                historyIndex++;
                this.value = commandHistory[commandHistory.length - 1 - historyIndex];
            }
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (historyIndex > 0) {
                historyIndex--;
                this.value = commandHistory[commandHistory.length - 1 - historyIndex];
            } else if (historyIndex === 0) {
                historyIndex = -1;
                this.value = '';
            }
        }
    });
    
    // Add to history when command is executed
    commandForm.addEventListener('submit', function() {
        const command = commandInput.value.trim();
        if (command && !commandHistory.includes(command)) {
            commandHistory.push(command);
            if (commandHistory.length > 50) {
                commandHistory.shift();
            }
        }
        historyIndex = -1;
    });
});
</script>
@endsection