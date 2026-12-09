@extends('admin.layouts.app')

@section('title', 'Subscription Transactions')
@section('description', 'View and manage subscription payment transactions.')

@section('content')
<div>
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-white">Subscription Transactions</h1>
                <p class="text-zinc-400">View and manage subscription payment history</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('admin.subscriptions.index') }}" class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white rounded-lg border border-zinc-700 transition-colors">
                    <span class="material-icons mr-2">view_list</span>
                    <span>Subscription Plans</span>
                </a>
                <a href="{{ route('admin.subscriptions.active') }}" class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white rounded-lg border border-zinc-700 transition-colors">
                    <span class="material-icons mr-2">group</span>
                    <span>Active Subscriptions</span>
                </a>
            </div>
        </div>

        <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden">
            <!-- Transaction Filters -->
            <div class="p-4 bg-zinc-800 border-b border-zinc-700">
                <form action="{{ route('admin.subscriptions.transactions') }}" method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <label for="search" class="block text-sm font-medium text-zinc-400 mb-1">Search</label>
                        <input type="text" name="search" id="search" placeholder="Search by user, transaction ID..." value="{{ request('search') }}" class="bg-zinc-700 border border-zinc-600 text-white rounded-md w-full">
                    </div>
                    
                    <div>
                        <label for="status" class="block text-sm font-medium text-zinc-400 mb-1">Status</label>
                        <select name="status" id="status" class="bg-zinc-700 border border-zinc-600 text-white rounded-md w-full">
                            <option value="">All Statuses</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                            <option value="refunded" {{ request('status') == 'refunded' ? 'selected' : '' }}>Refunded</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="date_from" class="block text-sm font-medium text-zinc-400 mb-1">From Date</label>
                        <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="bg-zinc-700 border border-zinc-600 text-white rounded-md w-full">
                    </div>
                    
                    <div>
                        <label for="date_to" class="block text-sm font-medium text-zinc-400 mb-1">To Date</label>
                        <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" class="bg-zinc-700 border border-zinc-600 text-white rounded-md w-full">
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-500 transition">
                            Filter
                        </button>
                    </div>
                </form>
            </div>
            
            @if($transactions->isEmpty())
                <div class="p-8 text-center">
                    <div class="text-zinc-500 text-lg mb-2">No transactions found</div>
                    <p class="text-zinc-600">There are currently no transactions matching your filter criteria.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-zinc-800">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Transaction ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Plan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Payment Method</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-800">
                            @foreach($transactions as $transaction)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-zinc-300">{{ $transaction->transaction_id }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8">
                                                <img class="h-8 w-8 rounded-full" src="{{ $transaction->user->avatar_url }}" alt="{{ $transaction->user->name }}">
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-white">{{ $transaction->user->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-white">
                                            {{ $transaction->subscription->plan->name ?? 'N/A' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-zinc-300">{{ number_format($transaction->amount, 2) }} {{ $transaction->currency }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($transaction->status == 'completed')
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                Completed
                                            </span>
                                        @elseif($transaction->status == 'pending')
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                Pending
                                            </span>
                                        @elseif($transaction->status == 'failed')
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                Failed
                                            </span>
                                        @elseif($transaction->status == 'refunded')
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                Refunded
                                            </span>
                                        @else
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                                {{ ucfirst($transaction->status) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-zinc-300">{{ $transaction->created_at->format('M d, Y') }}</div>
                                        <div class="text-xs text-zinc-500">{{ $transaction->created_at->format('H:i') }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-zinc-300">{{ $transaction->payment_method ?? 'N/A' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button type="button" onclick="showTransactionDetails('{{ $transaction->id }}')" class="text-blue-500 hover:text-blue-400">
                                            <span class="material-icons">visibility</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-3 bg-zinc-900">
                    {{ $transactions->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Transaction Details Modal -->
<div id="details-modal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-zinc-900 opacity-75"></div>
        </div>

        <div class="inline-block bg-zinc-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div id="transaction-details-content" class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <h3 class="text-lg font-medium leading-6 text-white mb-4">Transaction Details</h3>
                
                <div class="space-y-3">
                    <div class="text-sm">
                        <span class="text-zinc-400">Loading transaction details...</span>
                    </div>
                </div>
            </div>
            
            <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" onclick="hideDetailsModal()" class="w-full inline-flex justify-center rounded-md border border-zinc-600 shadow-sm px-4 py-2 bg-zinc-700 text-base font-medium text-zinc-300 hover:bg-zinc-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-500 sm:w-auto sm:text-sm">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function showTransactionDetails(transactionId) {
        const modal = document.getElementById('details-modal');
        const content = document.getElementById('transaction-details-content');
        
        // Show loading state
        content.innerHTML = `
            <h3 class="text-lg font-medium leading-6 text-white mb-4">Transaction Details</h3>
            <div class="text-center py-8">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-t-2 border-b-2 border-orange-500"></div>
                <p class="mt-2 text-zinc-400">Loading transaction details...</p>
            </div>
        `;
        
        modal.classList.remove('hidden');
        
        // In a real implementation, you would fetch the details via AJAX
        // For now, we'll just simulate some data
        setTimeout(() => {
            content.innerHTML = `
                <h3 class="text-lg font-medium leading-6 text-white mb-4">Transaction Details</h3>
                
                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="text-sm font-medium text-zinc-400">Transaction ID:</div>
                        <div class="text-sm text-white">TX_${transactionId}</div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-2">
                        <div class="text-sm font-medium text-zinc-400">Payment ID:</div>
                        <div class="text-sm text-white">PAY_${Math.random().toString(36).substring(2, 10)}</div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-2">
                        <div class="text-sm font-medium text-zinc-400">Gateway:</div>
                        <div class="text-sm text-white">Stripe</div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-2">
                        <div class="text-sm font-medium text-zinc-400">Payment Method:</div>
                        <div class="text-sm text-white">Credit Card (**** 4242)</div>
                    </div>
                    
                    <div class="border-t border-zinc-700 my-3 pt-3">
                        <h4 class="text-md font-semibold text-white mb-2">Transaction Notes</h4>
                        <p class="text-sm text-zinc-300">
                            Payment processed successfully. No issues reported.
                        </p>
                    </div>
                    
                    <div class="border-t border-zinc-700 my-3 pt-3">
                        <h4 class="text-md font-semibold text-white mb-2">Timeline</h4>
                        <div class="space-y-2">
                            <div class="flex">
                                <div class="flex-shrink-0 text-orange-500">
                                    <span class="material-icons text-sm">check_circle</span>
                                </div>
                                <div class="ml-2">
                                    <p class="text-sm text-white">Payment completed</p>
                                    <p class="text-xs text-zinc-500">2 days ago</p>
                                </div>
                            </div>
                            <div class="flex">
                                <div class="flex-shrink-0 text-blue-500">
                                    <span class="material-icons text-sm">pending</span>
                                </div>
                                <div class="ml-2">
                                    <p class="text-sm text-white">Payment processing</p>
                                    <p class="text-xs text-zinc-500">2 days ago</p>
                                </div>
                            </div>
                            <div class="flex">
                                <div class="flex-shrink-0 text-zinc-500">
                                    <span class="material-icons text-sm">schedule</span>
                                </div>
                                <div class="ml-2">
                                    <p class="text-sm text-white">Payment initiated</p>
                                    <p class="text-xs text-zinc-500">2 days ago</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }, 500);
    }
    
    function hideDetailsModal() {
        document.getElementById('details-modal').classList.add('hidden');
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('details-modal');
        if (event.target === modal) {
            hideDetailsModal();
        }
    });
</script>
@endsection