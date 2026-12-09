@extends('layouts.app')

@section('title', 'Payment Cancelled')
@section('meta_description', 'Your payment has been cancelled.')

@section('content')
<div class="py-12">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <div class="w-20 h-20 bg-orange-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                <span class="material-icons text-4xl text-orange-400">cancel</span>
            </div>
            
            <h1 class="text-3xl font-bold text-white mb-4">Payment Cancelled</h1>
            <p class="text-lg text-zinc-400 mb-8">
                Your payment has been cancelled. No charges were made to your account.
            </p>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 mb-8">
                <h2 class="text-xl font-semibold text-white mb-4">Why did this happen?</h2>
                <div class="space-y-4 text-left">
                    <div class="flex items-start">
                        <span class="material-icons text-orange-400 mr-3 mt-1">info</span>
                        <div>
                            <div class="text-white font-medium">Payment Interrupted</div>
                            <div class="text-zinc-400 text-sm">You may have closed the PayPal window or clicked the cancel button</div>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <span class="material-icons text-orange-400 mr-3 mt-1">account_balance_wallet</span>
                        <div>
                            <div class="text-white font-medium">No Charges Made</div>
                            <div class="text-zinc-400 text-sm">Your payment method was not charged and no subscription was created</div>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <span class="material-icons text-orange-400 mr-3 mt-1">replay</span>
                        <div>
                            <div class="text-white font-medium">Try Again Anytime</div>
                            <div class="text-zinc-400 text-sm">You can return to the subscription plans and try again whenever you're ready</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-6 mb-8">
                <h3 class="text-lg font-semibold text-white mb-3">Need Help?</h3>
                <p class="text-zinc-400 text-sm mb-4">
                    If you're experiencing technical difficulties or have questions about our subscription plans, 
                    we're here to help.
                </p>
                <div class="flex items-center justify-center text-sm text-zinc-400">
                    <span class="material-icons mr-2">email</span>
                    Contact us at 
                    <a href="{{ route('support.help') }}" class="text-orange-400 hover:text-orange-300 ml-1">Help Center</a>
                </div>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('subscriptions.plans') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-orange-600 hover:bg-orange-500 text-white rounded-lg font-medium transition-colors">
                    <span class="material-icons mr-2">refresh</span>
                    Try Again
                </a>
                <a href="{{ route('dashboard') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg font-medium transition-colors">
                    <span class="material-icons mr-2">dashboard</span>
                    Go to Dashboard
                </a>
                <a href="{{ route('support.contact') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg font-medium transition-colors">
                    <span class="material-icons mr-2">help</span>
                    Get Help
                </a>
            </div>
            
            <div class="mt-8 text-center">
                <p class="text-zinc-400 text-sm">
                    Questions about our subscription plans? 
                    <a href="{{ route('subscriptions.plans') }}" class="text-orange-400 hover:text-orange-300">View all available plans</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection