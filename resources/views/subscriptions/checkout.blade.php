@extends('layouts.app')

@section('title', 'Checkout - ' . $plan->name)
@section('meta_description', 'Complete your purchase of ' . $plan->name . ' subscription plan.')

@section('content')
<div class="py-12">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <a href="{{ route('subscriptions.plans') }}" class="inline-flex items-center text-zinc-400 hover:text-white transition-colors">
                <span class="material-icons mr-1 text-sm">arrow_back</span>
                Back to plans
            </a>
        </div>
        
        @php
            // Convert hex color to CSS classes or use default
            $colorClass = match($plan->color) {
                '#f59e0b' => 'amber',
                '#8B5CF6' => 'purple', 
                '#f97316' => 'orange',
                '#3b82f6' => 'blue',
                '#ef4444' => 'red',
                '#f97316' => 'orange',
                '#06b6d4' => 'cyan',
                '#84cc16' => 'lime',
                default => 'orange'
            };
        @endphp
        
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden">
            <!-- Top accent bar -->
            <div class="h-1 bg-{{ $colorClass }}-500"></div>
            
            <div class="p-8">
                <h1 class="text-3xl font-bold text-white mb-8 text-center">Complete Your Purchase</h1>
                
                <!-- Plan Summary -->
                <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-6 mb-8">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-{{ $colorClass }}-500/20 rounded-lg flex items-center justify-center mr-4">
                                <span class="material-icons text-{{ $colorClass }}-400 text-xl">
                                    {{ $plan->icon ?? 'diamond' }}
                                </span>
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-white">{{ $plan->name }}</h2>
                                <p class="text-zinc-400">{{ $plan->description }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-3xl font-bold text-white">${{ number_format($plan->price, 2) }}</div>
                            <div class="text-zinc-400">{{ $plan->duration_days }} days</div>
                        </div>
                    </div>
                </div>
                
                <!-- Plan Features -->
                @if(!empty($plan->features))
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-white mb-4">What you'll get:</h3>
                        <div class="grid md:grid-cols-2 gap-3">
                            @foreach($plan->features as $feature)
                                <div class="flex items-center">
                                    <span class="material-icons text-{{ $colorClass }}-400 mr-3 text-lg">check_circle</span>
                                    <span class="text-zinc-300">{{ $feature }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
                
                <!-- Payment Section -->
                <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-6 mb-8">
                    <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                        <span class="material-icons text-{{ $colorClass }}-400 mr-2">payment</span>
                        Secure Payment via PayPal
                    </h3>
                    
                    <div class="flex items-center mb-4">
                        <div class="w-10 h-10 bg-blue-600 rounded flex items-center justify-center mr-3">
                            <span class="text-white font-bold text-sm"><i class="fab fa-paypal"></i></span>
                        </div>
                        <div>
                            <div class="text-white font-medium">PayPal Secure Checkout</div>
                            <div class="text-zinc-400 text-sm">Pay with your PayPal account, credit card, or debit card</div>
                        </div>
                    </div>
                    
                    <div class="bg-zinc-900 border border-zinc-600 rounded-lg p-4 mb-4">
                        <div class="flex items-center text-green-400 mb-2">
                            <span class="material-icons mr-2 text-sm">security</span>
                            <span class="font-medium">Secure & Protected</span>
                        </div>
                        <ul class="text-zinc-400 text-sm space-y-1">
                            <li>• SSL encrypted payment processing</li>
                            <li>• No credit card details stored on our servers</li>
                            <li>• PayPal buyer protection included</li>
                        </ul>
                    </div>
                </div>
                
                <!-- PayPal Form -->
                @if (empty(config('services.paypal.receiver_email')))
                <div class="rounded-lg border border-amber-500/40 bg-amber-500/10 p-4 text-amber-200 text-sm">
                    Online payments are not configured for this community yet. Please contact the administrators.
                </div>
                @else
                <form action="{{ \App\Http\Controllers\PayPalController::checkoutUrl() }}" method="post" target="_top">
                    <input type="hidden" name="cmd" value="_xclick">
                    <input type="hidden" name="business" value="{{ config('services.paypal.receiver_email') }}">
                    <input type="hidden" name="item_name" value="{{ $plan->name }} - {{ config('product.community.name') }} subscription">
                    <input type="hidden" name="item_number" value="{{ $plan->id }}">
                    <input type="hidden" name="amount" value="{{ $plan->price }}">
                    <input type="hidden" name="currency_code" value="{{ $plan->currency ?? 'USD' }}">
                    <input type="hidden" name="custom" value="{{ auth()->id() }}-{{ $plan->id }}-{{ time() }}">
                    
                    <!-- Return URLs -->
                    <input type="hidden" name="return" value="{{ route('subscriptions.success') }}">
                    <input type="hidden" name="cancel_return" value="{{ route('subscriptions.cancelled') }}">
                    <input type="hidden" name="notify_url" value="{{ route('subscriptions.ipn') }}">
                    
                    <!-- No shipping required -->
                    <input type="hidden" name="no_shipping" value="1">
                    <input type="hidden" name="no_note" value="1">
                    
                    <!-- Auto return -->
                    <input type="hidden" name="rm" value="2">
                    
                    <div class="text-center">
                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-4 bg-{{ $colorClass }}-600 hover:bg-{{ $colorClass }}-500 text-white rounded-lg font-semibold text-lg transition-colors group">
                            <span class="material-icons mr-2 group-hover:scale-110 transition-transform">shopping_cart</span>
                            Pay {{ number_format($plan->price, 2) }} {{ $plan->currency ?? 'USD' }} with PayPal
                        </button>
                    </div>
                </form>
                @endif
                
                <!-- Terms -->
                <div class="mt-8 text-center">
                    <p class="text-zinc-400 text-sm">
                        By completing this purchase, you agree to our 
                        <a href="{{ route('privacy') }}" class="text-{{ $colorClass }}-400 hover:text-{{ $colorClass }}-300">Terms of Service</a> 
                        and 
                        <a href="{{ route('privacy') }}" class="text-{{ $colorClass }}-400 hover:text-{{ $colorClass }}-300">Privacy Policy</a>.
                        Your subscription will be activated immediately upon successful payment.
                    </p>
                </div>
            </div>
        </div>
        
        <!-- FAQ -->
        <div class="mt-8 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Payment Questions</h3>
            <div class="space-y-4 text-sm">
                <div>
                    <div class="text-white font-medium mb-1">When will my subscription activate?</div>
                    <div class="text-zinc-400">Your premium features will be activated immediately after successful payment confirmation.</div>
                </div>
                <div>
                    <div class="text-white font-medium mb-1">Can I cancel my subscription?</div>
                    <div class="text-zinc-400">Yes, you can cancel anytime. Your benefits remain active until the subscription period ends.</div>
                </div>
                <div>
                    <div class="text-white font-medium mb-1">Need help?</div>
                    <div class="text-zinc-400">Contact us at <a href="{{ route('support.help') }}" class="text-{{ $colorClass }}-400 hover:text-{{ $colorClass }}-300">Help Center</a> for any payment issues.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection