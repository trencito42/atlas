@extends('admin.layouts.app')

@section('title', 'Create Short URL - Admin')
@section('meta_description', 'Create a new shortened URL')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex items-center mb-8">
            <a href="{{ route('admin.url-shortener.index') }}" 
               class="text-zinc-400 hover:text-white mr-4">
                <span class="material-icons">arrow_back</span>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-white mb-2">Create Short URL</h1>
                <p class="text-zinc-400">Create a new shortened URL with custom keyword</p>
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

        <!-- Create Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <form method="POST" action="{{ route('admin.url-shortener.store') }}" class="space-y-6">
                @csrf
                
                <!-- Original URL -->
                <div>
                    <label for="original_url" class="block text-sm font-medium text-white mb-2">
                        Original URL *
                    </label>
                    <input type="url" 
                           id="original_url" 
                           name="original_url" 
                           value="{{ old('original_url') }}"
                           required
                           placeholder="https://example.com/very/long/url/that/needs/shortening"
                           class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                    <p class="text-xs text-zinc-400 mt-1">Enter the full URL including https://</p>
                </div>

                <!-- Custom Keyword -->
                <div>
                    <label for="short_keyword" class="block text-sm font-medium text-white mb-2">
                        Custom Keyword (Optional)
                    </label>
                    <div class="flex items-center">
                        <span class="text-zinc-400 bg-zinc-800 border border-zinc-700 border-r-0 px-3 py-3 rounded-l-lg">
                            {{ request()->getHost() }}/
                        </span>
                        <input type="text" 
                               id="short_keyword" 
                               name="short_keyword" 
                               value="{{ old('short_keyword') }}"
                               pattern="[a-zA-Z0-9\-_]+"
                               placeholder="my-custom-link"
                               class="flex-1 px-4 py-3 bg-zinc-800 border border-zinc-700 border-l-0 text-white rounded-r-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                    </div>
                    <p class="text-xs text-zinc-400 mt-1">
                        Leave empty to auto-generate. Only letters, numbers, hyphens, and underscores allowed.
                    </p>
                </div>

                <!-- Title -->
                <div>
                    <label for="title" class="block text-sm font-medium text-white mb-2">
                        Title (Optional)
                    </label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           value="{{ old('title') }}"
                           maxlength="255"
                           placeholder="My Important Link"
                           class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                    <p class="text-xs text-zinc-400 mt-1">Optional title for easier identification</p>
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
                              placeholder="Brief description of what this link is for..."
                              class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all resize-y">{{ old('description') }}</textarea>
                    <p class="text-xs text-zinc-400 mt-1">Optional description for internal reference</p>
                </div>

                <!-- Expiration Date -->
                <div>
                    <label for="expires_at" class="block text-sm font-medium text-white mb-2">
                        Expiration Date (Optional)
                    </label>
                    <input type="datetime-local" 
                           id="expires_at" 
                           name="expires_at" 
                           value="{{ old('expires_at') }}"
                           min="{{ now()->format('Y-m-d\TH:i') }}"
                           class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 text-white rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                    <p class="text-xs text-zinc-400 mt-1">Leave empty for permanent link</p>
                </div>

                <!-- Preview Box -->
                <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-4">
                    <h3 class="text-sm font-medium text-white mb-3 flex items-center">
                        <span class="material-icons mr-2 text-orange-400">preview</span>
                        Preview
                    </h3>
                    <div class="space-y-2">
                        <div class="text-sm">
                            <span class="text-zinc-400">Short URL:</span>
                            <span class="text-orange-400 font-mono" id="preview-url">{{ request()->getHost() }}/[keyword]</span>
                        </div>
                        <div class="text-sm">
                            <span class="text-zinc-400">Original URL:</span>
                            <span class="text-zinc-300 break-all" id="preview-original">Enter URL above</span>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex flex-col sm:flex-row gap-4 pt-6">
                    <button type="submit" 
                            class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-orange-600 hover:bg-orange-500 text-white rounded-lg font-medium transition-colors">
                        <span class="material-icons mr-2">link</span>
                        Create Short URL
                    </button>
                    <a href="{{ route('admin.url-shortener.index') }}" 
                       class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 text-white rounded-lg font-medium transition-colors">
                        <span class="material-icons mr-2">cancel</span>
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Info Box -->
        <div class="mt-8 bg-blue-500/10 border border-blue-500/20 rounded-lg p-6">
            <h3 class="text-lg font-medium text-blue-400 mb-3 flex items-center">
                <span class="material-icons mr-2">info</span>
                Important Notes
            </h3>
            <ul class="space-y-2 text-sm text-blue-300">
                <li class="flex items-start">
                    <span class="material-icons mr-2 mt-0.5 text-xs">fiber_manual_record</span>
                    Custom keywords cannot conflict with existing routes or pages
                </li>
                <li class="flex items-start">
                    <span class="material-icons mr-2 mt-0.5 text-xs">fiber_manual_record</span>
                    URLs are automatically validated and must be accessible
                </li>
                <li class="flex items-start">
                    <span class="material-icons mr-2 mt-0.5 text-xs">fiber_manual_record</span>
                    Click tracking is automatically enabled for all shortened URLs
                </li>
                <li class="flex items-start">
                    <span class="material-icons mr-2 mt-0.5 text-xs">fiber_manual_record</span>
                    Expired URLs will return a 404 error but can be reactivated
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const originalUrlInput = document.getElementById('original_url');
    const keywordInput = document.getElementById('short_keyword');
    const previewUrl = document.getElementById('preview-url');
    const previewOriginal = document.getElementById('preview-original');
    
    function updatePreview() {
        const originalUrl = originalUrlInput.value || 'Enter URL above';
        const keyword = keywordInput.value || '[keyword]';
        
        previewOriginal.textContent = originalUrl;
        previewUrl.textContent = '{{ request()->getHost() }}/' + keyword;
    }
    
    originalUrlInput.addEventListener('input', updatePreview);
    keywordInput.addEventListener('input', updatePreview);
    
    // Auto-suggest keyword from URL
    originalUrlInput.addEventListener('blur', function() {
        if (!keywordInput.value && this.value) {
            try {
                const url = new URL(this.value);
                const hostname = url.hostname.replace('www.', '');
                const path = url.pathname.replace(/[^a-zA-Z0-9]/g, '');
                const suggested = (hostname.split('.')[0] + path).substring(0, 20);
                if (suggested) {
                    keywordInput.placeholder = suggested;
                }
            } catch (e) {
                // Invalid URL, ignore
            }
        }
    });
});
</script>
@endsection