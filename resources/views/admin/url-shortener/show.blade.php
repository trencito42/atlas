@extends('admin.layouts.app')

@section('title', 'URL Details - ' . $shortenedUrl->short_keyword)
@section('meta_description', 'View details for shortened URL')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex items-center mb-8">
            <a href="{{ route('admin.url-shortener.index') }}" 
               class="text-zinc-400 hover:text-white mr-4">
                <span class="material-icons">arrow_back</span>
            </a>
            <div class="flex-1">
                <h1 class="text-3xl font-bold text-white mb-2">URL Details</h1>
                <p class="text-zinc-400">View information and statistics for this shortened URL</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('admin.url-shortener.edit', $shortenedUrl) }}" 
                   class="inline-flex items-center px-4 py-2 bg-yellow-600 hover:bg-yellow-500 text-white rounded-lg font-medium transition-colors">
                    <span class="material-icons mr-2">edit</span>
                    Edit
                </a>
            </div>
        </div>

        <!-- URL Info Card -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6 mb-8">
            <div class="grid md:grid-cols-2 gap-6">
                <!-- Short URL -->
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-2">Short URL</label>
                    <div class="flex items-center gap-2">
                        <a href="{{ $shortenedUrl->shortened_url }}" target="_blank" 
                           class="text-orange-400 hover:text-orange-300 font-mono text-lg break-all">
                            {{ request()->getHost() }}/{{ $shortenedUrl->short_keyword }}
                        </a>
                        <button onclick="copyToClipboard('{{ $shortenedUrl->shortened_url }}')" 
                                class="p-2 text-zinc-400 hover:text-white transition-colors" 
                                title="Copy to clipboard">
                            <span class="material-icons">content_copy</span>
                        </button>
                    </div>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-2">Status</label>
                    <div class="flex items-center gap-3">
                        @if($shortenedUrl->is_active)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-500/20 text-green-400">
                                <span class="w-2 h-2 bg-green-400 rounded-full mr-2"></span>
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-500/20 text-red-400">
                                <span class="w-2 h-2 bg-red-400 rounded-full mr-2"></span>
                                Inactive
                            </span>
                        @endif
                        
                        @if($shortenedUrl->expires_at)
                            @if($shortenedUrl->expires_at->isPast())
                                <span class="text-sm text-red-400">Expired {{ $shortenedUrl->expires_at->diffForHumans() }}</span>
                            @else
                                <span class="text-sm text-yellow-400">Expires {{ $shortenedUrl->expires_at->diffForHumans() }}</span>
                            @endif
                        @endif
                    </div>
                </div>

                <!-- Original URL -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-zinc-400 mb-2">Original URL</label>
                    <a href="{{ $shortenedUrl->original_url }}" target="_blank" 
                       class="text-zinc-300 hover:text-white break-all block">
                        {{ $shortenedUrl->original_url }}
                    </a>
                </div>

                @if($shortenedUrl->title)
                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-2">Title</label>
                    <p class="text-white">{{ $shortenedUrl->title }}</p>
                </div>
                @endif

                @if($shortenedUrl->description)
                <div class="{{ $shortenedUrl->title ? '' : 'md:col-span-2' }}">
                    <label class="block text-sm font-medium text-zinc-400 mb-2">Description</label>
                    <p class="text-white">{{ $shortenedUrl->description }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid md:grid-cols-3 gap-6 mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-500/20 rounded-lg">
                        <span class="material-icons text-blue-400 text-2xl">mouse</span>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-zinc-400">Total Clicks</p>
                        <p class="text-3xl font-bold text-white">{{ $shortenedUrl->clicks }}</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-orange-500/20 rounded-lg">
                        <span class="material-icons text-orange-400 text-2xl">calendar_today</span>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-zinc-400">Created</p>
                        <p class="text-lg font-semibold text-white">{{ $shortenedUrl->created_at->format('M j, Y') }}</p>
                        <p class="text-sm text-zinc-400">{{ $shortenedUrl->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-500/20 rounded-lg">
                        <span class="material-icons text-purple-400 text-2xl">person</span>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-zinc-400">Created By</p>
                        <p class="text-lg font-semibold text-white">{{ $shortenedUrl->creator->name }}</p>
                        <p class="text-sm text-zinc-400">{{ $shortenedUrl->creator->email }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Meta Information -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Meta Information</h3>
            <div class="grid md:grid-cols-2 gap-6 text-sm">
                <div>
                    <label class="block text-zinc-400 mb-1">Created At</label>
                    <p class="text-white">{{ $shortenedUrl->created_at->format('F j, Y \a\t g:i A') }}</p>
                </div>
                <div>
                    <label class="block text-zinc-400 mb-1">Last Updated</label>
                    <p class="text-white">{{ $shortenedUrl->updated_at->format('F j, Y \a\t g:i A') }}</p>
                </div>
                @if($shortenedUrl->expires_at)
                <div>
                    <label class="block text-zinc-400 mb-1">Expires At</label>
                    <p class="text-white">{{ $shortenedUrl->expires_at->format('F j, Y \a\t g:i A') }}</p>
                </div>
                <div>
                    <label class="block text-zinc-400 mb-1">Time Until Expiration</label>
                    @if($shortenedUrl->expires_at->isPast())
                        <p class="text-red-400">Expired {{ $shortenedUrl->expires_at->diffForHumans() }}</p>
                    @else
                        <p class="text-yellow-400">{{ $shortenedUrl->expires_at->diffForHumans() }}</p>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Show a temporary success message
        const button = event.target.closest('button');
        const originalIcon = button.innerHTML;
        button.innerHTML = '<span class="material-icons">check</span>';
        button.classList.add('text-green-400');
        
        setTimeout(() => {
            button.innerHTML = originalIcon;
            button.classList.remove('text-green-400');
        }, 2000);
    });
}
</script>
@endsection