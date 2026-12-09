@extends('layouts.app')

@section('title', '404 - Page Not Found - ' . config('product.community.name'))
@section('description', 'The page you are looking for could not be found on ' . config('product.community.name') . '.')

@section('content')
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="flex justify-center">
            <div class="w-24 h-24 bg-orange-500/20 border border-orange-500/30 rounded-full flex items-center justify-center">
                <i class="material-icons text-orange-400 !text-4xl">warning</i>
            </div>
        </div>

        <!-- Error Content -->
        <div class="space-y-4">
            <div>
                <h1 class="text-6xl font-bold text-white">404</h1>
                <h2 class="mt-2 text-2xl font-semibold text-white">Page Not Found</h2>
            </div>
            
            <p class="text-zinc-400 text-lg">
                Oops! The page you're looking for doesn't exist or has been moved.
            </p>
            
            <p class="text-zinc-500 text-sm">
                The link you followed may be broken, or the page may have been removed.
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ url('/') }}" 
                   class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition-colors">
                    <i class="material-icons !text-base mr-2">home</i>
                    Go Home
                </a>
                
                <button onclick="history.back()" 
                        class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white font-medium rounded-lg transition-colors">
                    <i class="material-icons !text-base mr-2">arrow_back</i>
                    Go Back
                </button>
            </div>
            
            <!-- Quick Links -->
            <div class="pt-6 border-t border-zinc-800">
                <p class="text-zinc-400 text-sm mb-4">Or try one of these popular pages:</p>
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
                        <a href="{{ route('conversations.index') }}" 
                           class="inline-flex items-center px-3 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white text-sm rounded-md transition-colors">
                            <i class="material-icons !text-base mr-1">email</i>Messages
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        <!-- Help Text -->
        <div class="pt-6">
            <p class="text-zinc-500 text-xs">
                If you believe this is an error, please 
                <a href="{{ url('/support/contact') }}" class="text-orange-400 hover:text-orange-300 underline">contact us</a> 
                or report it to our administrators.
            </p>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Add some animation to the error icon */
    @keyframes bounce {
        0%, 20%, 53%, 80%, 100% {
            transform: translate3d(0,0,0);
        }
        40%, 43% {
            transform: translate3d(0, -8px, 0);
        }
        70% {
            transform: translate3d(0, -4px, 0);
        }
        90% {
            transform: translate3d(0, -2px, 0);
        }
    }
    
    .fas.fa-exclamation-triangle {
        animation: bounce 2s infinite;
    }
</style>
@endpush
@endsection