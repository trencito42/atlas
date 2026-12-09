@extends('admin.layouts.app')

@section('title', 'Active Subscriptions')
@section('description', 'Manage active premium subscriptions for users.')

@section('content')
<div>
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-white">Active Subscriptions</h1>
                <p class="text-zinc-400">Manage current active premium subscriptions</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('admin.subscriptions.gift') }}" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-colors">
                    <span class="material-icons mr-2">card_giftcard</span>
                    <span>Gift Subscription</span>
                </a>
                <a href="{{ route('admin.subscriptions.index') }}" class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white rounded-lg border border-zinc-700 transition-colors">
                    <span class="material-icons mr-2">view_list</span>
                    <span>Subscription Plans</span>
                </a>
                <a href="{{ route('admin.subscriptions.transactions') }}" class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white rounded-lg border border-zinc-700 transition-colors">
                    <span class="material-icons mr-2">receipt</span>
                    <span>Transaction History</span>
                </a>
            </div>
        </div>

        <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden">
            @if($subscriptions->isEmpty())
                <div class="p-8 text-center">
                    <div class="text-zinc-500 text-lg mb-2">No active subscriptions found</div>
                    <p class="text-zinc-600">There are currently no active premium subscriptions.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-zinc-800">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Plan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Start Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Expiry Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Price Paid</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-800">
                            @foreach($subscriptions as $subscription)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8">
                                                <img class="h-8 w-8 rounded-full" src="{{ $subscription->user->avatar_url }}" alt="{{ $subscription->user->name }}">
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-white">{{ $subscription->user->name }}</div>
                                                <div class="text-sm text-zinc-500">{{ $subscription->user->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-white">{{ $subscription->plan->name }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-zinc-300">{{ $subscription->created_at->format('M d, Y') }}</div>
                                        <div class="text-xs text-zinc-500">{{ $subscription->created_at->format('H:i') }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm {{ $subscription->expires_at->isPast() ? 'text-red-400' : 'text-zinc-300' }}">
                                            {{ $subscription->expires_at->format('M d, Y') }}
                                        </div>
                                        <div class="text-xs text-zinc-500">{{ $subscription->expires_at->format('H:i') }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-zinc-300">{{ number_format($subscription->amount_paid, 2) }} {{ $subscription->currency }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">
                                            Active
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center space-x-3">
                                            <!-- Cancel Subscription -->
                                            <form action="{{ route('admin.subscriptions.cancel', $subscription->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this subscription?');">
                                                @csrf
                                                @method('POST')
                                                <button type="submit" class="text-red-500 hover:text-red-400">
                                                    <span class="material-icons">close</span>
                                                </button>
                                            </form>
                                            
                                            <!-- Extend Subscription -->
                                            <button type="button" class="text-blue-500 hover:text-blue-400" onclick="showExtendModal('{{ $subscription->id }}')">
                                                <span class="material-icons">date_range</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-3 bg-zinc-900">
                    {{ $subscriptions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Extend Subscription Modal -->
<div id="extend-modal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-zinc-900 opacity-75"></div>
        </div>

        <div class="inline-block bg-zinc-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="extend-form" action="{{ route('admin.subscriptions.extend', 0) }}" method="POST">
                @csrf
                <input type="hidden" id="subscription_id" name="subscription_id" value="">
                
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg font-medium leading-6 text-white mb-4">Extend Subscription</h3>
                    
                    <div>
                        <label for="days" class="block text-sm font-medium text-zinc-400 mb-2">Extension Period (days)</label>
                        <input type="number" id="days" name="days" class="block w-full bg-zinc-700 border-zinc-600 rounded-md text-white" min="1" value="30">
                    </div>
                    
                    <div class="mt-3">
                        <label for="reason" class="block text-sm font-medium text-zinc-400 mb-2">Reason (optional)</label>
                        <textarea id="reason" name="reason" rows="2" class="block w-full bg-zinc-700 border-zinc-600 rounded-md text-white" placeholder="Reason for extension..."></textarea>
                    </div>
                </div>
                
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-orange-600 text-base font-medium text-white hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Extend
                    </button>
                    <button type="button" onclick="hideExtendModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-zinc-600 shadow-sm px-4 py-2 bg-zinc-700 text-base font-medium text-zinc-300 hover:bg-zinc-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function showExtendModal(subscriptionId) {
        document.getElementById('subscription_id').value = subscriptionId;
        document.getElementById('extend-form').action = "{{ route('admin.subscriptions.extend', '__ID__') }}".replace('__ID__', encodeURIComponent(subscriptionId));
        document.getElementById('extend-modal').classList.remove('hidden');
    }
    
    function hideExtendModal() {
        document.getElementById('extend-modal').classList.add('hidden');
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('extend-modal');
        if (event.target === modal) {
            hideExtendModal();
        }
    });
</script>
@endsection