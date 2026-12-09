@extends('layouts.app')

@section('title', 'Contact Us - ' . config('product.community.name'))
@section('description', 'Get in touch with the ' . config('product.community.name') . ' team for support, questions, or feedback.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="text-center mb-8 lg:mb-12">
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white mb-4">Contact Us</h1>
            <p class="text-zinc-400 text-sm sm:text-base lg:text-lg max-w-2xl mx-auto">
                Have a question, suggestion, or need help? We'd love to hear from you!
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Contact Form -->
            <div class="lg:col-span-2">
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                    <div class="p-6 border-b border-zinc-800">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <span class="material-icons text-orange-500 mr-3">send</span>
                            Send us a Message
                        </h2>
                    </div>
                    
                    <form action="{{ route('support.contact.submit') }}" method="POST" class="p-6">
                        @csrf
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <!-- Name -->
                            <div>
                                <label for="name" class="block text-sm font-medium text-zinc-300 mb-2">
                                    Name <span class="text-orange-400">*</span>
                                </label>
                                <input type="text" 
                                       id="name" 
                                       name="name" 
                                       value="{{ old('name', auth()->user()->name ?? '') }}"
                                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('name') border-red-500 @enderror"
                                       placeholder="Your full name"
                                       required>
                                @error('name')
                                    <p class="mt-1 text-sm text-orange-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-sm font-medium text-zinc-300 mb-2">
                                    Email <span class="text-orange-400">*</span>
                                </label>
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       value="{{ old('email', auth()->user()->email ?? '') }}"
                                       class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('email') border-red-500 @enderror"
                                       placeholder="your@email.com"
                                       required>
                                @error('email')
                                    <p class="mt-1 text-sm text-orange-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Subject -->
                        <div class="mb-6">
                            <label for="subject" class="block text-sm font-medium text-zinc-300 mb-2">
                                Subject <span class="text-orange-400">*</span>
                            </label>
                            <input type="text" 
                                   id="subject" 
                                   name="subject" 
                                   value="{{ old('subject') }}"
                                   class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('subject') border-red-500 @enderror"
                                   placeholder="What can we help you with?"
                                   required>
                            @error('subject')
                                <p class="mt-1 text-sm text-orange-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Message -->
                        <div class="mb-6">
                            <label for="message" class="block text-sm font-medium text-zinc-300 mb-2">
                                Message <span class="text-orange-400">*</span>
                            </label>
                            <textarea id="message" 
                                      name="message" 
                                      rows="8"
                                      class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('message') border-red-500 @enderror"
                                      placeholder="Please provide as much detail as possible..."
                                      required>{{ old('message') }}</textarea>
                            @error('message')
                                <p class="mt-1 text-sm text-orange-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Submit Button -->
                        <div>
                            <button type="submit" 
                                    class="w-full md:w-auto inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-md font-medium transition-colors">
                                <span class="material-icons mr-2">send</span>
                                Send Message
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Contact Info & Alternative Methods -->
            <div class="space-y-6">
                <!-- Contact Information -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                        <span class="material-icons text-blue-500 mr-2">info</span>
                        Contact Information
                    </h3>
                    
                    <div class="space-y-4 text-sm">
                        <div class="flex items-start">
                            <span class="material-icons text-zinc-400 mr-3 mt-0.5">mail</span>
                            <div>
                                <p class="text-zinc-300 font-medium">Email Support</p>
                                <p class="text-zinc-400">{{ config('product.community.support_email') }}</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <span class="material-icons text-zinc-400 mr-3 mt-0.5">schedule</span>
                            <div>
                                <p class="text-zinc-300 font-medium">Response Time</p>
                                <p class="text-zinc-400">Usually within 24 hours</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <span class="material-icons text-zinc-400 mr-3 mt-0.5">language</span>
                            <div>
                                <p class="text-zinc-300 font-medium">Website</p>
                                <p class="text-zinc-400">errno.me</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alternative Ways to Get Help -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                        <span class="material-icons text-green-500 mr-2">help</span>
                        Need Immediate Help?
                    </h3>
                    
                    <div class="space-y-3">
                        <a href="{{ route('support.help') }}" 
                           class="block p-3 bg-zinc-800 hover:bg-zinc-700 rounded-md transition-colors group">
                            <div class="flex items-center">
                                <span class="material-icons text-blue-400 mr-3">help_center</span>
                                <div>
                                    <p class="text-white font-medium group-hover:text-blue-400 transition-colors">Help Center</p>
                                    <p class="text-zinc-400 text-xs">Browse common questions and guides</p>
                                </div>
                            </div>
                        </a>
                        
                        <a href="{{ route('forums.index') }}" 
                           class="block p-3 bg-zinc-800 hover:bg-zinc-700 rounded-md transition-colors group">
                            <div class="flex items-center">
                                <span class="material-icons text-green-400 mr-3">forum</span>
                                <div>
                                    <p class="text-white font-medium group-hover:text-green-400 transition-colors">Community Forums</p>
                                    <p class="text-zinc-400 text-xs">Ask questions and get help from other players</p>
                                </div>
                            </div>
                        </a>
                        
                        @auth
                            <a href="{{ route('conversations.create') }}" 
                               class="block p-3 bg-zinc-800 hover:bg-zinc-700 rounded-md transition-colors group">
                                <div class="flex items-center">
                                    <span class="material-icons text-orange-400 mr-3">message</span>
                                    <div>
                                        <p class="text-white font-medium group-hover:text-orange-400 transition-colors">Direct Message</p>
                                        <p class="text-zinc-400 text-xs">Send a private message to an admin</p>
                                    </div>
                                </div>
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Tips for Better Support -->
                <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                        <span class="material-icons text-yellow-500 mr-2">lightbulb</span>
                        Tips for Better Support
                    </h3>
                    
                    <ul class="space-y-2 text-sm text-zinc-300">
                        <li class="flex items-start">
                            <span class="material-icons text-green-500 mr-2 mt-0.5 text-xs">check</span>
                            Be specific about the issue you're experiencing
                        </li>
                        <li class="flex items-start">
                            <span class="material-icons text-green-500 mr-2 mt-0.5 text-xs">check</span>
                            Include relevant details like server names or error messages
                        </li>
                        <li class="flex items-start">
                            <span class="material-icons text-green-500 mr-2 mt-0.5 text-xs">check</span>
                            Mention which browser/device you're using
                        </li>
                        <li class="flex items-start">
                            <span class="material-icons text-green-500 mr-2 mt-0.5 text-xs">check</span>
                            Check the Help Center first for quick answers
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection