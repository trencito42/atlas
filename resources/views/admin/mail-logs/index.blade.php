@extends('admin.layouts.app')

@section('title', 'Mail Logs')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Mail Logs</h1>
        <div class="flex space-x-3">
            <button onclick="document.getElementById('cleanup-modal').classList.remove('hidden')" 
                    class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                <i class="fas fa-trash mr-2"></i>Cleanup Old Logs
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-envelope text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Total Emails</h3>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($stats['total']) }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Sent Successfully</h3>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($stats['sent']) }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Failed/Bounced</h3>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($stats['failed']) }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-clock text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Queued</h3>
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($stats['queued']) }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow mb-6">
        <form method="GET" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                        <option value="">All Statuses</option>
                        <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Sent</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed/Bounced</option>
                        <option value="queued" {{ request('status') === 'queued' ? 'selected' : '' }}>Queued</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Email address or subject..." 
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>
                
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors mr-2">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('admin.mail-logs.index') }}" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors">
                        Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Mail Logs Table -->
    <div class="bg-white rounded-lg shadow">
        <form id="bulk-form" method="POST" action="{{ route('admin.mail-logs.bulk-resend') }}">
            @csrf
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold">Mail Logs</h2>
                    <button type="button" onclick="submitBulkForm()" id="bulk-resend-btn" 
                            class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors hidden">
                        <i class="fas fa-redo mr-2"></i>Resend Selected
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left">
                                    <input type="checkbox" id="select-all" onchange="toggleAllCheckboxes(this)">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">To</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sent At</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Error</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($mailLogs as $log)
                            <tr>
                                <td class="px-6 py-4">
                                    @if($log->canBeResent())
                                    <input type="checkbox" name="mail_log_ids[]" value="{{ $log->id }}" 
                                           class="mail-checkbox" onchange="updateBulkButton()">
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($log->status === 'sent')
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            <i class="fas fa-check-circle mr-1"></i>Sent
                                        </span>
                                    @elseif(in_array($log->status, ['failed', 'bounced']))
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                            <i class="fas fa-exclamation-circle mr-1"></i>{{ ucfirst($log->status) }}
                                        </span>
                                    @else
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                            <i class="fas fa-clock mr-1"></i>{{ ucfirst($log->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900">{{ $log->to_email }}</div>
                                    <div class="text-sm text-gray-500">From: {{ $log->from_email }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900 max-w-xs truncate" title="{{ $log->subject }}">
                                        {{ $log->subject }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $log->sent_at?->format('M j, Y H:i') ?? 'Not sent' }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($log->error_message)
                                    <div class="text-sm text-red-600 max-w-xs truncate" title="{{ $log->error_message }}">
                                        {{ $log->error_message }}
                                    </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <a href="{{ route('admin.mail-logs.show', $log) }}" 
                                       class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    @if($log->canBeResent())
                                    <form method="POST" action="{{ route('admin.mail-logs.resend', $log) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-green-600 hover:text-green-900" 
                                                onclick="return confirm('Resend this email?')">
                                            <i class="fas fa-redo"></i>
                                        </button>
                                    </form>
                                    @endif
                                    
                                    @if($log->status === 'sent')
                                    <button onclick="showBounceModal({{ $log->id }})" class="text-orange-600 hover:text-orange-900">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                                    No mail logs found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $mailLogs->links() }}
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Cleanup Modal -->
<div id="cleanup-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <form method="POST" action="{{ route('admin.mail-logs.cleanup') }}">
            @csrf
            <h3 class="text-lg font-medium text-gray-900 mb-4">Cleanup Old Mail Logs</h3>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Delete logs older than:</label>
                <select name="days" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    <option value="30">30 days</option>
                    <option value="60">60 days</option>
                    <option value="90">90 days</option>
                    <option value="180">6 months</option>
                    <option value="365">1 year</option>
                </select>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="document.getElementById('cleanup-modal').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600"
                        onclick="return confirm('Are you sure you want to delete old mail logs?')">
                    Delete
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Bounce Modal -->
<div id="bounce-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <form id="bounce-form" method="POST">
            @csrf
            <h3 class="text-lg font-medium text-gray-900 mb-4">Mark Email as Bounced</h3>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Bounce Reason:</label>
                <textarea name="reason" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2" 
                          placeholder="Enter the bounce reason (e.g., DNS issues, recipient server rejection)"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="document.getElementById('bounce-modal').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600">
                    Mark as Bounced
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAllCheckboxes(master) {
    const checkboxes = document.querySelectorAll('.mail-checkbox');
    checkboxes.forEach(cb => cb.checked = master.checked);
    updateBulkButton();
}

function updateBulkButton() {
    const checkedBoxes = document.querySelectorAll('.mail-checkbox:checked');
    const bulkBtn = document.getElementById('bulk-resend-btn');
    
    if (checkedBoxes.length > 0) {
        bulkBtn.classList.remove('hidden');
    } else {
        bulkBtn.classList.add('hidden');
    }
}

function submitBulkForm() {
    if (confirm('Resend all selected emails?')) {
        document.getElementById('bulk-form').submit();
    }
}

function showBounceModal(mailLogId) {
    const form = document.getElementById('bounce-form');
    form.action = `/admin/mail-logs/${mailLogId}/bounce`;
    document.getElementById('bounce-modal').classList.remove('hidden');
}
</script>
@endsection