@extends('admin.layouts.app')

@section('title', 'Manage Subscription Plans')
@section('description', 'Create and manage subscription plans for premium user features.')

@section('content')
<div>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">Subscription Plans</h1>
            <p class="text-zinc-400">Manage premium subscription plans and monitor active subscriptions</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('admin.subscriptions.active') }}" class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white rounded-lg border border-zinc-700 transition-colors">
                <span class="material-icons mr-2">group</span>
                <span>Active Subscriptions ({{ $activeSubscriptions }})</span>
            </a>
            <a href="{{ route('admin.subscriptions.create') }}" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded-lg transition-colors">
                <span class="material-icons mr-2">add_circle</span>
                <span>Create New Plan</span>
            </a>
        </div>
    </div>

    <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-zinc-800">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Plan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Duration</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Group</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800">
                    @forelse($plans as $plan)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10 flex items-center justify-center rounded-lg" style="background-color: {{ $plan->color }}20; color: {{ $plan->color }};">
                                        <span class="material-icons">{{ $plan->icon ?? 'diamond' }}</span>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-white">{{ $plan->name }}</div>
                                        <div class="text-sm text-zinc-500">{{ $plan->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-white">${{ number_format($plan->price, 2) }}</div>
                                <div class="text-sm text-zinc-500">{{ $plan->currency }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-white">{{ $plan->formatted_duration }}</div>
                                <div class="text-sm text-zinc-500">{{ $plan->duration_days }} days</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($plan->group)
                                    <span class="px-2 py-1 text-xs font-medium rounded-full" style="background-color: {{ $plan->group->color }}20; color: {{ $plan->group->color }};">
                                        {{ $plan->group->name }}
                                    </span>
                                @else
                                    <span class="text-zinc-500">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $plan->is_active ? 'bg-green-500/20 text-green-400' : 'bg-zinc-700/20 text-zinc-500' }}">
                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-300">
                                <div class="flex items-center space-x-3">
                                    <a href="{{ route('admin.subscriptions.edit', $plan) }}" class="text-blue-400 hover:text-blue-300" title="Edit">
                                        <span class="material-icons">edit</span>
                                    </a>
                                    <form action="{{ route('admin.subscriptions.destroy', $plan) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this plan?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-300" title="Delete">
                                            <span class="material-icons">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-zinc-400">
                                No subscription plans found. <a href="{{ route('admin.subscriptions.create') }}" class="text-orange-400 hover:text-orange-300">Create your first plan</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6 flex flex-col sm:flex-row gap-6">
        <div class="w-full sm:w-1/2">
            <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-white mb-4">Quick Stats</h2>
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                        <div class="text-zinc-400 text-sm">Active Subscriptions</div>
                        <div class="text-2xl font-bold text-white">{{ $activeSubscriptions }}</div>
                    </div>
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                        <div class="text-zinc-400 text-sm">Available Plans</div>
                        <div class="text-2xl font-bold text-white">{{ count($plans) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full sm:w-1/2">
            <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
                <h2 class="text-lg font-semibold text-white mb-4">Quick Links</h2>
                <ul class="space-y-2">
                    <li>
                        <a href="{{ route('admin.subscriptions.transactions') }}" class="flex items-center text-zinc-300 hover:text-white transition-colors py-1">
                            <span class="material-icons mr-3 text-orange-400">receipt</span>
                            View Transaction History
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('admin.subscriptions.active') }}" class="flex items-center text-zinc-300 hover:text-white transition-colors py-1">
                            <span class="material-icons mr-3 text-orange-400">people</span>
                            View Active Subscribers
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('subscriptions.plans') }}" target="_blank" class="flex items-center text-zinc-300 hover:text-white transition-colors py-1">
                            <span class="material-icons mr-3 text-orange-400">visibility</span>
                            View Public Plans Page
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection