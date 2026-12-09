@extends('layouts.app')

@section('title', 'Edit Topic - ' . $topic->title . ' - ' . config('product.community.name'))
@section('description', 'Edit the topic "' . $topic->title . '" in the ' . config('product.community.name') . ' forums.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center text-xs sm:text-sm text-zinc-400 mb-4 lg:mb-6">
            <a href="{{ route('forums.index') }}" class="hover:text-orange-400 transition-colors flex-shrink-0">
                <span class="material-icons mr-1">forum</span><span class="hidden sm:inline">Forums</span>
            </a>
            <span class="material-icons mx-1 sm:mx-2 !text-xs">chevron_right</span>
            <a href="{{ route('forums.show', $topic->forum) }}" class="hover:text-orange-400 transition-colors truncate">
                {{ Str::limit($topic->forum->name, 20) }}
            </a>
            <span class="material-icons mx-1 sm:mx-2 !text-xs">chevron_right</span>
            <a href="{{ route('topics.show', $topic) }}" class="hover:text-orange-400 transition-colors truncate">
                {{ Str::limit($topic->title, 20) }}
            </a>
            <span class="material-icons mx-1 sm:mx-2 !text-xs">chevron_right</span>
            <span class="text-white">Edit</span>
        </nav>

        <!-- Page Header -->
        <div class="flex items-center justify-between mb-6 lg:mb-8">
            <div>
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">Edit Topic</h1>
                <p class="text-zinc-400 text-sm sm:text-base mt-1">Modify your topic details</p>
            </div>
            
            <a href="{{ route('topics.show', $topic) }}" 
               class="inline-flex items-center px-3 sm:px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-md font-medium transition-colors text-sm">
                <span class="material-icons mr-2">arrow_back</span>
                <span class="hidden sm:inline">Back to Topic</span>
                <span class="sm:hidden">Back</span>
            </a>
        </div>

        <!-- Edit Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
            <div class="p-4 sm:p-6 border-b border-zinc-800">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <span class="material-icons text-orange-500 mr-2">edit</span>
                    Topic Details
                </h2>
            </div>
            
            <form action="{{ route('topics.update', $topic) }}" method="POST" class="p-4 sm:p-6">
                @csrf
                @method('PUT')
                
                <!-- Topic Title -->
                <div class="mb-6">
                    <label for="title" class="block text-sm font-medium text-zinc-300 mb-2">
                        <span class="material-icons mr-1">title</span>Topic Title <span class="text-orange-400">*</span>
                    </label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           value="{{ old('title', $topic->title) }}"
                           class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('title') border-red-500 @enderror"
                           placeholder="Enter topic title"
                           required>
                    @error('title')
                        <p class="mt-2 text-sm text-orange-400 flex items-center">
                            <span class="material-icons mr-1">warning</span>{{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Topic Content -->
                @if($topic->posts->first())
                <div class="mb-6">
                    <label for="content" class="block text-sm font-medium text-zinc-300 mb-2">
                        <span class="material-icons mr-1">notes</span>Topic Content <span class="text-orange-400">*</span>
                    </label>
                    <textarea id="content" 
                              name="content" 
                              rows="12"
                              class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-y @error('content') border-red-500 @enderror"
                              placeholder="Write your topic content here..."
                              required>{{ old('content', $topic->posts->first()->content) }}</textarea>
                    <x-draft-autosave :key="'topic:edit:' . $topic->id" selector="#content" />
                    @error('content')
                        <p class="mt-2 text-sm text-orange-400 flex items-center">
                            <span class="material-icons mr-1">warning</span>{{ $message }}
                        </p>
                    @enderror
                    <p class="text-zinc-400 text-xs mt-2 flex items-center">
                        <span class="material-icons mr-1">info</span>
                        This will update the first post of your topic. Be clear and descriptive.
                    </p>
                </div>
                @endif

                @can('moderate', $topic->forum)
                    <!-- Moderation Options -->
                    <div class="mb-6 p-4 bg-zinc-800/50 border border-zinc-700 rounded-lg">
                        <h3 class="text-sm font-medium text-zinc-300 mb-3 flex items-center">
                            <span class="material-icons text-yellow-500 mr-2">shield</span>
                            Moderation Options
                        </h3>
                        
                        <div class="space-y-3">
                            <!-- Sticky Topic -->
                            <div class="flex items-center">
                                <input type="hidden" name="is_sticky" value="0">
                                <input type="checkbox" 
                                       id="is_sticky" 
                                       name="is_sticky" 
                                       value="1"
                                       {{ old('is_sticky', $topic->is_sticky) ? 'checked' : '' }}
                                       class="w-4 h-4 text-orange-500 bg-zinc-700 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2">
                                <label for="is_sticky" class="ml-2 text-sm text-zinc-300">
                                    Pin this topic to the top (Sticky)
                                </label>
                            </div>
                            
                            <!-- Lock Topic -->
                            <div class="flex items-center">
                                <input type="hidden" name="is_locked" value="0">
                                <input type="checkbox" 
                                       id="is_locked" 
                                       name="is_locked" 
                                       value="1"
                                       {{ old('is_locked', $topic->is_locked) ? 'checked' : '' }}
                                       class="w-4 h-4 text-orange-500 bg-zinc-700 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2">
                                <label for="is_locked" class="ml-2 text-sm text-zinc-300">
                                    Lock this topic (Prevent new replies)
                                </label>
                            </div>

                            <!-- Important Topic -->
                            <div class="flex items-center">
                                <input type="hidden" name="is_important" value="0">
                                <input type="checkbox"
                                       id="is_important"
                                       name="is_important"
                                       value="1"
                                       {{ old('is_important', $topic->is_important) ? 'checked' : '' }}
                                       class="w-4 h-4 text-orange-500 bg-zinc-700 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2">
                                <label for="is_important" class="ml-2 text-sm text-zinc-300">
                                    Mark as Important (Highlight in forums)
                                </label>
                            </div>
                        </div>
                    </div>
                @endcan

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                    <button type="submit" 
                            class="inline-flex items-center justify-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-md font-medium transition-colors">
                        <span class="material-icons mr-2">save</span>
                        Update Topic
                    </button>
                    
                    <a href="{{ route('topics.show', $topic) }}" 
                       class="inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white rounded-md font-medium transition-colors">
                        <span class="material-icons mr-2">close</span>
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Current Topic Preview -->
        <div class="mt-6 lg:mt-8 bg-zinc-900 border border-zinc-800 rounded-lg">
            <div class="p-4 sm:p-6 border-b border-zinc-800">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <span class="material-icons text-blue-500 mr-2">visibility</span>
                    Current Topic
                </h3>
            </div>
            
            <div class="p-4 sm:p-6">
                <div class="flex items-start space-x-3 sm:space-x-4">
                    <div class="flex-shrink-0">
                        @if($topic->user->avatar)
                            <img src="{{ Storage::url($topic->user->avatar) }}" 
                                 alt="{{ $topic->user->name }}" 
                                 class="w-10 h-10 sm:w-12 sm:h-12 rounded-full object-cover">
                        @else
                            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-zinc-700 flex items-center justify-center">
                                <span class="text-white font-semibold text-sm">
                                    {{ strtoupper(substr($topic->user->name, 0, 2)) }}
                                </span>
                            </div>
                        @endif
                    </div>
                    
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center flex-wrap gap-2 mb-2">
                            <a href="{{ route('profile.public', $topic->user->name) }}" class="hover:text-orange-400 transition-colors">
                                <h4 class="font-semibold text-white">{{ $topic->user->name }}</h4>
                            </a>
                            <span class="text-zinc-500 text-xs">•</span>
                            <span class="text-zinc-400 text-xs">{{ $topic->created_at->diffForHumans() }}</span>
                            
                            @if($topic->is_sticky)
                                <span class="inline-flex items-center px-2 py-1 bg-yellow-500/20 text-yellow-400 border border-yellow-500/30 rounded-full text-xs">
                                        <span class="material-icons mr-1 !text-xs">push_pin</span>Pinned
                                    </span>
                            @endif
                            
                            @if($topic->is_locked)
                                <span class="inline-flex items-center px-2 py-1 bg-orange-500/20 text-orange-400 border border-orange-500/30 rounded-full text-xs">
                                        <span class="material-icons mr-1 !text-xs">lock</span>Locked
                                    </span>
                            @endif
                        </div>
                        
                        <div class="prose prose-invert prose-sm max-w-none">
                            <h5 class="text-white font-medium text-base mb-2">{{ $topic->title }}</h5>
                            @if($topic->posts->first())
                                <div class="text-zinc-300 text-sm leading-relaxed">
                                 {!! app(\App\Services\BbcodeService::class)->parse(Str::limit($topic->posts->first()->content, 200)) !!}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection