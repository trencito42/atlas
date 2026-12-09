@extends('layouts.app')

@section('title', '401 - Unauthorized - ' . config('product.community.name'))
@section('description', 'You need to be logged in to access this page.')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="flex justify-center">
            <div class="w-24 h-24 bg-yellow-500/20 border border-yellow-500/30 rounded-full flex items-center justify-center">
                <i class="fas fa-user-lock text-yellow-400 text-4xl"></i>
            </div>
        </div>

        <!-- Error Content -->
        <div class="space-y-4">
            <div>
                <h1 class="text-6xl font-bold text-white">401</h1>
                <h2 class="mt-2 text-2xl font-semibold text-white">Authentication Required</h2>
            </div>
            
            <p class="text-zinc-400 text-lg">
                You need to be logged in to access this page.
            </p>
            
            <p class="text-zinc-500 text-sm">
                Please sign in to continue or create an account if you don't have one.
            </p>
        </div>

        <!-- Authentication Options -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-white font-semibold mb-4 flex items-center">
                <i class="fas fa-sign-in-alt text-yellow-400 mr-2"></i>
                Authentication Options
            </h3>
            
            @guest
                <div class="space-y-3">
                    <a href="{{ route('login') }}" 
                       class="w-full inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition-colors">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Sign In
                    </a>
                    
                    <a href="{{ route('register') }}" 
                       class="w-full inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                        <i class="fas fa-user-plus mr-2"></i>
                        Create Account
                    </a>
                    
                    <div class="pt-3 border-t border-zinc-800">
                        <a href="{{ route('password.request') }}" 
                           class="text-zinc-400 hover:text-white text-sm transition-colors">
                            Forgot your password?
                        </a>
                    </div>
                </div>
            @else
                <!-- If user is logged in but still getting 401, it might be a permission issue -->
                <div class="text-zinc-400 text-sm space-y-3">
                    <p class="flex items-center">
                        <i class="fas fa-info-circle text-blue-400 mr-2"></i>
                        You are logged in as: <span class="text-white font-medium ml-1">{{ auth()->user()->username }}</span>
                    </p>
                    <p class="text-zinc-500">
                        This might be a session or permission issue. Try refreshing the page or logging out and back in.
                    </p>
                    
                    <div class="flex flex-col gap-2 mt-4">
                        <button onclick="location.reload()" 
                                class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm rounded-lg transition-colors">
                            <i class="fas fa-redo mr-2"></i>
                            Refresh Page
                        </button>
                        
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <button type="submit" 
                                    class="w-full inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white text-sm rounded-lg transition-colors">
                                <i class="fas fa-sign-out-alt mr-2"></i>
                                Sign Out & Restart Session
                            </button>
                        </form>
                    </div>
                </div>
            @endguest
        </div>

        <!-- What you can do without signing in -->
        @guest
        <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
            <h4 class="text-white font-medium mb-3 flex items-center">
                <i class="fas fa-eye text-green-400 mr-2"></i>
                Explore Without Signing In
            </h4>
            <div class="grid grid-cols-1 gap-2">
                <a href="{{ route('servers.index') }}" 
                   class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                    <i class="fas fa-server mr-2"></i>Browse Server List
                </a>
                <a href="{{ route('forums.index') }}" 
                   class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                    <i class="fas fa-comments mr-2"></i>Read Forum Posts
                </a>
                <a href="{{ route('members.index') }}" 
                   class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                    <i class="fas fa-users mr-2"></i>View Member Profiles
                </a>
            </div>
        </div>
        @endguest

        <!-- Back to previous page -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <button onclick="history.back()" 
                        class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Go Back
                </button>
                
                <a href="{{ url('/') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-home mr-2"></i>
                    Home Page
                </a>
            </div>
        </div>

        <!-- Help Section -->
        <div class="pt-6">
            <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                <h5 class="text-white font-medium mb-2 flex items-center">
                    <i class="fas fa-question-circle text-blue-400 mr-2"></i>
                    Need Help?
                </h5>
                <div class="text-zinc-400 text-xs text-left space-y-1">
                    <p>• Make sure you're using the correct login credentials</p>
                    <p>• Clear your browser cache and cookies</p>
                    <p>• Check if you have the required permissions for this page</p>
                    <p>• Contact our support team if the problem persists</p>
                </div>
                
                <div class="mt-3 pt-3 border-t border-zinc-700">
                    <a href="mailto:{{ config('product.community.support_email') }}" 
                       class="inline-flex items-center text-blue-400 hover:text-blue-300 text-sm transition-colors">
                        <i class="fas fa-envelope mr-1"></i>
                        Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Add lock animation */
    @keyframes lockShake {
        0%, 100% {
            transform: translateX(0);
        }
        25% {
            transform: translateX(-3px);
        }
        75% {
            transform: translateX(3px);
        }
    }
    
    .fas.fa-user-lock {
        animation: lockShake 0.5s ease-in-out;
        animation-delay: 0.5s;
    }
</style>
@endpush
@endsection