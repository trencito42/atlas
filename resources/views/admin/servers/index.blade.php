@extends('admin.layouts.app')

@section('title', 'Server Management - Admin Panel - ' . config('product.community.name'))
@section('description', 'Manage and monitor all game servers in the ' . config('product.community.name') . ' admin panel.')

@section('content')
    
    
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6 lg:mb-8">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                    <i class="fas fa-server text-orange-500 mr-3"></i>
                    Server Management
                </h1>
                <p class="text-zinc-400 text-sm lg:text-base">Monitor and manage all game servers in the network</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('servers.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <i class="fas fa-plus mr-2"></i>Add Server
                </a>
                <a href="{{ route('admin.dashboard') }}"
                   class="inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Server Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 lg:gap-6 mb-6 lg:mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $servers->where('latestStat.is_online', true)->count() }}</div>
                        <div class="text-sm text-zinc-400">Online</div>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-orange-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-times-circle text-orange-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $servers->where('latestStat.is_online', false)->count() }}</div>
                        <div class="text-sm text-zinc-400">Offline</div>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-users text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $servers->sum('latestStat.players_online') ?? 0 }}</div>
                        <div class="text-sm text-zinc-400">Players</div>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-yellow-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-server text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $servers->count() }}</div>
                        <div class="text-sm text-zinc-400">Total</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Servers Table -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="bg-zinc-800/50 border-b border-zinc-800 px-4 sm:px-6 py-4">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <i class="fas fa-list text-orange-500 mr-2"></i>
                    All Servers
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-800/30">
                        <tr>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Server</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Address</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Players</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Last Ping</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @forelse($servers as $server)
                        <tr class="hover:bg-zinc-800/50 transition-colors">
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center">
                                    @if($server->image)
                                        <img class="h-10 w-10 rounded-lg object-cover border border-zinc-700"
                                             src="{{ Storage::url($server->image) }}"
                                             alt="{{ $server->name }}">
                                    @else
                                        <div class="h-10 w-10 rounded-lg bg-orange-500/20 border border-orange-500/30 flex items-center justify-center">
                                            <span class="text-orange-400 font-bold text-sm">
                                                {{ strtoupper(substr($server->name, 0, 2)) }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-white">{{ $server->name }}</div>
                                        <div class="text-sm text-zinc-400">{{ ucfirst($server->game_type) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="text-sm text-white font-mono">{{ $server->ip }}:{{ $server->port }}</div>
                                @if($server->website)
                                    <a href="{{ $server->website }}" target="_blank" class="text-xs text-blue-400 hover:text-blue-300">
                                        <i class="fas fa-external-link-alt mr-1"></i>Website
                                    </a>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($server->latestStat && $server->latestStat->is_online)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <span class="w-2 h-2 bg-green-400 rounded-full mr-1.5"></span>
                                        Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                        <span class="w-2 h-2 bg-orange-400 rounded-full mr-1.5"></span>
                                        Offline
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">
                                @if($server->latestStat && $server->latestStat->is_online)
                                    {{ $server->latestStat->players_online }}/{{ $server->latestStat->players_max }}
                                @else
                                    -/-
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">
                                @if($server->latestStat && $server->latestStat->created_at)
                                    {{ $server->latestStat->created_at->diffForHumans() }}
                                @else
                                    Never
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <a href="{{ route('servers.show', $server) }}" class="text-green-400 hover:text-green-300" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('servers.edit', $server) }}" class="text-blue-400 hover:text-blue-300" title="Edit Server">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if($server->game_type === 'cs2' && $server->rcon_enabled && (auth()->user()->hasRole('Admin') || auth()->user()->hasPermission('access_server_console')))
                                        <a href="{{ route('admin.servers.console', $server) }}" class="text-purple-400 hover:text-purple-300" title="Server Console">
                                            <i class="fas fa-terminal"></i>
                                        </a>
                                    @endif
                                    <button onclick="deleteServer({{ $server->id }})" class="text-orange-400 hover:text-orange-300" title="Delete Server">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button onclick="pingServer({{ $server->id }})" class="text-yellow-400 hover:text-yellow-300" title="Ping Now">
                                        <i class="fas fa-satellite-dish"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-400">No servers found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($servers->hasPages())
            <div class="px-6 py-4 border-t border-gray-700">
                {{ $servers->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Ping Modal -->
<div id="ping-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
  <div class="bg-zinc-900 border border-zinc-800 rounded-lg w-full max-w-lg p-6">
    <div class="flex items-center justify-between mb-4">
      <h3 class="text-lg font-semibold text-white">Server Ping Result</h3>
      <button onclick="closePingModal()" class="text-zinc-400 hover:text-white"><i class="fas fa-times"></i></button>
    </div>
    <div id="ping-modal-body" class="text-sm text-zinc-300"></div>
    <div class="mt-4 text-right">
      <button onclick="closePingModal()" class="px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded">Close</button>
    </div>
  </div>
</div>

<script>
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function deleteServer(serverId) {
    if (confirm('Are you sure you want to delete this server? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/servers/${serverId}`;

        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'DELETE';
        form.appendChild(methodInput);

        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = '{{ csrf_token() }}';
        form.appendChild(tokenInput);

        document.body.appendChild(form);
        form.submit();
    }
}

async function pingServer(serverId) {
    const bodyEl = document.getElementById('ping-modal-body');
    bodyEl.innerHTML = '<div class="text-zinc-400">Pinging server...</div>';
    openPingModal();
    try {
        const res = await fetch(`/admin/servers/${serverId}/ping`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        const q = data.query || {};
        const online = q.is_online ? '<span class="text-orange-400">Online</span>' : '<span class="text-red-400">Offline</span>';
        const players = (q.players ?? 0) + '/' + (q.max_players ?? 0);
        const map = q.map || 'Unknown';
        const list = Array.isArray(q.players_list) && q.players_list.length ? '<ul class="mt-2 list-disc list-inside text-zinc-400">' + q.players_list.map(p=>`<li>${p}</li>`).join('') + '</ul>' : '<div class="mt-2 text-zinc-500">No players online</div>';
        const err = (!q.is_online && q.error) ? `<div class=\"mt-2 text-xs text-zinc-500\">Error: ${q.error}</div>` : '';
        bodyEl.innerHTML = `
          <div><span class="text-zinc-400">Server:</span> <span class="text-white">${esc(data.server.name)} (${esc(data.server.ip)}:${esc(data.server.port)})</span></div>
          <div class="mt-1"><span class="text-zinc-400">Status:</span> ${online}</div>
          <div class="mt-1"><span class="text-zinc-400">Response Time:</span> <span class="text-white">${data.response_time_ms} ms</span></div>
          <div class="mt-1"><span class="text-zinc-400">Map:</span> <span class="text-white">${map}</span></div>
          <div class="mt-1"><span class="text-zinc-400">Engine/Port:</span> <span class="text-white">${q.engine || 'n/a'} / ${q.used_port || data.server.port}</span></div>

          <div class="mt-1"><span class="text-zinc-400">Players:</span> <span class="text-white">${players}</span></div>
          ${list}
          ${err}
        `;
    } catch (e) {
        bodyEl.innerHTML = `<div class="text-red-400">Ping failed: ${esc(e.message)}</div>`;
    }
}

function openPingModal() {
    const m = document.getElementById('ping-modal');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closePingModal() {
    const m = document.getElementById('ping-modal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>
@endsection