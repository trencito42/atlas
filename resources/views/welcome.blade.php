@extends('layouts.app')

@section('title', config('product.community.name') . ' - Gaming Community Hub')
@section('description', config('product.community.name') . ' is the ultimate gaming community platform with game servers, forums, and player stats. Join our community of gamers today!')

@section('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "WebSite",
  "name": "{{ config('product.community.name') }}",
  "url": "{{ config('app.url') }}",
  "description": "Gaming community platform with game servers, forums, and player stats",
  "potentialAction": {
    "@type": "SearchAction",
    "target": "{{ config('app.url') }}/search?q={search_term_string}",
    "query-input": "required name=search_term_string"
  }
}
</script>
@endsection

@section('content')
<div class="min-h-screen bg-zinc-950">
    <!-- Hero Section -->
    <div class="relative overflow-hidden">
        <!-- Background Pattern -->
        <div class="absolute inset-0 opacity-5">
            <div class="absolute inset-0" style="background-image: radial-gradient(circle at 1px 1px, #10b981 1px, transparent 0); background-size: 20px 20px;"></div>
        </div>
        
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
            <div class="text-center">
                <h1 class="text-5xl md:text-7xl font-extrabold text-white mb-6">
                    {{ config('product.community.name') }} <span class="text-orange-400">Network</span>
                </h1>
                <p class="text-xl md:text-2xl text-zinc-300 mb-8 max-w-3xl mx-auto">
                    The ultimate gaming community hub featuring game servers, forums, player stats, and more.
                </p>
                
                <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                    @guest
                        <a href="{{ route('register') }}" class="px-8 py-4 bg-orange-600 hover:bg-orange-500 text-white font-semibold rounded-lg transition-colors flex items-center">
                            <span class="material-icons mr-2">person_add</span>
                            Join Our Community
                        </a>
                        <a href="{{ route('login') }}" class="px-8 py-4 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white border border-zinc-700 font-semibold rounded-lg transition-colors">
                            Sign In
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}" class="px-8 py-4 bg-orange-600 hover:bg-orange-500 text-white font-semibold rounded-lg transition-colors flex items-center">
                            <span class="material-icons mr-2">dashboard</span>
                            Go to Dashboard
                        </a>
                        <a href="{{ route('servers.index') }}" class="px-8 py-4 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white border border-zinc-700 font-semibold rounded-lg transition-colors flex items-center">
                            <span class="material-icons mr-2">dns</span>
                            Browse Servers
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </div>

    <!-- Features Grid -->
    <div class="py-20 ">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">
                    Why Choose {{ config('product.community.name') }}?
                </h2>
                <p class="text-lg text-zinc-400 max-w-2xl mx-auto">
                    Join thousands of gamers in our vibrant community with cutting-edge features and dedicated support.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Game Servers -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 hover:border-orange-500/50 transition-colors">
                    <div class="w-12 h-12 bg-orange-500/20 text-orange-400 rounded-lg flex items-center justify-center mb-4">
                        <span class="material-icons text-2xl">dns</span>
                    </div>
                    <h3 class="text-xl font-semibold text-white mb-2">Game Servers</h3>
                    <p class="text-zinc-400 mb-4">
                        High-performance servers across multiple games including CS2, CS 1.6, Minecraft, and more.
                    </p>
                    <a href="{{ route('servers.index') }}" class="text-orange-400 hover:text-orange-300 font-medium">
                        View Servers →
                    </a>
                </div>

                <!-- Community Forums -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 hover:border-orange-500/50 transition-colors">
                    <div class="w-12 h-12 bg-orange-500/20 text-orange-400 rounded-lg flex items-center justify-center mb-4">
                        <span class="material-icons text-2xl">forum</span>
                    </div>
                    <h3 class="text-xl font-semibold text-white mb-2">Active Forums</h3>
                    <p class="text-zinc-400 mb-4">
                        Engage with our community through dedicated forums for each game and general discussions.
                    </p>
                    <a href="{{ route('forums.index') }}" class="text-orange-400 hover:text-orange-300 font-medium">
                        Browse Forums →
                    </a>
                </div>

                <!-- Player Stats -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 hover:border-orange-500/50 transition-colors">
                    <div class="w-12 h-12 bg-orange-500/20 text-orange-400 rounded-lg flex items-center justify-center mb-4">
                        <span class="material-icons text-2xl">analytics</span>
                    </div>
                    <h3 class="text-xl font-semibold text-white mb-2">Player Statistics</h3>
                    <p class="text-zinc-400 mb-4">
                        Track your performance with detailed statistics and achievements across all our servers.
                    </p>
                    <a href="{{ route('members.index') }}" class="text-orange-400 hover:text-orange-300 font-medium">
                        View Stats →
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Call to Action -->
    <div class="py-20">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">
                Ready to Join?
            </h2>
            <p class="text-lg text-zinc-400 mb-8">
                Become part of our gaming community today and experience the best servers, forums, and events.
            </p>
            
            @guest
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('register') }}" class="px-8 py-4 bg-orange-600 hover:bg-orange-500 text-white font-semibold rounded-lg transition-colors flex items-center justify-center">
                        <span class="material-icons mr-2">person_add</span>
                        Create Account
                    </a>
                    <a href="{{ route('servers.index') }}" class="px-8 py-4 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white border border-zinc-700 font-semibold rounded-lg transition-colors flex items-center justify-center">
                        <span class="material-icons mr-2">dns</span>
                        Browse Servers
                    </a>
                </div>
            @else
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('dashboard') }}" class="px-8 py-4 bg-orange-600 hover:bg-orange-500 text-white font-semibold rounded-lg transition-colors flex items-center justify-center">
                        <span class="material-icons mr-2">dashboard</span>
                        Go to Dashboard
                    </a>
                    <a href="{{ route('forums.index') }}" class="px-8 py-4 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white border border-zinc-700 font-semibold rounded-lg transition-colors flex items-center justify-center">
                        <span class="material-icons mr-2">forum</span>
                        Browse Forums
                    </a>
                </div>
            @endguest
        </div>
    </div>
</div>
@endsection
