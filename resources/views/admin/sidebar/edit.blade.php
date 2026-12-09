@extends('admin.layouts.app')

@section('content')
    
<div class="bg-zinc-950 min-h-screen">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h1 class="text-2xl font-bold text-white mb-6">Edit Sidebar Widget</h1>

        <form action="{{ route('admin.sidebar.update', $widget) }}" method="POST" class="space-y-6 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm text-zinc-300 mb-1">Location</label>
                <select name="location" class="w-full bg-zinc-800 border border-zinc-700 rounded px-3 py-2 text-white">
                    <option value="forums" @selected($widget->location==='forums')>Forums</option>
                    <option value="global" @selected($widget->location==='global')>Global</option>
                </select>
                @error('location')<p class="text-rose-400 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm text-zinc-300 mb-1">Type</label>
                <select name="type" id="type" class="w-full bg-zinc-800 border border-zinc-700 rounded px-3 py-2 text-white">
                    <option value="selected_topics" @selected($widget->type==='selected_topics')>Selected Topics</option>
                    <option value="latest_topics" @selected($widget->type==='latest_topics')>Latest Topics</option>
                    <option value="latest_posts" @selected($widget->type==='latest_posts')>Latest Posts</option>
                    <option value="latest_status_updates" @selected($widget->type==='latest_status_updates')>Latest Status Updates</option>
                    <option value="server_players" @selected($widget->type==='server_players')>Server Players</option>
                    <option value="custom_html" @selected($widget->type==='custom_html')>Custom HTML</option>
                </select>
                @error('type')<p class="text-rose-400 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm text-zinc-300 mb-1">Title</label>
                <input type="text" name="title" value="{{ old('title', $widget->title) }}" class="w-full bg-zinc-800 border border-zinc-700 rounded px-3 py-2 text-white" placeholder="Optional title">
                @error('title')<p class="text-rose-400 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm text-zinc-300 mb-1">Position</label>
                <input type="number" name="position" value="{{ old('position', $widget->position) }}" class="w-full bg-zinc-800 border border-zinc-700 rounded px-3 py-2 text-white">
                @error('position')<p class="text-rose-400 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm text-zinc-300 mb-1 flex items-center justify-between">Settings <span class="text-zinc-500 text-xs">JSON</span></label>
                <textarea name="settings" rows="6" class="w-full bg-zinc-800 border border-zinc-700 rounded px-3 py-2 text-white">{{ old('settings', $widget->settings ? json_encode($widget->settings, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) : '') }}</textarea>
                @error('settings')<p class="text-rose-400 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" id="is_active" class="mr-2" @checked(old('is_active', $widget->is_active))>
                <label for="is_active" class="text-zinc-300">Active</label>
            </div>

            <div class="flex items-center gap-3">
                <button class="px-4 py-2 rounded bg-orange-500 text-white hover:bg-orange-600">Save</button>
                <a href="{{ route('admin.sidebar.index') }}" class="px-4 py-2 rounded bg-zinc-800 text-white hover:bg-zinc-700">Cancel</a>
            </div>
        </form>
        
        <!-- Help sections -->
        <div id="help-server_players" class="mt-6 bg-zinc-800/80 border border-zinc-700 rounded-lg p-5 hidden">
            @include('admin.help.server_players')
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('type');
    const helpSections = document.querySelectorAll('[id^="help-"]');
    
    function showHelp() {
        // Hide all help sections
        helpSections.forEach(section => {
            section.classList.add('hidden');
        });
        
        // Show the relevant help section
        const selectedType = typeSelect.value;
        const helpSection = document.getElementById('help-' + selectedType);
        if (helpSection) {
            helpSection.classList.remove('hidden');
        }
    }
    
    // Show/hide help when type changes
    typeSelect.addEventListener('change', showHelp);
    
    // Initial check
    showHelp();
});
</script>
@endpush
@endsection

