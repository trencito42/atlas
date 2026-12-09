@extends('layouts.app')

@section('title', 'My Subscription')
@section('meta_description', 'Manage your premium subscription and view your subscription history.')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-white mb-6">My Subscription</h1>
        
        <div class="grid md:grid-cols-3 gap-6">
            <!-- Subscription details -->
            <div class="md:col-span-2">
                @if($subscription)
                    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl overflow-hidden mb-6">
                        <div class="border-b border-zinc-800 px-6 py-4 flex items-center justify-between">
                            <div class="flex items-center">
                                <span class="material-icons p-2 rounded-lg text-lg mr-3" 
                                      style="color: {{ $subscription->plan->color }}; background-color: {{ $subscription->plan->color }}20;">
                                    {{ $subscription->plan->icon ?? 'diamond' }}
                                </span>
                                <h2 class="text-lg font-bold text-white">{{ $subscription->plan->name }}</h2>
                            </div>
                            <div class="px-3 py-1 rounded-full {{ $subscription->isActive() ? 'bg-green-500/20 text-green-300' : 'bg-zinc-600/20 text-zinc-400' }}">
                                {{ $subscription->status }}
                            </div>
                        </div>
                        
                        <div class="p-6">
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <div class="text-zinc-400 text-sm mb-1">Subscription Details</div>
                                    <div class="text-white font-medium mb-4">${{ number_format($subscription->amount_paid, 2) }} {{ $subscription->currency }}</div>
                                    
                                    <div class="text-zinc-400 text-sm mb-1">Started On</div>
                                    <div class="text-white font-medium mb-4">{{ $subscription->starts_at->format('M j, Y') }}</div>
                                    
                                    <div class="text-zinc-400 text-sm mb-1">Auto-Renew</div>
                                    <div class="text-white font-medium mb-4">
                                        @if($subscription->auto_renew)
                                            <span class="text-orange-400 flex items-center">
                                                <span class="material-icons mr-1 text-sm">check_circle</span>
                                                Enabled
                                            </span>
                                        @else
                                            <span class="text-zinc-400">Disabled</span>
                                        @endif
                                    </div>
                                </div>
                                
                                <div>
                                    <div class="text-zinc-400 text-sm mb-1">Status</div>
                                    <div class="text-white font-medium mb-4">
                                        @if($subscription->isActive())
                                            <span class="text-orange-400">Active</span>
                                        @elseif($subscription->status === 'cancelled')
                                            <span class="text-amber-400">Cancelled</span>
                                        @else
                                            <span class="text-zinc-400">Inactive</span>
                                        @endif
                                    </div>
                                    
                                    <div class="text-zinc-400 text-sm mb-1">Expires On</div>
                                    <div class="font-medium mb-4 {{ $subscription->isExpiringSoon() ? 'text-amber-400' : 'text-white' }}">
                                        {{ $subscription->expires_at->format('M j, Y') }}
                                        @if($subscription->isExpiringSoon())
                                            <span class="text-amber-400 block text-sm">({{ $subscription->daysLeft() }} days left)</span>
                                        @elseif($subscription->isActive())
                                            <span class="text-zinc-400 block text-sm">({{ $subscription->daysLeft() }} days left)</span>
                                        @else
                                            <span class="text-red-400 block text-sm">(Expired)</span>
                                        @endif
                                    </div>
                                    
                                    <div class="text-zinc-400 text-sm mb-1">XP Multiplier</div>
                                    <div class="text-white font-medium mb-4 flex items-center">
                                        <span class="material-icons text-purple-400 mr-1">trending_up</span>
                                        {{ $subscription->plan->xp_multiplier }}x
                                    </div>
                                </div>
                            </div>
                            
                            <div class="border-t border-zinc-800 mt-4 pt-4">
                                <h3 class="text-lg font-semibold text-white mb-3">Plan Benefits</h3>
                                
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div>
                                        <div class="text-white font-medium mb-2">Features</div>
                                        <ul class="space-y-2">
                                            @foreach($subscription->plan->features as $feature)
                                            <li class="flex items-start">
                                                <span class="material-icons text-orange-400 mr-2 text-sm">check_circle</span>
                                                <span class="text-zinc-300">{{ $feature }}</span>
                                            </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    
                                    @if(!empty($subscription->plan->server_benefits))
                                    <div>
                                        <div class="text-white font-medium mb-2">Server Benefits</div>
                                        <ul class="space-y-2">
                                            @foreach($subscription->plan->server_benefits as $benefit)
                                            <li class="flex items-start">
                                                <span class="material-icons text-blue-400 mr-2 text-sm">games</span>
                                                <span class="text-zinc-300">{{ $benefit }}</span>
                                            </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            
                            @if($subscription->isActive() && $subscription->status !== 'cancelled')
                            <div class="mt-6 pt-6 border-t border-zinc-800">
                                <form action="{{ route('subscriptions.cancel', $subscription->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Are you sure you want to cancel your subscription?')"
                                           class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded-lg">
                                        <span class="material-icons mr-2">cancel</span>
                                        Cancel Subscription
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl overflow-hidden mb-6">
                        <div class="p-8 text-center">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-zinc-800 mb-4">
                                <span class="material-icons text-3xl text-zinc-400">diamond</span>
                            </div>
                            <h2 class="text-xl font-bold text-white mb-2">No Active Subscription</h2>
                            <p class="text-zinc-400 mb-6">You don't have an active subscription at the moment.</p>
                            <a href="{{ route('subscriptions.plans') }}" 
                               class="inline-flex items-center justify-center px-6 py-3 bg-purple-600 hover:bg-purple-500 text-white rounded-lg font-medium transition-colors">
                                <span class="material-icons mr-2">shopping_cart</span>
                                Browse Plans
                            </a>
                        </div>
                    </div>
                @endif
                
                @if(count($transactions) > 0)
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl overflow-hidden">
                    <div class="border-b border-zinc-800 px-6 py-4">
                        <h2 class="text-lg font-bold text-white">Recent Transactions</h2>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-zinc-800">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Type</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-800">
                                @foreach($transactions as $transaction)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-300">
                                        {{ $transaction->created_at->format('M j, Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-white">
                                        ${{ number_format($transaction->amount, 2) }} {{ $transaction->currency }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs rounded-full
                                            @if($transaction->status === 'completed')
                                                bg-green-500/20 text-green-300
                                            @elseif($transaction->status === 'failed')
                                                bg-red-500/20 text-red-300
                                            @elseif($transaction->status === 'refunded')
                                                bg-amber-500/20 text-amber-300
                                            @else
                                                bg-zinc-500/20 text-zinc-300
                                            @endif
                                        ">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-300">
                                        {{ ucfirst($transaction->transaction_type) }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>
            
            <!-- Sidebar -->
            <div>
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl overflow-hidden mb-6">
                    <div class="border-b border-zinc-800 px-6 py-4">
                        <h2 class="text-lg font-bold text-white">Quick Actions</h2>
                    </div>
                    
                    <div class="p-6">
                        <ul class="space-y-2">
                            <li>
                                <a href="{{ route('subscriptions.plans') }}" class="flex items-center text-zinc-300 hover:text-white py-2 transition-colors">
                                    <span class="material-icons mr-3">grid_view</span>
                                    View All Plans
                                </a>
                            </li>
                            @if($subscription && $subscription->isActive())
                                <li>
                                    <a href="#" class="flex items-center text-zinc-300 hover:text-white py-2 transition-colors">
                                        <span class="material-icons mr-3">receipt</span>
                                        View Invoice
                                    </a>
                                </li>
                                <li>
                                    <a href="#" class="flex items-center text-zinc-300 hover:text-white py-2 transition-colors">
                                        <span class="material-icons mr-3">help</span>
                                        Get Support
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
                
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl overflow-hidden">
                    <div class="border-b border-zinc-800 px-6 py-4">
                        <h2 class="text-lg font-bold text-white">Subscription FAQ</h2>
                    </div>
                    
                    <div class="p-6">
                        <div class="space-y-4 text-sm">
                            <div>
                                <h3 class="font-semibold text-white mb-1">How do I cancel my subscription?</h3>
                                <p class="text-zinc-400">You can cancel your subscription using the cancel button on this page. Your benefits will remain active until the subscription period ends.</p>
                            </div>
                            
                            <div>
                                <h3 class="font-semibold text-white mb-1">When will I be charged?</h3>
                                <p class="text-zinc-400">You are charged once when you purchase the subscription. If auto-renewal is enabled, you'll be charged again when the subscription expires.</p>
                            </div>
                            
                            <div>
                                <h3 class="font-semibold text-white mb-1">Can I get a refund?</h3>
                                <p class="text-zinc-400">Please contact support for refund requests within 7 days of purchase.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection