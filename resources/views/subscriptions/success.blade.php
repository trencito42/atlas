@extends('layouts.app')

@section('title', 'Payment Successful')
@section('meta_description', 'Your payment has been processed successfully.')

@section('content')
<div class="py-12">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <div class="w-20 h-20 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                <span class="material-icons text-4xl text-green-400">check_circle</span>
            </div>
            
            <h1 class="text-3xl font-bold text-white mb-4">Payment Successful!</h1>
            <p class="text-lg text-zinc-400 mb-8">
                Thank you for your purchase. Your premium subscription is being activated.
            </p>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 mb-8">
                <h2 class="text-xl font-semibold text-white mb-4">What happens next?</h2>
                <div class="space-y-4 text-left">
                    <div class="flex items-start">
                        <span class="material-icons text-orange-400 mr-3 mt-1">schedule</span>
                        <div>
                            <div class="text-white font-medium">Processing Payment</div>
                            <div class="text-zinc-400 text-sm">Your payment is being verified by PayPal (usually takes 1-2 minutes)</div>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <span class="material-icons text-orange-400 mr-3 mt-1">star</span>
                        <div>
                            <div class="text-white font-medium">Subscription Activation</div>
                            <div class="text-zinc-400 text-sm">Your premium features will be activated automatically once payment is confirmed</div>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <span class="material-icons text-orange-400 mr-3 mt-1">notifications</span>
                        <div>
                            <div class="text-white font-medium">Email Confirmation</div>
                            <div class="text-zinc-400 text-sm">You'll receive an email confirmation with your subscription details</div>
                        </div>
                    </div>
                </div>
            </div>
            
            @if(isset($txn_id))
            <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-4 mb-8">
                <div class="text-sm text-zinc-400">
                    <div class="font-medium text-white mb-1">Transaction Details</div>
                    <div>Transaction ID: <span class="text-orange-400">{{ $txn_id }}</span></div>
                    @if(isset($amount) && isset($currency))
                    <div>Amount: <span class="text-orange-400">${{ $amount }} {{ $currency }}</span></div>
                    @endif
                </div>
            </div>
            @endif
            
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('subscriptions.my') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-orange-600 hover:bg-orange-500 text-white rounded-lg font-medium transition-colors">
                    <span class="material-icons mr-2">account_circle</span>
                    View My Subscriptions
                </a>
                <a href="{{ route('dashboard') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg font-medium transition-colors">
                    <span class="material-icons mr-2">dashboard</span>
                    Go to Dashboard
                </a>
            </div>
            
            @if (config('product.community.support_email'))
            <div class="mt-8 text-center">
                <p class="text-zinc-400 text-sm">
                    Having issues? Contact our support team at
                    <a href="mailto:{{ config('product.community.support_email') }}" class="text-orange-400 hover:text-orange-300">{{ config('product.community.support_email') }}</a>
                </p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection