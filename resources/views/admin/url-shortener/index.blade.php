@extends('admin.layouts.app')

@section('title', 'URL Shortener - Admin')
@section('meta_description', 'Manage shortened URLs in the admin panel')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-white mb-2">URL Shortener</h1>
                <p class="text-zinc-400">Manage shortened URLs and track their performance</p>
            </div>
            <a href="{{ route('admin.url-shortener.create') }}" 
               class="mt-4 sm:mt-0 inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded-lg font-medium transition-colors">
                <span class="material-icons mr-2">add</span>
                Create Short URL
            </a>
        </div>

        <!-- Success Message -->
        @if(session('success'))
            <div class="bg-orange-500/20 border border-orange-500/30 text-orange-400 px-4 py-3 rounded-lg mb-6">
                {{ session('success') }}
            </div>
        @endif

        <!-- Stats Cards -->
        <div class="grid md:grid-cols-4 gap-6 mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-orange-500/20 rounded-lg">
                        <span class="material-icons text-orange-400">link</span>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-zinc-400">Total URLs</p>
                        <p class="text-2xl font-semibold text-white">{{ $urls->total() }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-500/20 rounded-lg">
                        <span class="material-icons text-blue-400">mouse</span>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-zinc-400">Total Clicks</p>
                        <p class="text-2xl font-semibold text-white">{{ $urls->sum('clicks') }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-green-500/20 rounded-lg">
                        <span class="material-icons text-green-400">check_circle</span>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-zinc-400">Active URLs</p>
                        <p class="text-2xl font-semibold text-white">{{ $urls->where('is_active', true)->count() }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-orange-500/20 rounded-lg">
                        <span class="material-icons text-orange-400">schedule</span>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-zinc-400">Expiring Soon</p>
                        <p class="text-2xl font-semibold text-white">{{ $urls->where('expires_at', '<=', now()->addDays(7))->where('expires_at', '>', now())->count() }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- URLs Table -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-800">
                <h2 class="text-lg font-semibold text-white">Shortened URLs</h2>
            </div>
            
            @if($urls->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-zinc-800/50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Short URL</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Original URL</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Clicks</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Created</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-zinc-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-800">
                            @foreach($urls as $url)
                                <tr class="hover:bg-zinc-800/30">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <a href="{{ $url->shortened_url }}" target="_blank" 
                                               class="text-orange-400 hover:text-orange-300 font-medium break-all">
                                                {{ request()->getHost() }}/{{ $url->short_keyword }}
                                            </a>
                                            <button onclick="copyToClipboard('{{ $url->shortened_url }}')" 
                                                    class="ml-2 p-1 text-zinc-400 hover:text-white transition-colors" 
                                                    title="Copy to clipboard">
                                                <span class="material-icons text-sm">content_copy</span>
                                            </button>
                                        </div>
                                        @if($url->title)
                                            <div class="text-sm text-zinc-400 mt-1">{{ $url->title }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="max-w-xs truncate">
                                            <a href="{{ $url->original_url }}" target="_blank" 
                                               class="text-zinc-300 hover:text-white break-all" 
                                               title="{{ $url->original_url }}">
                                                {{ Str::limit($url->original_url, 50) }}
                                            </a>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-white font-medium">{{ $url->clicks }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col space-y-1">
                                            @if($url->is_active)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-500/20 text-green-400">
                                                    <span class="w-1.5 h-1.5 bg-green-400 rounded-full mr-1.5"></span>
                                                    Active
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-500/20 text-red-400">
                                                    <span class="w-1.5 h-1.5 bg-red-400 rounded-full mr-1.5"></span>
                                                    Inactive
                                                </span>
                                            @endif
                                            
                                            @if($url->expires_at)
                                                @if($url->expires_at->isPast())
                                                    <span class="text-xs text-red-400">Expired</span>
                                                @elseif($url->expires_at->isToday())
                                                    <span class="text-xs text-orange-400">Expires today</span>
                                                @elseif($url->expires_at->isTomorrow())
                                                    <span class="text-xs text-yellow-400">Expires tomorrow</span>
                                                @else
                                                    <span class="text-xs text-zinc-400">Expires {{ $url->expires_at->format('M j') }}</span>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-zinc-400">
                                            {{ $url->created_at->format('M j, Y') }}
                                        </div>
                                        <div class="text-xs text-zinc-500">
                                            by {{ $url->creator->name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('admin.url-shortener.show', $url) }}" 
                                               class="text-blue-400 hover:text-blue-300" title="View">
                                                <span class="material-icons text-sm">visibility</span>
                                            </a>
                                            <a href="{{ route('admin.url-shortener.edit', $url) }}" 
                                               class="text-yellow-400 hover:text-yellow-300" title="Edit">
                                                <span class="material-icons text-sm">edit</span>
                                            </a>
                                            <form method="POST" action="{{ route('admin.url-shortener.toggle', $url) }}" class="inline">
                                                @csrf
                                                <button type="submit" 
                                                        class="text-{{ $url->is_active ? 'orange' : 'green' }}-400 hover:text-{{ $url->is_active ? 'orange' : 'green' }}-300" 
                                                        title="{{ $url->is_active ? 'Deactivate' : 'Activate' }}">
                                                    <span class="material-icons text-sm">{{ $url->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.url-shortener.destroy', $url) }}" 
                                                  class="inline" 
                                                  onsubmit="return confirm('Are you sure you want to delete this shortened URL?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        class="text-red-400 hover:text-red-300" title="Delete">
                                                    <span class="material-icons text-sm">delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                @if($urls->hasPages())
                    <div class="px-6 py-4 border-t border-zinc-800">
                        {{ $urls->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-12 text-center">
                    <span class="material-icons text-6xl text-zinc-600 mb-4">link_off</span>
                    <h3 class="text-lg font-medium text-white mb-2">No shortened URLs yet</h3>
                    <p class="text-zinc-400 mb-6">Create your first shortened URL to get started.</p>
                    <a href="{{ route('admin.url-shortener.create') }}" 
                       class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-500 text-white rounded-lg font-medium transition-colors">
                        <span class="material-icons mr-2">add</span>
                        Create Short URL
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Show a temporary success message
        const button = event.target.closest('button');
        const originalIcon = button.innerHTML;
        button.innerHTML = '<span class="material-icons text-sm">check</span>';
        button.classList.add('text-green-400');
        
        setTimeout(() => {
            button.innerHTML = originalIcon;
            button.classList.remove('text-green-400');
        }, 2000);
    });
}
</script>
@endsection