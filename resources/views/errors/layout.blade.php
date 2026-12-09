@extends('layouts.app')

@section('title', ($code ?? 'Error') . ' - ' . config('product.community.name'))
@section('description', $message ?? 'An error occurred on ' . config('product.community.name') . '.')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="flex justify-center">
            <div class="w-24 h-24 bg-orange-500/20 border border-orange-500/30 rounded-full flex items-center justify-center">
                <i class="fas fa-exclamation-circle text-orange-400 text-4xl"></i>
            </div>
        </div>

        <!-- Error Content -->
        <div class="space-y-4">
            <div>
                <h1 class="text-6xl font-bold text-white">{{ $code ?? 'Error' }}</h1>
                <h2 class="mt-2 text-2xl font-semibold text-white">{{ $title ?? 'Something went wrong' }}</h2>
            </div>
            
            <p class="text-zinc-400 text-lg">
                {{ $message ?? 'An unexpected error occurred while processing your request.' }}
            </p>
            
            @if(isset($details))
                <p class="text-zinc-500 text-sm">
                    {{ $details }}
                </p>
            @endif
        </div>

        <!-- Error Information -->
        @if(isset($info) && is_array($info))
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <h3 class="text-white font-semibold mb-3 flex items-center">
                    <i class="fas fa-info-circle text-blue-400 mr-2"></i>
                    Additional Information
                </h3>
                <div class="text-zinc-400 text-sm space-y-2 text-left">
                    @foreach($info as $item)
                        <p>• {{ $item }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Action Buttons -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ url('/') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-home mr-2"></i>
                    Go Home
                </a>
                
                <button onclick="history.back()" 
                        class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Go Back
                </button>
            </div>
            
            <!-- Quick Links -->
            <div class="pt-6 border-t border-zinc-800">
                <p class="text-zinc-400 text-sm mb-4">Try visiting one of these pages:</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('servers.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="fas fa-server mr-1"></i>Servers
                    </a>
                    <a href="{{ route('forums.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="fas fa-comments mr-1"></i>Forums
                    </a>
                    <a href="{{ route('members.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="fas fa-users mr-1"></i>Members
                    </a>
                    @auth
                        <a href="{{ route('conversations.index') }}" 
                           class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                            <i class="fas fa-envelope mr-1"></i>Messages
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        <!-- Help Text -->
        <div class="pt-6">
            <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                <p class="text-zinc-400 text-sm mb-2">
                    <i class="fas fa-clock text-zinc-500 mr-2"></i>
                    Error occurred at: {{ now()->format('Y-m-d H:i:s T') }}
                </p>
                <p class="text-zinc-500 text-xs">
                    If this error persists, please 
                    <a href="{{ url('/contact') }}" class="text-orange-400 hover:text-orange-300 underline">contact our support team</a> 
                    with the information above.
                </p>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Add pulse animation to the error icon */
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.5;
        }
    }
    
    .fas.fa-exclamation-circle {
        animation: pulse 2s ease-in-out infinite;
    }
</style>
@endpush
@endsection