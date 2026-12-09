@extends('layouts.app')

@section('title', '429 - Too Many Requests - ' . config('product.community.name'))
@section('description', 'You have made too many requests. Please wait before trying again.')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="flex justify-center">
            <div class="w-24 h-24 bg-purple-500/20 border border-purple-500/30 rounded-full flex items-center justify-center">
                <i class="fas fa-tachometer-alt text-purple-400 text-4xl"></i>
            </div>
        </div>

        <!-- Error Content -->
        <div class="space-y-4">
            <div>
                <h1 class="text-6xl font-bold text-white">429</h1>
                <h2 class="mt-2 text-2xl font-semibold text-white">Too Many Requests</h2>
            </div>
            
            <p class="text-zinc-400 text-lg">
                Whoa there! You're moving a bit too fast.
            </p>
            
            <p class="text-zinc-500 text-sm">
                Please wait a moment before making another request.
            </p>
        </div>

        <!-- Rate Limit Information -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-white font-semibold mb-3 flex items-center">
                <i class="fas fa-clock text-purple-400 mr-2"></i>
                Rate Limit Details
            </h3>
            <div class="text-zinc-400 text-sm space-y-2 text-left">
                <p>• You've exceeded the maximum number of requests</p>
                <p>• This helps keep our servers running smoothly</p>
                <p>• Rate limits reset automatically over time</p>
                <p>• Most users won't encounter this limit</p>
            </div>
        </div>

        <!-- Countdown Timer -->
        <div class="bg-purple-500/10 border border-purple-500/20 rounded-lg p-4">
            <h4 class="text-white font-medium mb-2 flex items-center">
                <i class="fas fa-hourglass-half text-purple-400 mr-2"></i>
                Please wait...
            </h4>
            <div class="text-purple-300 text-sm">
                <div id="countdown" class="font-mono text-lg">
                    Rate limit will reset shortly
                </div>
                <p class="text-zinc-400 text-xs mt-2">
                    You can try your request again after the cooldown period.
                </p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <button onclick="location.reload()" 
                        class="inline-flex items-center justify-center px-6 py-3 bg-red-500 hover:bg-red-600 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-redo mr-2"></i>
                    Try Again
                </button>
                
                <a href="{{ url('/') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-home mr-2"></i>
                    Go Home
                </a>
            </div>
            
            <!-- Alternative Actions -->
            <div class="pt-6 border-t border-zinc-800">
                <p class="text-zinc-400 text-sm mb-4">While you wait, try these actions:</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('servers.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="fas fa-server mr-1"></i>Browse Servers
                    </a>
                    <a href="{{ route('forums.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="fas fa-comments mr-1"></i>Visit Forums
                    </a>
                    <a href="{{ route('members.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="fas fa-users mr-1"></i>View Members
                    </a>
                </div>
            </div>
        </div>

        <!-- Tips -->
        <div class="pt-6">
            <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                <h5 class="text-white font-medium mb-2 flex items-center">
                    <i class="fas fa-lightbulb text-yellow-400 mr-2"></i>
                    Tips to avoid rate limits:
                </h5>
                <div class="text-zinc-400 text-xs text-left space-y-1">
                    <p>• Avoid rapid clicking or refreshing</p>
                    <p>• Use bookmarks instead of typing URLs repeatedly</p>
                    <p>• Consider using our mobile app for better performance</p>
                    <p>• Contact support if you frequently hit this limit</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Add speedometer animation */
    @keyframes speedometer {
        0% {
            transform: rotate(-45deg);
        }
        50% {
            transform: rotate(45deg);
        }
        100% {
            transform: rotate(-45deg);
        }
    }
    
    .fas.fa-tachometer-alt {
        animation: speedometer 2s ease-in-out infinite;
    }
</style>
@endpush

@push('scripts')
<script>
    // Countdown timer for rate limit reset (estimate)
    let timeRemaining = 60; // 60 seconds default
    const countdownElement = document.getElementById('countdown');
    
    function updateCountdown() {
        if (timeRemaining <= 0) {
            countdownElement.textContent = 'You can try again now!';
            clearInterval(countdownInterval);
            
            // Show reload button more prominently
            const reloadBtn = document.querySelector('button[onclick="location.reload()"]');
            if (reloadBtn) {
                reloadBtn.classList.add('animate-pulse');
                reloadBtn.innerHTML = '<i class="fas fa-redo mr-2"></i>Try Again Now!';
            }
            return;
        }
        
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        
        if (minutes > 0) {
            countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        } else {
            countdownElement.textContent = `${seconds} seconds`;
        }
        
        timeRemaining--;
    }
    
    // Update countdown every second
    updateCountdown(); // Initial call
    const countdownInterval = setInterval(updateCountdown, 1000);
    
    // Auto-reload when countdown reaches zero
    setTimeout(() => {
        if (confirm('Rate limit has expired. Would you like to reload the page?')) {
            location.reload();
        }
    }, 60000);
</script>
@endpush
@endsection