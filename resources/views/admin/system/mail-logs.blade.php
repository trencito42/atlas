@extends('admin.layouts.app')

@section('title', 'Mail Logs - Admin Panel')

@section('content')
    
    
<div class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-white mb-2 flex items-center">
                    <span class="material-icons text-orange-500 mr-3">mail</span>Mail Logs
                </h1>
                <p class="text-zinc-400">Track all email communications and their delivery status</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg p-4 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-1">Email</label>
                    <input type="email" name="email" value="{{ request('email') }}" 
                           placeholder="Search by email"
                           class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-1">Status</label>
                    <select name="status" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg">
                        <option value="">All Status</option>
                        <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                        <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                        <option value="queued" {{ request('status') == 'queued' ? 'selected' : '' }}>Queued</option>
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

        <!-- Mail Logs Table -->
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">Time</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">To</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">Subject</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-zinc-400 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @forelse($mailLogs as $log)
                            <tr class="hover:bg-zinc-800/50">
                                <td class="px-4 py-3 text-sm text-zinc-300">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-300">
                                    {{ $log->to_email }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-300">
                                    {{ $log->subject }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        @if($log->status === 'sent') bg-orange-500/20 text-orange-400 
                                        @elseif($log->status === 'failed') bg-red-500/20 text-red-400
                                        @else bg-yellow-500/20 text-yellow-400 @endif">
                                        {{ ucfirst($log->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <button onclick="fetchMailDetails({{ $log->id }})"
                                            class="text-orange-400 hover:text-orange-300">
                                        View Details
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-zinc-400">
                                    No mail logs found matching your criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($mailLogs->hasPages())
                <div class="border-t border-zinc-800 px-4 py-3">
                    {{ $mailLogs->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Mail Details Modal -->
    <div id="mailDetailsModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-zinc-900 border border-zinc-800 rounded-lg w-full max-w-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-white">Email Details</h3>
            <button onclick="closeMailModal()" class="text-zinc-400 hover:text-white">
                <span class="material-icons">close</span>
            </button>
        </div>
    <div id="mailDetailsContent" class="text-sm text-zinc-300"></div>
        <div class="mt-4 text-right">
            <button onclick="closeMailModal()" 
                    class="px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded">
                Close
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function fetchMailDetails(id) {
    fetch(`{{ url('/admin/system/mail-logs') }}/${id}`)
        .then(r => r.json())
        .then(log => showMailDetails(log))
        .catch(err => alert('Failed to load mail details'));
}

function showMailDetails(log) {
    const modal = document.getElementById('mailDetailsModal');
    const content = document.getElementById('mailDetailsContent');

    const statusClass = {
        'sent': 'text-orange-400',
        'failed': 'text-red-400',
        'queued': 'text-yellow-400'
    }[log.status];

    // Escape for embedding into srcdoc
    const safeBody = (log.body || '').replace(/<script[\s\S]*?>[\s\S]*?<\/script>/gi, '');

    let detailsHtml = `
        <div class="grid grid-cols-2 gap-4">
            <div>
                <div class="text-zinc-400 mb-1">From</div>
                <div class="font-medium text-white">${log.from_email || ''}</div>
            </div>
            <div>
                <div class="text-zinc-400 mb-1">To</div>
                <div class="font-medium text-white">${log.to_email || ''}</div>
            </div>
        </div>
        <div class="mt-4">
            <div class="text-zinc-400 mb-1">Subject</div>
            <div class="font-medium text-white">${log.subject || ''}</div>
        </div>
        <div class="mt-4">
            <div class="text-zinc-400 mb-1">Status</div>
            <div class="font-medium ${statusClass}">${(log.status || '').toUpperCase()}</div>
        </div>
        ${log.error_message ? `
            <div class="mt-4">
                <div class="text-zinc-400 mb-1">Error Message</div>
                <div class="bg-zinc-800 rounded-lg p-4 text-red-400">${log.error_message}</div>
            </div>
        ` : ''}
        <div class="mt-4">
            <div class="text-zinc-400 mb-1">Email Content</div>
            <div class="bg-zinc-800 rounded-lg p-4">
                <iframe srcdoc="${safeBody.replace(/\"/g, '&quot;')}" class="w-full min-h-[200px] bg-white"></iframe>
            </div>
        </div>
    `;

    content.innerHTML = detailsHtml;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeMailModal() {
    const modal = document.getElementById('mailDetailsModal');
    modal.classList.remove('flex');
    modal.classList.add('hidden');
}
</script>
@endpush

@endsection