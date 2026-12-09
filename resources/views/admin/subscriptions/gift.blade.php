@extends('admin.layouts.app')

@section('title', 'Gift Subscription')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 lg:mb-8">
            <div class="flex items-center text-sm text-zinc-400 mb-4">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">dashboard</span>Admin
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <a href="{{ route('admin.subscriptions.active') }}" class="hover:text-orange-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">card_membership</span>Subscriptions
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <span class="text-white">Gift Subscription</span>
            </div>
            <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                <span class="material-icons text-orange-500 mr-3">card_giftcard</span>
                Gift Subscription
            </h1>
            <p class="text-zinc-400 text-sm lg:text-base">Grant premium access to users as a gift</p>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-orange-500/20 border border-orange-500/30 text-orange-400 px-4 py-3 rounded-lg">
                <div class="flex items-center">
                    <span class="material-icons mr-2">check_circle</span>
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg">
                <div class="flex items-center mb-2">
                    <span class="material-icons mr-2">error</span>
                    <span class="font-medium">Please fix the following errors:</span>
                </div>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Gift Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <form method="POST" action="{{ route('admin.subscriptions.gift.process') }}" class="space-y-6">
                @csrf

                <!-- User Selection -->
                <div>
                    <label for="username" class="block text-sm font-medium text-zinc-200 mb-2">
                        <span class="material-icons text-sm mr-1 align-text-bottom">person</span>
                        Username
                    </label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           value="{{ old('username') }}"
                           placeholder="Enter username to gift subscription to"
                           class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors"
                           required>
                    <p class="text-xs text-zinc-400 mt-1">The exact username of the user to receive the gift</p>
                </div>

                <!-- Plan Selection -->
                <div>
                    <label for="plan_id" class="block text-sm font-medium text-zinc-200 mb-2">
                        <span class="material-icons text-sm mr-1 align-text-bottom">card_membership</span>
                        Subscription Plan
                    </label>
                    <select id="plan_id" 
                            name="plan_id" 
                            class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors"
                            required>
                        <option value="">Select a plan...</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" 
                                    data-duration="{{ $plan->duration_days }}"
                                    data-price="{{ $plan->price }}"
                                    data-currency="{{ $plan->currency }}"
                                    {{ old('plan_id') == $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }} - {{ $plan->duration_days }} days ({{ $plan->price }} {{ $plan->currency }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Custom Duration -->
                <div>
                    <label for="custom_duration" class="block text-sm font-medium text-zinc-200 mb-2">
                        <span class="material-icons text-sm mr-1 align-text-bottom">schedule</span>
                        Custom Duration (Optional)
                    </label>
                    <div class="flex items-center space-x-3">
                        <input type="number" 
                               id="custom_duration" 
                               name="custom_duration" 
                               value="{{ old('custom_duration') }}"
                               min="1" 
                               max="3650"
                               placeholder="Days"
                               class="w-24 px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors">
                        <span class="text-zinc-400 text-sm">days (leave empty to use plan default)</span>
                    </div>
                    <p class="text-xs text-zinc-400 mt-1">Override the plan's default duration (1-3650 days)</p>
                </div>

                <!-- Gift Message -->
                <div>
                    <label for="gift_message" class="block text-sm font-medium text-zinc-200 mb-2">
                        <span class="material-icons text-sm mr-1 align-text-bottom">message</span>
                        Personal Message (Optional)
                    </label>
                    <textarea id="gift_message" 
                              name="gift_message" 
                              rows="3"
                              maxlength="500"
                              placeholder="Add a personal message to include with the gift..."
                              class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors resize-none">{{ old('gift_message') }}</textarea>
                    <p class="text-xs text-zinc-400 mt-1">Optional personal message (max 500 characters)</p>
                </div>

                <!-- Actions -->
                <div class="flex justify-between items-center pt-4 border-t border-zinc-800">
                    <a href="{{ route('admin.subscriptions.active') }}" 
                       class="px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg transition-colors">
                        <span class="material-icons text-sm mr-1 align-text-bottom">arrow_back</span>
                        Back to Subscriptions
                    </a>
                    
                    <button type="submit" 
                            class="px-6 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-colors font-medium">
                        <span class="material-icons text-sm mr-1 align-text-bottom">card_giftcard</span>
                        Gift Subscription
                    </button>
                </div>
            </form>
        </div>

        <!-- Info Box -->
        <div class="mt-6 bg-blue-500/10 border border-blue-500/30 rounded-lg p-4">
            <div class="flex items-start">
                <span class="material-icons text-blue-400 mr-3 mt-0.5">info</span>
                <div class="text-blue-400 text-sm">
                    <h3 class="font-medium mb-2">How Gift Subscriptions Work:</h3>
                    <ul class="space-y-1 text-xs">
                        <li>• If the user has an active subscription, the gift duration will be added to their current expiration date</li>
                        <li>• If the user has no active subscription, a new subscription will be created</li>
                        <li>• The user will receive an email notification and in-app notification about the gift</li>
                        <li>• Group permissions will be automatically applied if the plan includes a group</li>
                        <li>• The transaction will be recorded as a gift with $0 amount</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Add some JavaScript to show plan details when selected
document.getElementById('plan_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    if (selectedOption.value) {
        const duration = selectedOption.dataset.duration;
        const price = selectedOption.dataset.price;
        const currency = selectedOption.dataset.currency;
        
        // You can add UI feedback here showing the selected plan details
        console.log(`Selected plan: ${duration} days, ${price} ${currency}`);
    }
});
</script>
@endsection