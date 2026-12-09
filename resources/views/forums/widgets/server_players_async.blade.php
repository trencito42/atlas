@php
    // Get the widget settings (from SidebarWidget model if present)
    $settings = isset($w) && is_object($w) ? ($w->settings ?? []) : [];
    
    // Get the max number of players to show per server (default: 6)
    $maxPlayersPerServer = $settings['max_players'] ?? 6;
    
    // Get the max number of servers to show (default: 0 which means all)
    $maxServers = $settings['max_servers'] ?? 0;
@endphp

<div class=" overflow-hidden">

    <div id="server-players-widget" class="" data-max-players="{{ $maxPlayersPerServer }}" data-max-servers="{{ $maxServers }}">
        <!-- Loading State -->
        <div id="server-players-loading" class="text-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-2 border-orange-500 border-t-transparent mx-auto mb-3"></div>
            <p class="text-zinc-400 text-sm">Loading server status...</p>
        </div>
        
        <!-- Error State -->
        <div id="server-players-error" class="text-center py-8 hidden">
            <div class="w-12 h-12 bg-red-500/20 border border-red-500/30 rounded-xl flex items-center justify-center mx-auto mb-3">
                <span class="material-icons text-red-400">error</span>
            </div>
            <p class="text-red-400 text-sm mb-2">Failed to load server data</p>
            <button onclick="loadServerPlayers()" class="text-orange-400 hover:text-orange-300 text-sm underline">
                Try again
            </button>
        </div>
        
        <!-- Content will be loaded here -->
        <div id="server-players-content" class="hidden">
            <!-- JavaScript will populate this -->
        </div>
    </div>
</div>

<script>
let serverPlayersLoaded = false;

async function loadServerPlayers() {
    if (serverPlayersLoaded) return;
    
    const widget = document.getElementById('server-players-widget');
    const loading = document.getElementById('server-players-loading');
    const error = document.getElementById('server-players-error');
    const content = document.getElementById('server-players-content');
    
    const maxPlayers = widget.dataset.maxPlayers || 6;
    const maxServers = widget.dataset.maxServers || 0;
    
    try {
        loading.classList.remove('hidden');
        error.classList.add('hidden');
        content.classList.add('hidden');
        
        const response = await fetch(`/api/server-players?max_players=${maxPlayers}&max_servers=${maxServers}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const data = await response.json();
        renderServerPlayers(data);
        serverPlayersLoaded = true;
        
    } catch (err) {
        console.error('Failed to load server players:', err);
        loading.classList.add('hidden');
        error.classList.remove('hidden');
    }
}

function renderServerPlayers(data) {
    const loading = document.getElementById('server-players-loading');
    const content = document.getElementById('server-players-content');
    
    loading.classList.add('hidden');
    content.classList.remove('hidden');
    
    if (!data.servers || data.servers.length === 0) {
        content.innerHTML = `
            <div class="text-center py-6">
                <div class="w-12 h-12 bg-zinc-700/50 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <span class="material-icons text-zinc-400">dns</span>
                </div>
                <p class="text-zinc-400 text-sm">No servers available</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    let hasOnlinePlayers = false;
    
    data.servers.forEach(server => {
        if (server.player_count > 0) {
            hasOnlinePlayers = true;
            html += `
                <div class="mb-6 last:mb-0">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-white font-medium text-sm">${escapeHtml(server.name)}</h4>
                        <span class="text-orange-400 text-xs bg-orange-500/20 px-2 py-1 rounded-full">
                            ${server.player_count}/${server.max_players}
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
            `;
            
            // Show players as compact badges instead of full rows
            server.players.forEach(player => {
                if (player.user) {
                    html += `
                        <a href="/users/${player.user.id}" class="inline-flex items-center gap-1.5 px-2 py-1 bg-orange-500/10 hover:bg-orange-500/20 border border-orange-500/20 rounded-full text-xs text-orange-300 hover:text-orange-200 transition-colors">
                            <img src="${player.user.avatar_url}" alt="${escapeHtml(player.user.name)}" 
                                 class="w-4 h-4 rounded-full">
                            <span>${escapeHtml(player.user.name)}</span>
                        </a>
                    `;
                } else {
                    html += `
                        <span class="inline-flex items-center gap-1.5 px-2 py-1 bg-zinc-800/50 border border-zinc-700/50 rounded-full text-xs text-zinc-300">
                            <div class="w-4 h-4 rounded-full bg-zinc-600"></div>
                            <span>${escapeHtml(player.player_name)}</span>
                        </span>
                    `;
                }
            });
            
            html += `
                    </div>
                </div>
            `;
        }
    });
    
    if (!hasOnlinePlayers) {
        html = `
            <div class="text-center py-6">
                <div class="w-12 h-12 bg-zinc-700/50 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <span class="material-icons text-zinc-400">person_off</span>
                </div>
                <p class="text-zinc-400 text-sm">No players online</p>
            </div>
        `;
    } else {
        // Add total players summary
        html = `
            <div class="mb-4 p-3 bg-orange-500/10 border border-orange-500/20 rounded-lg">
                <div class="flex items-center justify-center gap-2">
                    <span class="material-icons text-orange-400 text-sm">people</span>
                    <span class="text-orange-300 text-sm font-medium">${data.total_players} players online</span>
                </div>
            </div>
        ` + html;
    }
    
    // Add last updated timestamp
    html += `
        <div class="text-center mt-4 pt-4 border-t border-zinc-800">
            <p class="text-zinc-500 text-xs">
                Last updated: ${new Date(data.last_updated).toLocaleTimeString()}
            </p>
        </div>
    `;
    
    content.innerHTML = html;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Load server players when the widget becomes visible (performance optimization)
document.addEventListener('DOMContentLoaded', function() {
    const widget = document.getElementById('server-players-widget');
    if (!widget) return;
    
    // Use Intersection Observer for better performance
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !serverPlayersLoaded) {
                    loadServerPlayers();
                    observer.disconnect(); // Load once
                }
            });
        }, { threshold: 0.1 });
        
        observer.observe(widget);
    } else {
        // Fallback for older browsers
        setTimeout(loadServerPlayers, 1000);
    }
});
</script>