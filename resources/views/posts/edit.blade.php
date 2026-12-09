@extends('layouts.app')

@section('title', 'Edit Post - ' . config('product.community.name'))
@section('description', 'Edit your forum post on ' . config('product.community.name') . '.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center text-xs sm:text-sm text-zinc-400 mb-4 lg:mb-6">
            <a href="{{ route('forums.index') }}" class="hover:text-orange-400 transition-colors">
                <i class="fas fa-comments mr-1"></i>Forums
            </a>
            <i class="fas fa-chevron-right mx-1 sm:mx-2 text-xs"></i>
            <a href="{{ route('forums.show', $post->topic->forum) }}" class="hover:text-orange-400 transition-colors">
                {{ $post->topic->forum->name }}
            </a>
            <i class="fas fa-chevron-right mx-1 sm:mx-2 text-xs"></i>
            <a href="{{ route('topics.show', $post->topic) }}" class="hover:text-orange-400 transition-colors">
                {{ Str::limit($post->topic->title, 30) }}
            </a>
            <i class="fas fa-chevron-right mx-1 sm:mx-2 text-xs"></i>
            <span class="text-white">Edit Post</span>
        </nav>

        <!-- Page Header -->
        <div class="mb-6 lg:mb-8">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white mb-2">Edit Post</h1>
            <p class="text-zinc-400 text-sm lg:text-base">Update your forum post content</p>
        </div>

        @if(session('status'))
            <div class="mb-6 bg-green-500/20 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg text-sm">
                <i class="fas fa-check-circle mr-2"></i>{{ session('status') }}
            </div>
        @endif

        <!-- Edit Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4 sm:p-6">
            <form method="POST" action="{{ route('posts.update', $post) }}" id="edit-post-form">
                @csrf
                @method('PUT')
                
                <div class="mb-6">
                    <label for="content" class="block text-sm font-medium text-zinc-400 mb-2">
                        <i class="fas fa-edit mr-1"></i>Post Content
                    </label>
                    <x-bbcode.toolbar :for="'content'" />
                    <textarea
                        name="content" 
                        id="content" 
                        rows="8" 
                        class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-y text-sm sm:text-base"
                        placeholder="Write your post content..."
                        required>{{ old('content', $post->content) }}</textarea>
                    <x-draft-autosave :key="'post:edit:' . $post->id" selector="#content" />
                    @error('content')
                        <p class="text-orange-400 text-sm mt-2">{{ $message }}</p>
                    @enderror
                    <div class="flex items-center justify-between mt-2">
                        <p class="text-zinc-400 text-xs">
                            <i class="fas fa-info-circle mr-1"></i>
                            Be respectful and follow community guidelines.
                        </p>
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                    <div class="text-zinc-400 text-xs sm:text-sm">
                        <i class="fas fa-info-circle mr-1"></i>
                        Last edited {{ $post->updated_at->diffForHumans() }}
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="{{ route('topics.show', $post->topic) }}" 
                           class="inline-flex items-center justify-center px-6 py-3 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 text-white rounded-lg font-medium transition-colors touch-manipulation">
                            <i class="fas fa-times mr-2"></i> Cancel
                        </a>
                        <button type="submit" 
                                class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                            <i class="fas fa-save mr-2"></i> Update Post
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Original Post Preview -->
        <div class="mt-6 bg-zinc-900 border border-zinc-800 rounded-lg p-4 sm:p-6">
            <h3 class="text-base sm:text-lg font-bold text-white mb-4 flex items-center">
                <i class="fas fa-eye text-zinc-400 mr-2"></i>
                Current Post Preview
            </h3>
            
            <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                <div class="flex items-center space-x-3 mb-3">
                    <img src="{{ $post->user->avatar_url }}" 
                         alt="{{ $post->user->name }}" 
                         class="w-8 h-8 rounded-full border-2 border-zinc-700" />
                    <div>
                        <a href="{{ route('profile.public', $post->user->name) }}" class="hover:text-orange-400 transition-colors">
                            <div class="font-semibold text-white text-sm">{{ $post->user->steam_username ?? $post->user->name }}</div>
                        </a>
                        <div class="text-xs text-zinc-400">{{ $post->created_at->format('M j, Y \a\t g:i A') }}</div>
                    </div>
                </div>
                
                <div class="prose prose-invert max-w-none text-zinc-300 leading-relaxed text-sm break-words">
                    {!! app(\App\Services\BbcodeService::class)->parse($post->content) !!}
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Simple form handling for post editing
document.addEventListener('DOMContentLoaded', function() {
    const editPostForm = document.getElementById('edit-post-form');
    if (editPostForm) {
        editPostForm.addEventListener('submit', function(e) {
            const content = document.getElementById('content').value.trim();
            if (!content) {
                e.preventDefault();
                alert('Please enter some content for your post.');
                return false;
            }
        });
    }
});
</script>
@endpush
@endsection