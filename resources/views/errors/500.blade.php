@extends('layouts.app')

@section('title', '500 - Server Error - ' . config('product.community.name'))
@section('description', 'An internal server error occurred on ' . config('product.community.name') . '. We are working to resolve this issue.')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="flex justify-center">
            <div class="w-24 h-24 bg-yellow-500/20 border border-yellow-500/30 rounded-full flex items-center justify-center">
                <i class="material-icons text-yellow-400 !text-4xl">build</i>
            </div>
        </div>

        <!-- Error Content -->
        <div class="space-y-4">
            <div>
                <h1 class="text-6xl font-bold text-white">500</h1>
                <h2 class="mt-2 text-2xl font-semibold text-white">Server Error</h2>
            </div>
            
            <p class="text-zinc-400 text-lg">
                Something went wrong on our end. We're working to fix it!
            </p>
            
            <p class="text-zinc-500 text-sm">
                Our technical team has been automatically notified of this issue.
            </p>
        </div>

        <!-- Status Information -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-white font-semibold mb-3 flex items-center">
                <i class="material-icons !text-base text-blue-400 mr-2">info</i>
                What happened?
            </h3>
            <div class="text-zinc-400 text-sm space-y-2 text-left">
                <p>• An unexpected error occurred while processing your request</p>
                <p>• Our monitoring systems have been alerted</p>
                <p>• The issue is being investigated by our technical team</p>
                <p>• Most functionality should still be available</p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ url('/') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition-colors">
                    <i class="material-icons !text-base mr-2">home</i>
                    Go Home
                </a>
                
                <button onclick="location.reload()" 
                        class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                    <i class="material-icons !text-base mr-2">refresh</i>
                    Try Again
                </button>
            </div>
            
            <!-- Quick Links -->
            <div class="pt-6 border-t border-zinc-800">
                <p class="text-zinc-400 text-sm mb-4">While we fix this, you can still access:</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('servers.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="material-icons !text-base mr-1">dns</i>Servers
                    </a>
                    <a href="{{ route('forums.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="material-icons !text-base mr-1">forum</i>Forums
                    </a>
                    <a href="{{ route('members.index') }}" 
                       class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                        <i class="material-icons !text-base mr-1">group</i>Members
                    </a>
                    @auth
                        @role('Admin')
                            <a href="{{ route('admin.dashboard') }}" 
                               class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                                <i class="material-icons !text-base mr-1">dashboard</i>Admin
                            </a>
                        @endrole
                    @endauth
                </div>
            </div>
        </div>

        <!-- Help Text -->
        <div class="pt-6">
            <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                <p class="text-zinc-400 text-sm mb-2">
                    <i class="material-icons !text-base text-zinc-500 mr-2">schedule</i>
                    Error occurred at: {{ now()->format('Y-m-d H:i:s T') }}
                </p>
                <p class="text-zinc-500 text-xs">
                    If this error persists, please 
                    <a href="{{ url('/contact') }}" class="text-orange-400 hover:text-orange-300 underline">contact our support team</a> 
                    with the timestamp above.
                </p>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Add rotation animation to the tools icon */
    @keyframes spin-slow {
        from {
            transform: rotate(0deg);
        }
        to {
            transform: rotate(360deg);
        }
    }
    
    .fas.fa-tools {
        animation: spin-slow 3s linear infinite;
    }
</style>
@endpush
@endsection