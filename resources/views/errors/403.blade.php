@extends('layouts.app')

@section('title', '403 - Access Forbidden - ' . config('product.community.name'))
@section('description', 'You do not have permission to access this resource on ' . config('product.community.name') . '.')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="flex justify-center">
            <div class="w-24 h-24 bg-orange-500/20 border border-orange-500/30 rounded-full flex items-center justify-center">
                <i class="fas fa-lock text-orange-400 text-4xl"></i>
            </div>
        </div>

        <!-- Error Content -->
        <div class="space-y-4">
            <div>
                <h1 class="text-6xl font-bold text-white">403</h1>
                <h2 class="mt-2 text-2xl font-semibold text-white">Access Forbidden</h2>
            </div>
            
            <p class="text-zinc-400 text-lg">
                You don't have permission to access this resource.
            </p>
            
            <p class="text-zinc-500 text-sm">
                This page is restricted and requires special privileges to view.
            </p>
        </div>

        <!-- Access Information -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-white font-semibold mb-3 flex items-center">
                <i class="fas fa-shield-alt text-orange-400 mr-2"></i>
                Access Requirements
            </h3>
            <div class="text-zinc-400 text-sm space-y-2 text-left">
                @guest
                    <p>• You need to be logged in to access this page</p>
                    <p>• Some features require account registration</p>
                @endguest
                @auth
                    <p>• This resource requires elevated permissions</p>
                    <p>• Contact an administrator if you need access</p>
                    <p>• Your current role may not have sufficient privileges</p>
                @endauth
                <p>• Check if you're accessing the correct URL</p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                @guest
                    <a href="{{ route('login') }}" 
                       class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition-colors">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Log In
                    </a>
                @else
                    <a href="{{ url('/') }}" 
                       class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition-colors">
                        <i class="fas fa-home mr-2"></i>
                        Go Home
                    </a>
                @endguest
                
                <button onclick="history.back()" 
                        class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Go Back
                </button>
            </div>
            
            <!-- Quick Links -->
            <div class="pt-6 border-t border-zinc-800">
                <p class="text-zinc-400 text-sm mb-4">You can still access these public areas:</p>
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
                    @guest
                        <a href="{{ route('register') }}" 
                           class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                            <i class="fas fa-user-plus mr-1"></i>Register
                        </a>
                    @endguest
                </div>
            </div>
        </div>

        <!-- Help Text -->
        <div class="pt-6">
            <p class="text-zinc-500 text-xs">
                Need help? 
                <a href="{{ url('/contact') }}" class="text-orange-400 hover:text-orange-300 underline">Contact support</a> 
                or check our 
                <a href="{{ url('/help') }}" class="text-orange-400 hover:text-orange-300 underline">help documentation</a>.
            </p>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Add shake animation to the lock icon */
    @keyframes shake {
        0%, 100% {
            transform: translateX(0);
        }
        10%, 30%, 50%, 70%, 90% {
            transform: translateX(-2px);
        }
        20%, 40%, 60%, 80% {
            transform: translateX(2px);
        }
    }
    
    .fas.fa-lock {
        animation: shake 2s ease-in-out infinite;
    }
</style>
@endpush
@endsection