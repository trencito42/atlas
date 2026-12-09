@extends('admin.layouts.app')

@section('title', 'Edit Short URL - ' . $shortenedUrl->short_keyword)
@section('meta_description', 'Edit shortened URL settings')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex items-center mb-8">
            <a href="{{ route('admin.url-shortener.show', $shortenedUrl) }}" 
               class="text-zinc-400 hover:text-white mr-4">
                <span class="material-icons">arrow_back</span>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-white mb-2">Edit Short URL</h1>
                <p class="text-zinc-400">Update settings for {{ request()->getHost() }}/{{ $shortenedUrl->short_keyword }}</p>
            </div>
        </div>

        <!-- Error Messages -->
        @if($errors->any())
            <div class="bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg mb-6">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Success Message -->
        @if(session('success'))
            <div class="bg-orange-500/20 border border-orange-500/30 text-orange-400 px-4 py-3 rounded-lg mb-6">
                {{ session('success') }}
            </div>
        @endif

        <!-- Edit Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <form method="POST" action="{{ route('admin.url-shortener.update', $shortenedUrl) }}" class="space-y-6">
                @csrf
                @method('PUT')
                
                <!-- Short URL (Read-only) -->
                <div>
                    <label class="block text-sm font-medium text-white mb-2">
                        Short URL (Cannot be changed)
                    </label>
                    <div class="flex items-center gap-2 p-3 bg-zinc-800 border border-zinc-700 rounded-lg">
                        <span class="text-orange-400 font-mono">{{ request()->getHost() }}/{{ $shortenedUrl->short_keyword }}</span>
                        <button type="button" onclick="copyToClipboard('{{ $shortenedUrl->shortened_url }}')" 
                                class="p-1 text-zinc-400 hover:text-white transition-colors" 
                                title="Copy to clipboard">
                            <span class="material-icons text-sm">content_copy</span>
                        </button>
                    </div>
                </div>

                <!-- Original URL -->
                <div>
                    <label for="original_url" class="block text-sm font-medium text-white mb-2">
                        Original URL *
                    </label>
                    <input type="url" 
                           id="original_url" 
                           name="original_url" 
                           value="{{ old('original_url', $shortenedUrl->original_url) }}"
                           required
                           class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                </div>

                <!-- Title -->
                <div>
                    <label for="title" class="block text-sm font-medium text-white mb-2">
                        Title (Optional)
                    </label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           value="{{ old('title', $shortenedUrl->title) }}"
                           maxlength="255"
                           class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                </div>

                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-medium text-white mb-2">
                        Description (Optional)
                    </label>
                    <textarea id="description" 
                              name="description" 
                              rows="3"
                              maxlength="1000"
                              class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all resize-y">{{ old('description', $shortenedUrl->description) }}</textarea>
                </div>

                <!-- Active Status -->
                <div>
                    <label class="flex items-center">
                        <input type="checkbox" 
                               name="is_active" 
                               value="1" 
                               {{ old('is_active', $shortenedUrl->is_active) ? 'checked' : '' }}
                               class="w-4 h-4 text-orange-600 bg-zinc-800 border-zinc-700 rounded focus:ring-orange-500/20 focus:ring-2">
                        <span class="ml-2 text-white">URL is active</span>
                    </label>
                    <p class="text-xs text-zinc-400 mt-1">Inactive URLs will return a 404 error</p>
                </div>

                <!-- Expiration Date -->
                <div>
                    <label for="expires_at" class="block text-sm font-medium text-white mb-2">
                        Expiration Date (Optional)
                    </label>
                    <input type="datetime-local" 
                           id="expires_at" 
                           name="expires_at" 
                           value="{{ old('expires_at', $shortenedUrl->expires_at?->format('Y-m-d\TH:i')) }}"
                           min="{{ now()->format('Y-m-d\TH:i') }}"
                           class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                    <p class="text-xs text-zinc-400 mt-1">Clear the field to remove expiration</p>
                </div>

                <!-- Form Actions -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6">
                    <button type="submit" 
                            class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-orange-600 hover:bg-orange-500 text-white rounded-lg font-medium transition-colors">
                        <span class="material-icons mr-2">save</span>
                        Update URL
                    </button>
                    <a href="{{ route('admin.url-shortener.show', $shortenedUrl) }}" 
                       class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg font-medium transition-colors">
                        <span class="material-icons mr-2">cancel</span>
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Statistics (Read-only) -->
        <div class="mt-8 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Statistics</h3>
            <div class="grid md:grid-cols-3 gap-6">
                <div>
                    <p class="text-sm text-zinc-400 mb-1">Total Clicks</p>
                    <p class="text-2xl font-bold text-white">{{ $shortenedUrl->clicks }}</p>
                </div>
                <div>
                    <p class="text-sm text-zinc-400 mb-1">Created</p>
                    <p class="text-lg font-semibold text-white">{{ $shortenedUrl->created_at->format('M j, Y') }}</p>
                    <p class="text-sm text-zinc-400">{{ $shortenedUrl->created_at->diffForHumans() }}</p>
                </div>
                <div>
                    <p class="text-sm text-zinc-400 mb-1">Created By</p>
                    <p class="text-lg font-semibold text-white">{{ $shortenedUrl->creator->name }}</p>
                </div>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="mt-8 bg-red-500/10 border border-red-500/20 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-red-400 mb-4 flex items-center">
                <span class="material-icons mr-2">warning</span>
                Danger Zone
            </h3>
            <p class="text-red-300 mb-4">
                Once you delete this shortened URL, it cannot be recovered. The short link will become permanently unavailable.
            </p>
            <form method="POST" action="{{ route('admin.url-shortener.destroy', $shortenedUrl) }}" 
                  class="inline" 
                  onsubmit="return confirm('Are you sure you want to delete this shortened URL? This action cannot be undone.')">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-lg font-medium transition-colors">
                    <span class="material-icons mr-2">delete_forever</span>
                    Delete URL
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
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