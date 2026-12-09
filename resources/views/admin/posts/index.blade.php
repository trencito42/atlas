@extends('layouts.app')

@section('title', 'Post Management - Admin Panel - ' . config('product.community.name'))
@section('description', 'Manage and monitor all forum posts in the ' . config('product.community.name') . ' admin panel.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6 lg:mb-8">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                    <i class="fas fa-comment-dots text-orange-500 mr-3"></i>
                    Post Management
                </h1>
                <p class="text-zinc-400 text-sm lg:text-base">Monitor and manage all forum posts and replies</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" 
               class="inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Post Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 lg:gap-6 mb-6 lg:mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-comment-dots text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $posts->total() }}</div>
                        <div class="text-sm text-zinc-400">Total Posts</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar text-green-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $posts->where('created_at', '>=', now()->subDay())->count() }}</div>
                        <div class="text-sm text-zinc-400">Today</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-yellow-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-edit text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $posts->where('updated_at', '>', DB::raw('created_at'))->count() }}</div>
                        <div class="text-sm text-zinc-400">Edited</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-purple-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $posts->where('created_at', '>=', now()->subWeek())->count() }}</div>
                        <div class="text-sm text-zinc-400">This Week</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Posts Table -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="bg-zinc-800/50 border-b border-zinc-800 px-4 sm:px-6 py-4">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <i class="fas fa-list text-orange-500 mr-2"></i>
                    All Posts
                </h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-800/30">
                        <tr>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Content</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Topic</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Author</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Created</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @forelse($posts as $post)
                        <tr class="hover:bg-zinc-800/50 transition-colors">
                            <td class="px-4 sm:px-6 py-4">
                                <div class="max-w-sm">
                                    <div class="text-sm text-white line-clamp-3 mb-2">
                                    {!! app(\App\Services\BbcodeService::class)->parse(Str::limit($post->content, 120)) !!}
                                    </div>
                                    @if($post->updated_at > $post->created_at)
                                        <div class="inline-flex items-center px-2 py-1 bg-yellow-500/20 border border-yellow-500/30 rounded-full text-xs font-medium text-yellow-400">
                                            <i class="fas fa-edit mr-1"></i>Edited {{ $post->updated_at->diffForHumans() }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="text-sm font-medium text-zinc-300 line-clamp-1">{{ $post->topic->title }}</div>
                                <div class="text-xs text-zinc-500 mt-1">{{ $post->topic->forum->name }}</div>
                                <div class="text-xs text-zinc-600">{{ $post->topic->forum->category->name ?? 'Uncategorized' }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-zinc-700 rounded-full flex items-center justify-center">
                                        <span class="text-xs font-medium text-white">{{ substr($post->user->name, 0, 1) }}</span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-zinc-300">{{ $post->user->name }}</div>
                                        <div class="text-xs text-zinc-500">{{ $post->user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="text-sm text-zinc-300">{{ $post->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-zinc-500">{{ $post->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                @if($post->topic->is_locked)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-orange-500/20 border border-orange-500/30 text-orange-400">
                                        <i class="fas fa-lock mr-1"></i>Topic Locked
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-500/20 border border-green-500/30 text-green-400">
                                        <i class="fas fa-comments mr-1"></i>Active
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('posts.show', $post) }}" 
                                       class="p-2 text-blue-400 hover:text-blue-300 hover:bg-blue-500/10 rounded-lg transition-colors"
                                       title="View Post">
                                        <i class="fas fa-eye text-sm"></i>
                                    </a>
                                    <button onclick="editPost({{ $post->id }})" 
                                            class="p-2 text-green-400 hover:text-green-300 hover:bg-green-500/10 rounded-lg transition-colors"
                                            title="Edit Post">
                                        <i class="fas fa-edit text-sm"></i>
                                    </button>
                                    <button onclick="deletePost({{ $post->id }})" 
                                            class="p-2 text-orange-400 hover:text-orange-300 hover:bg-orange-500/10 rounded-lg transition-colors"
                                            title="Delete Post">
                                        <i class="fas fa-trash text-sm"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 sm:px-6 py-8 text-center">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <div class="w-12 h-12 bg-zinc-800 rounded-full flex items-center justify-center">
                                        <i class="fas fa-comment-dots text-zinc-600 text-xl"></i>
                                    </div>
                                    <div class="text-zinc-400 font-medium">No posts found</div>
                                    <div class="text-zinc-500 text-sm">There are no posts to display at the moment.</div>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($posts->hasPages())
            <div class="border-t border-zinc-800 px-4 sm:px-6 py-4 bg-zinc-800/30">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-zinc-400">
                        Showing {{ $posts->firstItem() }} to {{ $posts->lastItem() }} of {{ $posts->total() }} posts
                    </div>
                    <div class="flex-1 flex justify-center">
                        {{ $posts->links() }}
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Enhanced JavaScript for Post Management -->
<script>
async function editPost(postId) {
    // Redirect to post edit page when available
    window.location.href = `/admin/posts/${postId}/edit`;
}

async function deletePost(postId) {
    if (!confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
        return;
    }
    
    try {
        const response = await fetch(`/admin/posts/${postId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });
        
        if (response.ok) {
            location.reload();
        } else {
            throw new Error('Failed to delete post');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

// Add touch feedback for mobile
document.addEventListener('DOMContentLoaded', function() {
    const buttons = document.querySelectorAll('button, a');
    buttons.forEach(button => {
        button.addEventListener('touchstart', function() {
            this.style.transform = 'scale(0.95)';
        });
        button.addEventListener('touchend', function() {
            this.style.transform = 'scale(1)';
        });
    });
});
</script>

@push('styles')
<style>
    .line-clamp-1 {
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    /* Custom pagination styles */
    .pagination {
        display: flex;
        list-style: none;
        padding: 0;
        margin: 0;
        gap: 0.25rem;
    }
    
    .pagination .page-item .page-link {
        @apply px-3 py-2 text-sm bg-zinc-800 border border-zinc-700 text-zinc-300 hover:bg-zinc-700 hover:text-white rounded-lg transition-colors;
    }
    
    .pagination .page-item.active .page-link {
        @apply bg-orange-500 border-orange-500 text-white;
    }
    
    .pagination .page-item.disabled .page-link {
        @apply bg-zinc-900 border-zinc-800 text-zinc-600 cursor-not-allowed;
    }
    
    @media (max-width: 768px) {
        .pagination .page-item .page-link {
            @apply px-2 py-1 text-xs;
        }
    }
</style>
@endpush
@endsection