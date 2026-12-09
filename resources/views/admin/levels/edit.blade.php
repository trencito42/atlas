@extends('admin.layouts.app')

@section('title', 'Edit Level - Admin Panel - ' . config('product.community.name'))
@section('description', 'Edit an existing user level in the ' . config('product.community.name') . ' admin panel.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-6 lg:mb-8">
            <div class="flex items-center text-sm text-zinc-400 mb-4">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-purple-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">dashboard</span>Admin
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <a href="{{ route('admin.levels.index') }}" class="hover:text-purple-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">trending_up</span>Levels
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <span class="text-white">Edit Level</span>
            </div>
            <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2">Edit Level: {{ $level->name }}</h1>
            <p class="text-zinc-400">Modify the level settings and appearance</p>
        </div>

        <form method="POST" action="{{ route('admin.levels.update', $level) }}" class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            @csrf
            @method('PUT')

            <!-- Level Name -->
            <div class="mb-6">
                <label for="name" class="block text-sm font-medium text-white mb-2">Level Name</label>
                <input type="text" name="name" id="name" value="{{ old('name', $level->name) }}"
                       class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                       placeholder="e.g., Veteran Member" required>
                @error('name')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- XP Requirements -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="min_xp" class="block text-sm font-medium text-white mb-2">Minimum XP</label>
                    <input type="number" name="min_xp" id="min_xp" value="{{ old('min_xp', $level->min_xp) }}" min="0"
                           class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent" required>
                    @error('min_xp')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="max_xp" class="block text-sm font-medium text-white mb-2">Maximum XP <span class="text-zinc-400">(optional)</span></label>
                    <input type="number" name="max_xp" id="max_xp" value="{{ old('max_xp', $level->max_xp) }}" min="0"
                           class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                           placeholder="Leave empty for unlimited">
                    @error('max_xp')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Appearance -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="color" class="block text-sm font-medium text-white mb-2">Color</label>
                    <div class="flex space-x-2">
                        <input type="color" name="color" id="color" value="{{ old('color', $level->color) }}"
                               class="w-12 h-10 bg-zinc-800 border border-zinc-700 rounded cursor-pointer">
                        <input type="text" id="color_hex" value="{{ old('color', $level->color) }}"
                               class="flex-1 px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                               pattern="^#[0-9a-fA-F]{6}$" required>
                    </div>
                    @error('color')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="icon" class="block text-sm font-medium text-white mb-2">Icon <span class="text-zinc-400">(Material Icons)</span></label>
                    <input type="text" name="icon" id="icon" value="{{ old('icon', $level->icon) }}"
                           class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                           placeholder="e.g., star, diamond, military_tech">
                    @error('icon')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Sort Order -->
            <div class="mb-6">
                <label for="sort_order" class="block text-sm font-medium text-white mb-2">Sort Order</label>
                <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $level->sort_order) }}" min="0"
                       class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent" required>
                <p class="mt-1 text-xs text-zinc-400">Lower numbers appear first in the level hierarchy</p>
                @error('sort_order')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Default Level -->
            <div class="mb-6">
                <label class="flex items-center">
                    <input type="checkbox" name="is_default" value="1" {{ old('is_default', $level->is_default) ? 'checked' : '' }}
                           class="rounded border-zinc-700 bg-zinc-800 text-purple-500 focus:ring-purple-500 focus:ring-2">
                    <span class="ml-2 text-sm text-white">Set as default level for new users</span>
                </label>
                <p class="mt-1 text-xs text-zinc-400">Only one level can be default. Setting this will remove default status from other levels.</p>
            </div>

            <!-- Preview -->
            <div class="mb-6 p-4 bg-zinc-800/50 rounded-lg border border-zinc-700">
                <h4 class="text-sm font-medium text-white mb-3">Level Preview</h4>
                <div class="flex items-center space-x-3">
                    <div id="preview-icon" class="w-10 h-10 rounded-lg flex items-center justify-center" style="background-color: {{ $level->color }}20; border: 2px solid {{ $level->color }};">
                        <span class="material-icons text-white">{{ $level->icon }}</span>
                    </div>
                    <div>
                        <div id="preview-name" class="text-lg font-semibold text-white">{{ $level->name }}</div>
                        <div id="preview-xp" class="text-sm text-zinc-400">{{ $level->min_xp }} - {{ $level->max_xp ?? '∞' }} XP</div>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('admin.levels.index') }}"
                   class="inline-flex items-center justify-center px-6 py-3 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <span class="material-icons mr-2">arrow_back</span> Back to Levels
                </a>

                <button type="submit"
                        class="inline-flex items-center justify-center px-6 py-3 bg-purple-500 hover:bg-purple-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <span class="material-icons mr-2">save</span> Update Level
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const colorInput = document.getElementById('color');
    const colorHexInput = document.getElementById('color_hex');
    const nameInput = document.getElementById('name');
    const minXpInput = document.getElementById('min_xp');
    const maxXpInput = document.getElementById('max_xp');
    const iconInput = document.getElementById('icon');

    const previewIcon = document.getElementById('preview-icon');
    const previewName = document.getElementById('preview-name');
    const previewXp = document.getElementById('preview-xp');

    function updatePreview() {
        const color = colorInput.value;
        const name = nameInput.value || 'Level Name';
        const minXp = minXpInput.value || '0';
        const maxXp = maxXpInput.value || '∞';
        const icon = iconInput.value || 'grade';

        previewIcon.style.backgroundColor = color + '20';
        previewIcon.style.borderColor = color;
        previewIcon.querySelector('.material-icons').textContent = icon;
        previewName.textContent = name;
        previewXp.textContent = `${minXp} - ${maxXp} XP`;
    }

    // Sync color inputs
    colorInput.addEventListener('input', function() {
        colorHexInput.value = this.value;
        updatePreview();
    });

    colorHexInput.addEventListener('input', function() {
        if (this.value.match(/^#[0-9a-fA-F]{6}$/)) {
            colorInput.value = this.value;
            updatePreview();
        }
    });

    // Update preview on input changes
    [nameInput, minXpInput, maxXpInput, iconInput].forEach(input => {
        input.addEventListener('input', updatePreview);
    });

    // Initial preview update
    updatePreview();
});
</script>
@endsection