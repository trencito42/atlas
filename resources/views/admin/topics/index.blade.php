@extends('layouts.app')

@section('title', 'Topic Management - Admin Panel - ' . config('product.community.name'))
@section('description', 'Manage and monitor all topics in the ' . config('product.community.name') . ' admin panel.')

@section('content')
    
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6 lg:mb-8">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                    <i class="fas fa-comments text-orange-500 mr-3"></i>
                    Topic Management
                </h1>
                <p class="text-zinc-400 text-sm lg:text-base">Monitor and manage all forum topics and discussions</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" 
               class="inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Topic Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 lg:gap-6 mb-6 lg:mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-comments text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $topics->total() }}</div>
                        <div class="text-sm text-zinc-400">Total Topics</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-yellow-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-thumbtack text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $topics->where('is_sticky', true)->count() }}</div>
                        <div class="text-sm text-zinc-400">Sticky</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-orange-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-lock text-orange-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $topics->where('is_locked', true)->count() }}</div>
                        <div class="text-sm text-zinc-400">Locked</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar text-green-400"></i>
                    </div>
                    <div class="ml-3">
                        <div class="text-lg font-bold text-white">{{ $topics->where('created_at', '>=', now()->subDay())->count() }}</div>
                        <div class="text-sm text-zinc-400">Today</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Topics Table -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="bg-zinc-800/50 border-b border-zinc-800 px-4 sm:px-6 py-4">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <i class="fas fa-list text-orange-500 mr-2"></i>
                    All Topics
                </h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-zinc-800/30">
                        <tr>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Topic</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Forum</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Author</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Posts</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Created</th>
                            <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @forelse($topics as $topic)
                        <tr class="hover:bg-zinc-800/50 transition-colors">
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-start space-x-3">
                                    <div class="flex space-x-1 mt-1">
                                        @if($topic->is_sticky)
                                            <div class="w-6 h-6 bg-yellow-500/20 border border-yellow-500/30 rounded flex items-center justify-center" title="Sticky">
                                                <i class="fas fa-thumbtack text-yellow-400 text-xs"></i>
                                            </div>
                                        @endif
                                        @if($topic->is_locked)
                                            <div class="w-6 h-6 bg-orange-500/20 border border-orange-500/30 rounded flex items-center justify-center" title="Locked">
                                                <i class="fas fa-lock text-orange-400 text-xs"></i>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-medium text-white line-clamp-1">{{ $topic->title }}</div>
                                        <div class="text-xs text-zinc-400 mt-1 line-clamp-1">{{ Str::limit($topic->posts->first()?->content ?? 'No content', 80) }}</div>
                                            <div class="text-xs text-zinc-400 mt-1 line-clamp-1">
                                                {!! app(\App\Services\BbcodeService::class)->parse(Str::limit($topic->posts->first()?->content ?? 'No content', 80)) !!}
                                            </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="text-sm text-zinc-300">{{ $topic->forum->name }}</div>
                                <div class="text-xs text-zinc-500">{{ $topic->forum->category->name ?? 'Uncategorized' }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-zinc-700 rounded-full flex items-center justify-center">
                                        <span class="text-xs font-medium text-white">{{ substr($topic->user->name, 0, 1) }}</span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-zinc-300">{{ $topic->user->name }}</div>
                                        <div class="text-xs text-zinc-500">{{ $topic->user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @if($topic->is_sticky)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-500/20 border border-yellow-500/30 text-yellow-400">
                                            <i class="fas fa-thumbtack mr-1"></i>Sticky
                                        </span>
                                    @endif
                                    @if($topic->is_locked)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-orange-500/20 border border-orange-500/30 text-orange-400">
                                            <i class="fas fa-lock mr-1"></i>Locked
                                        </span>
                                    @endif
                                    @if(!$topic->is_sticky && !$topic->is_locked)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-500/20 border border-green-500/30 text-green-400">
                                            <i class="fas fa-comments mr-1"></i>Active
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="text-sm font-medium text-white">{{ $topic->posts_count ?? 0 }}</div>
                                <div class="text-xs text-zinc-400">{{ $topic->posts_count == 1 ? 'post' : 'posts' }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="text-sm text-zinc-300">{{ $topic->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-zinc-500">{{ $topic->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('topics.show', $topic) }}" 
                                       class="p-2 text-blue-400 hover:text-blue-300 hover:bg-blue-500/10 rounded-lg transition-colors"
                                       title="View Topic">
                                        <i class="fas fa-eye text-sm"></i>
                                    </a>
                                    <a href="{{ route('topics.edit', $topic) }}" 
                                       class="p-2 text-green-400 hover:text-green-300 hover:bg-green-500/10 rounded-lg transition-colors"
                                       title="Edit Topic">
                                        <i class="fas fa-edit text-sm"></i>
                                    </a>
                                    <button onclick="toggleSticky({{ $topic->id }})" 
                                            class="p-2 text-yellow-400 hover:text-yellow-300 hover:bg-yellow-500/10 rounded-lg transition-colors"
                                            title="Toggle Sticky">
                                        <i class="fas fa-thumbtack text-sm"></i>
                                    </button>
                                    <button onclick="toggleLock({{ $topic->id }})" 
                                            class="p-2 text-orange-400 hover:text-orange-300 hover:bg-orange-500/10 rounded-lg transition-colors"
                                            title="Toggle Lock">
                                        <i class="fas fa-lock text-sm"></i>
                                    </button>
                                    <button onclick="deleteTopic({{ $topic->id }})" 
                                            class="p-2 text-orange-400 hover:text-orange-300 hover:bg-orange-500/10 rounded-lg transition-colors"
                                            title="Delete Topic">
                                        <i class="fas fa-trash text-sm"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-4 sm:px-6 py-8 text-center">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <div class="w-12 h-12 bg-zinc-800 rounded-full flex items-center justify-center">
                                        <i class="fas fa-comments text-zinc-600 text-xl"></i>
                                    </div>
                                    <div class="text-zinc-400 font-medium">No topics found</div>
                                    <div class="text-zinc-500 text-sm">There are no topics to display at the moment.</div>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($topics->hasPages())
            <div class="border-t border-zinc-800 px-4 sm:px-6 py-4 bg-zinc-800/30">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-zinc-400">
                        Showing {{ $topics->firstItem() }} to {{ $topics->lastItem() }} of {{ $topics->total() }} topics
                    </div>
                    <div class="flex-1 flex justify-center">
                        {{ $topics->links() }}
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Enhanced JavaScript for Topic Management -->
<script>
async function toggleSticky(topicId) {
    if (!confirm('Are you sure you want to toggle the sticky status for this topic?')) {
        return;
    }
    
    try {
        const response = await fetch(`/admin/topics/${topicId}/toggle-sticky`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });
        
        if (response.ok) {
            location.reload();
        } else {
            throw new Error('Failed to toggle sticky status');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function toggleLock(topicId) {
    if (!confirm('Are you sure you want to toggle the lock status for this topic?')) {
        return;
    }
    
    try {
        const response = await fetch(`/admin/topics/${topicId}/toggle-lock`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });
        
        if (response.ok) {
            location.reload();
        } else {
            throw new Error('Failed to toggle lock status');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function deleteTopic(topicId) {
    if (!confirm('Are you sure you want to delete this topic? This action cannot be undone.')) {
        return;
    }
    
    try {
        const response = await fetch(`/admin/topics/${topicId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });
        
        if (response.ok) {
            location.reload();
        } else {
            throw new Error('Failed to delete topic');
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