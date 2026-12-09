@extends('layouts.app')

@section('title', 'Premium Plans')
@section('meta_description', 'Upgrade your account with premium plans to unlock exclusive features on our forums and game servers.')

@section('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "Product",
  "name": "{{ config('product.community.name') }} Premium Plans",
  "description": "Premium subscription plans for enhanced gaming and forum experience",
  "brand": {
    "@type": "Brand",
    "name": "{{ config('product.community.name') }}"
  },
  "offers": [
    @foreach($plans as $index => $plan)
    {
      "@type": "Offer",
      "name": {!! json_encode($plan->name) !!},
      "price": "{{ number_format($plan->price, 2) }}",
      "priceCurrency": "{{ $plan->currency }}",
      "availability": "https://schema.org/InStock"
    }@if(!$loop->last),@endif
    @endforeach
  ]
}
</script>
@endsection

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
                Premium <span class="text-orange-400">Plans</span>
            </h1>
            <p class="text-xl text-zinc-400 max-w-2xl mx-auto">
                Unlock exclusive features and enhance your gaming experience with our premium subscription plans
            </p>
        </div>

        <!-- Current Subscription Status (if user is authenticated and has subscription) -->
        @auth
            @if(auth()->user()->hasActiveSubscription())
                @php
                    $subscription = auth()->user()->getActiveSubscription();
                @endphp
                <div class="mb-8 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-white mb-2">Current Subscription</h3>
                            <p class="text-zinc-400">
                                You have an active <span class="text-orange-400 font-medium">{{ $subscription->plan->name }}</span> subscription
                                @if($subscription->is_cancelled)
                                    <span class="text-yellow-400">(Cancelled - Active until {{ $subscription->expires_at->format('F j, Y') }})</span>
                                @else
                                    (Active until {{ $subscription->expires_at->format('F j, Y') }})
                                @endif
                            </p>
                        </div>
                        <div class="flex gap-3">
                            @if(!$subscription->is_cancelled)
                                <form method="POST" action="{{ route('subscriptions.cancel', $subscription) }}" onsubmit="return confirm('Are you sure you want to cancel your subscription? You will retain access until {{ $subscription->expires_at->format('F j, Y') }}.')">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-lg font-medium transition-colors">
                                        Cancel Subscription
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('subscriptions.my') }}" class="px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg font-medium transition-colors">
                                Manage Subscription
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        @endauth

        <!-- Plans Grid -->
        <div class="grid lg:grid-cols-2 xl:grid-cols-{{ count($plans) > 2 ? '3' : '2' }} gap-8 mb-16">
            @foreach($plans as $plan)
                @php
                    // Use actual hex color for styling
                    $planColor = $plan->color ?: '#f97316'; // Default to orange if no color set
                    
                    // Generate lighter/darker variants for hover effects
                    $colorRgb = sscanf($planColor, "#%02x%02x%02x");
                    $hoverBorderColor = sprintf('#%02x%02x%02x', 
                        min(255, $colorRgb[0] + 30), 
                        min(255, $colorRgb[1] + 30), 
                        min(255, $colorRgb[2] + 30)
                    );
                @endphp
                
                <div class="relative bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden transition-all duration-300 group" 
                     style="--plan-color: {{ $planColor }}; --plan-hover-border: {{ $hoverBorderColor }};"
                     onmouseover="this.style.borderColor = '{{ $hoverBorderColor }}50'"
                     onmouseout="this.style.borderColor = '#27272a'">
                    <!-- Top accent bar -->
                    <div class="absolute inset-x-0 top-0 h-1" style="background-color: {{ $planColor }};"></div>
                    
                    <!-- Popular badge (for highest price plan) -->
                    @if($plan->price == $plans->max('price'))
                        <div class="absolute top-4 right-4 px-3 py-1 text-white text-sm font-medium rounded-full" 
                             style="background-color: {{ $planColor }};">
                            Most Popular
                        </div>
                    @endif
                    
                    <div class="p-8">
                        <!-- Plan Header -->
                        <div class="text-center mb-8">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-xl mb-4" 
                                 style="background-color: {{ $planColor }}20;">
                                <span class="material-icons text-3xl" style="color: {{ $planColor }};">
                                    {{ $plan->icon ?? 'diamond' }}
                                </span>
                            </div>
                            <h2 class="text-2xl font-bold text-white mb-2">{{ $plan->name }}</h2>
                            
                            <!-- Badge Image Display -->
                            @if($plan->badge_id && $plan->badge && $plan->badge->image_path)
                                <div class="flex justify-center mb-4">
                                    <img src="{{ asset($plan->badge->image_path) }}" 
                                         alt="{{ $plan->badge->name }} Badge" 
                                         class="h-full object-contain"
                                         >
                                </div>
                            @endif
                            
                            <p class="text-zinc-400 mb-6">{{ $plan->description }}</p>
                            
                            <!-- Group and Badge Info -->
                            @if($plan->group_id || $plan->badge_id)
                                <div class="flex flex-wrap justify-center gap-2 mb-4">
                                    @if($plan->group_id)
                                        <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                                             style="background-color: {{ $planColor }}20; color: {{ $planColor }};">
                                            <span class="material-icons text-sm mr-1">group</span>
                                            {{ $plan->group->name ?? 'VIP Group' }}
                                        </div>
                                    @endif
                                    @if($plan->badge_id)
                                        <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                                             style="background-color: {{ $planColor }}20; color: {{ $planColor }};">
                                            <span class="material-icons text-sm mr-1">military_tech</span>
                                            Premium Badge
                                        </div>
                                    @endif
                                </div>
                            @endif
                            
                            <!-- Price -->
                            <div class="text-center">
                                <div class="text-4xl font-bold text-white mb-1">
                                    ${{ number_format($plan->price, 2) }}
                                </div>
                                <div class="text-zinc-500">per {{ $plan->duration_days }} days</div>
                            </div>
                        </div>
                        
                        <!-- Features -->
                        @if(!empty($plan->features))
                            <div class="mb-8">
                                <h3 class="text-white font-semibold mb-4 flex items-center">
                                    <span class="material-icons mr-2" style="color: {{ $planColor }};">star</span>
                                    Features
                                </h3>
                                <ul class="space-y-3">
                                    @foreach($plan->features as $feature)
                                        <li class="flex items-center">
                                            <span class="material-icons mr-3 text-lg" style="color: {{ $planColor }};">check_circle</span>
                                            <span class="text-zinc-300">{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        
                        <!-- Plan Benefits (Group, Badge, etc.) -->
                        @if($plan->group_id || $plan->badge_id || $plan->all_servers_access)
                            <div class="mb-8">
                                <h3 class="text-white font-semibold mb-4 flex items-center">
                                    <span class="material-icons mr-2" style="color: {{ $planColor }};">card_membership</span>
                                    Premium Benefits
                                </h3>
                                <ul class="space-y-3">
                                    @if($plan->group_id && $plan->group)
                                        <li class="flex items-center">
                                            <span class="material-icons mr-3 text-lg" style="color: {{ $planColor }};">group</span>
                                            <span class="text-zinc-300">Join <strong>{{ $plan->group->name }}</strong> group</span>
                                        </li>
                                    @endif
                                    @if($plan->badge_id)
                                        <li class="flex items-center">
                                            <span class="material-icons mr-3 text-lg" style="color: {{ $planColor }};">military_tech</span>
                                            <span class="text-zinc-300">Exclusive premium badge</span>
                                        </li>
                                    @endif
                                    @if($plan->all_servers_access)
                                        <li class="flex items-center">
                                            <span class="material-icons mr-3 text-lg" style="color: {{ $planColor }};">dns</span>
                                            <span class="text-zinc-300">Access to all premium servers</span>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif
                        
                        <!-- Server Benefits -->
                        @if(!empty($plan->server_benefits))
                            <div class="mb-8">
                                <h3 class="text-white font-semibold mb-4 flex items-center">
                                    <span class="material-icons mr-2" style="color: {{ $planColor }};">games</span>
                                    Server Benefits
                                </h3>
                                <ul class="space-y-3">
                                    @foreach($plan->server_benefits as $benefit)
                                        <li class="flex items-center">
                                            <span class="material-icons mr-3 text-lg" style="color: {{ $planColor }};">games</span>
                                            <span class="text-zinc-300">{{ $benefit }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        
                        <!-- XP Multiplier -->
                        @if($plan->xp_multiplier > 1)
                            <div class="mb-8">
                                <div class="rounded-lg p-4 text-center" 
                                     style="background-color: {{ $planColor }}20; border: 1px solid {{ $planColor }}30;">
                                    <span class="material-icons mr-2" style="color: {{ $planColor }};">trending_up</span>
                                    <span class="text-white font-semibold">{{ $plan->xp_multiplier }}x XP Boost</span>
                                </div>
                            </div>
                        @endif
                        
                        <!-- CTA Button -->
                        <div class="mt-8">
                            @auth
                                @if(auth()->user()->hasActiveSubscription())
                                    @if(auth()->user()->currentSubscription()->plan_id == $plan->id)
                                        <button disabled class="w-full py-4 bg-zinc-800 text-zinc-400 rounded-lg font-semibold cursor-not-allowed">
                                            Current Plan
                                        </button>
                                    @else
                                        <a href="{{ route('subscriptions.checkout', $plan->slug) }}" 
                                           class="w-full inline-flex items-center justify-center py-4 text-white rounded-lg font-semibold transition-colors"
                                           style="background-color: {{ $planColor }};"
                                           onmouseover="this.style.backgroundColor='{{ $hoverBorderColor }}'"
                                           onmouseout="this.style.backgroundColor='{{ $planColor }}'">
                                            <span class="material-icons mr-2">upgrade</span>
                                            Upgrade to This Plan
                                        </a>
                                    @endif
                                @else
                                    <a href="{{ route('subscriptions.checkout', $plan->slug) }}" 
                                       class="w-full inline-flex items-center justify-center py-4 text-white rounded-lg font-semibold transition-colors"
                                       style="background-color: {{ $planColor }};"
                                       onmouseover="this.style.backgroundColor='{{ $hoverBorderColor }}'"
                                       onmouseout="this.style.backgroundColor='{{ $planColor }}'">
                                        <span class="material-icons mr-2">shopping_cart</span>
                                        Subscribe Now
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('login') }}" 
                                   class="w-full inline-flex items-center justify-center py-4 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg font-semibold transition-colors">
                                    <span class="material-icons mr-2">login</span>
                                    Login to Subscribe
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        
        <!-- Benefits Section -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-8 mb-16">
            <h3 class="text-2xl font-bold text-center text-white mb-8">
                Why Choose Premium?
            </h3>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-orange-500/20 rounded-xl mb-4">
                        <span class="material-icons text-3xl text-orange-400">flash_on</span>
                    </div>
                    <h4 class="text-xl font-semibold text-white mb-2">Instant Activation</h4>
                    <p class="text-zinc-400">Your premium features activate immediately upon successful payment. No waiting, no delays.</p>
                </div>
                
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-500/20 rounded-xl mb-4">
                        <span class="material-icons text-3xl text-blue-400">security</span>
                    </div>
                    <h4 class="text-xl font-semibold text-white mb-2">Secure Payments</h4>
                    <p class="text-zinc-400">All payments are processed securely through PayPal with industry-standard encryption.</p>
                </div>
                
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-purple-500/20 rounded-xl mb-4">
                        <span class="material-icons text-3xl text-purple-400">support_agent</span>
                    </div>
                    <h4 class="text-xl font-semibold text-white mb-2">Premium Support</h4>
                    <p class="text-zinc-400">Get priority assistance from our dedicated support team whenever you need help.</p>
                </div>
            </div>
        </div>
        
        <!-- FAQ Section -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-8">
            <h3 class="text-2xl font-bold text-center text-white mb-8">
                Frequently Asked Questions
            </h3>
            
            <div class="grid md:grid-cols-2 gap-8">
                <div class="space-y-6">
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-2 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">help</span>
                            How do subscriptions work?
                        </h4>
                        <p class="text-zinc-400 pl-6">Subscriptions are charged once through PayPal and last for the duration specified in the plan. Your benefits activate immediately and you'll be notified before expiration.</p>
                    </div>
                    
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-2 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">cancel</span>
                            Can I cancel my subscription?
                        </h4>
                        <p class="text-zinc-400 pl-6">Yes, you can cancel your subscription at any time. Your premium benefits will remain active until your current subscription period ends.</p>
                    </div>
                    
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-2 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">swap_horiz</span>
                            How do I change my plan?
                        </h4>
                        <p class="text-zinc-400 pl-6">You can upgrade to a different plan at any time. The new benefits will be applied immediately and your billing period will be adjusted accordingly.</p>
                    </div>
                </div>
                
                <div class="space-y-6">
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-2 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">payment</span>
                            What payment methods do you accept?
                        </h4>
                        <p class="text-zinc-400 pl-6">We accept payments through PayPal, which supports credit cards, debit cards, and PayPal balance. All transactions are secure and encrypted.</p>
                    </div>
                    
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-2 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">refresh</span>
                            Do subscriptions auto-renew?
                        </h4>
                        <p class="text-zinc-400 pl-6">No, our subscriptions are one-time payments and do not automatically renew. You'll need to manually renew your subscription when it expires.</p>
                    </div>
                    
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-2 flex items-center">
                            <span class="material-icons text-orange-400 mr-2">support</span>
                            Need help with your subscription?
                        </h4>
                        <p class="text-zinc-400 pl-6">Contact our support team at <a href="{{ route('support.help') }}" class="text-orange-400 hover:text-orange-300">Help Center</a> for any subscription-related questions or issues.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection