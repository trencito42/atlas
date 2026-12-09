@extends('admin.layouts.app')

@section('title', 'System Logs - Admin Panel')

@section('content')
    
    
<div class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-white mb-2 flex items-center">
                    <span class="material-icons text-orange-500 mr-3">history</span>System Logs
                </h1>
                <p class="text-zinc-400">View and filter all system activity logs</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-4 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-1">User</label>
                    <select name="user_id" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        <option value="">All Users</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-1">Event Type</label>
                    <select name="event" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        <option value="">All Events</option>
                        @foreach($eventTypes as $event)
                            <option value="{{ $event }}" {{ request('event') == $event ? 'selected' : '' }}>
                                {{ ucfirst($event) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-1">Date Range</label>
                    <div class="flex gap-2">
                        <input type="date" name="from_date" value="{{ request('from_date') }}" 
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        <input type="date" name="to_date" value="{{ request('to_date') }}"
                               class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                    </div>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-medium py-2 px-4 rounded-lg">
                        Apply Filters
                    </button>
                </div>
            </form>
        </div>

        <!-- Logs Table -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">Time</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">User</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">Event</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">Details</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @forelse($logs as $log)
                            <tr class="hover:bg-zinc-800/50">
                                <td class="px-4 py-3 text-sm text-zinc-300">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if($log->user)
                                        <a href="{{ route('profile.public', ['username' => $log->user->name]) }}" class="text-orange-400 hover:text-orange-300">
                                            {{ $log->user->name }}
                                        </a>
                                    @else
                                        <span class="text-zinc-500">System</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-300">
                                    {{ ucfirst(str_replace(['.', '_'], [' ', ' '], $log->action)) }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-300">
                                    <button onclick="showLogDetails({{ json_encode($log) }})" 
                                            class="text-orange-400 hover:text-orange-300">
                                        View Details
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-300">
                                    {{ $log->ip_address }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-zinc-400">
                                    No logs found matching your criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($logs->hasPages())
                <div class="border-t border-zinc-800 px-4 py-3">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Log Details Modal -->
<div id="logDetailsModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-zinc-900 border border-zinc-800 rounded-lg w-full max-w-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-white">Log Details</h3>
            <button onclick="closeLogModal()" class="text-zinc-400 hover:text-white">
                <span class="material-icons">close</span>
            </button>
        </div>
        <div id="logDetailsContent" class="text-sm text-zinc-300"></div>
        <div class="mt-4 text-right">
            <button onclick="closeLogModal()" 
                    class="px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded">
                Close
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function showLogDetails(log) {
    const modal = document.getElementById('logDetailsModal');
    const content = document.getElementById('logDetailsContent');
    
    let detailsHtml = `
        <div class="grid grid-cols-2 gap-4">
            <div>
                <div class="text-zinc-400 mb-1">Event</div>
                <div class="font-medium text-white">${log.event}</div>
            </div>
            <div>
                <div class="text-zinc-400 mb-1">Time</div>
                <div class="font-medium text-white">${new Date(log.created_at).toLocaleString()}</div>
            </div>
        </div>
        <div class="mt-4">
            <div class="text-zinc-400 mb-1">Changes</div>
            <div class="bg-zinc-800 rounded-lg p-4 font-mono text-sm">
                <div class="mb-2">
                    <span class="text-zinc-400">Old Values:</span>
                    <pre class="text-white">${JSON.stringify(log.old_values, null, 2)}</pre>
                </div>
                <div>
                    <span class="text-zinc-400">New Values:</span>
                    <pre class="text-white">${JSON.stringify(log.new_values, null, 2)}</pre>
                </div>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-4">
            <div>
                <div class="text-zinc-400 mb-1">IP Address</div>
                <div class="font-medium text-white">${log.ip_address}</div>
            </div>
            <div>
                <div class="text-zinc-400 mb-1">User Agent</div>
                <div class="font-medium text-white">${log.user_agent}</div>
            </div>
        </div>
    `;
    
    content.innerHTML = detailsHtml;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeLogModal() {
    const modal = document.getElementById('logDetailsModal');
    modal.classList.remove('flex');
    modal.classList.add('hidden');
}
</script>
@endpush

@endsection