@extends('admin.layouts.app')

@section('title', 'Create Achievement - Admin - ' . config('product.community.name'))
@section('description', 'Create a new achievement for ' . config('product.community.name') . ' users.')

@section('content')
    
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center text-sm text-zinc-400 mb-6">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">
                <i class="fas fa-tachometer-alt mr-1"></i>Admin
            </a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <a href="{{ route('admin.achievements.index') }}" class="hover:text-orange-400 transition-colors">Achievements</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-white">Create</span>
        </nav>

        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-white mb-2">Create New Achievement</h1>
            <p class="text-zinc-400">Design a new achievement to reward your community members</p>
        </div>

        <!-- Success/Error Messages -->
        @if (session('success'))
            <div class="mb-6 bg-green-900/50 border border-green-500/50 text-green-400 px-4 py-3 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 bg-red-900/50 border border-red-500/50 text-red-400 px-4 py-3 rounded-lg">
                 <i class="fas fa-exclamation-circle mr-2 text-orange-400"></i><span class="text-orange-400">{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 bg-red-900/50 border border-red-500/50 text-red-400 px-4 py-3 rounded-lg">
                    <div class="font-medium mb-2 text-orange-400">
                        <i class="fas fa-exclamation-triangle mr-2 text-orange-400"></i>There were errors with your submission:
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-orange-400">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                </ul>
            </div>
        @endif

        <!-- Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <form method="POST" action="{{ route('admin.achievements.store') }}" class="space-y-6">
                @csrf

                <!-- Basic Information -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-zinc-300 mb-2">
                            Achievement Name <span class="text-orange-400">*</span>
                        </label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name') }}"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                               placeholder="e.g., First Post, Veteran Member"
                               required>
                        @error('name')
                            <p class="text-orange-400 text-sm mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Points -->
                    <div>
                        <label for="points" class="block text-sm font-medium text-zinc-300 mb-2">
                            Points Awarded <span class="text-orange-400">*</span>
                        </label>
                        <input type="number"
                               id="points"
                               name="points"
                               value="{{ old('points', 10) }}"
                               min="0"
                               max="1000"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                               required>
                        @error('points')
                            <p class="text-orange-400 text-sm mt-2">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-medium text-zinc-300 mb-2">
                        Description <span class="text-orange-400">*</span>
                    </label>
                    <textarea id="description"
                              name="description"
                              rows="3"
                              class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-y"
                              placeholder="Describe what this achievement is for..."
                              required>{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-orange-400 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Visual Settings -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Icon -->
                    <div>
                        <label for="icon" class="block text-sm font-medium text-zinc-300 mb-2">
                            Icon (FontAwesome class)
                        </label>
                        <input type="text"
                               id="icon"
                               name="icon"
                               value="{{ old('icon', 'fas fa-trophy') }}"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                               placeholder="fas fa-trophy">
                        <p class="text-zinc-500 text-xs mt-1">
                            Use FontAwesome classes (e.g., fas fa-star, fas fa-medal, fas fa-crown)
                        </p>
                        @error('icon')
                            <p class="text-orange-400 text-sm mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Color -->
                    <div>
                        <label for="color" class="block text-sm font-medium text-zinc-300 mb-2">
                            Color <span class="text-orange-400">*</span>
                        </label>
                        <div class="flex items-center space-x-3">
                            <input type="color"
                                   id="color"
                                   name="color"
                                   value="{{ old('color', '#F59E0B') }}"
                                   class="w-16 h-12 bg-zinc-800 border border-zinc-700 rounded-lg cursor-pointer">
                            <input type="text"
                                   id="color-text"
                                   value="{{ old('color', '#F59E0B') }}"
                                   class="flex-1 px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="#F59E0B">
                        </div>
                        @error('color')
                            <p class="text-orange-400 text-sm mt-2">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Achievement Type -->
                <div>
                    <label class="block text-sm font-medium text-zinc-300 mb-3">
                        Achievement Type <span class="text-orange-400">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="flex items-start space-x-3 p-4 bg-zinc-800 border border-zinc-700 rounded-lg cursor-pointer hover:border-zinc-600 transition-colors">
                            <input type="radio"
                                   name="type"
                                   value="manual"
                                   {{ old('type', 'manual') === 'manual' ? 'checked' : '' }}
                                   class="mt-1 w-4 h-4 text-orange-500 border-zinc-600 bg-zinc-700 focus:ring-orange-500">
                            <div>
                                <div class="text-white font-medium">Manual</div>
                                <div class="text-zinc-400 text-sm">Awarded manually by administrators</div>
                            </div>
                        </label>
                        <label class="flex items-start space-x-3 p-4 bg-zinc-800 border border-zinc-700 rounded-lg cursor-pointer hover:border-zinc-600 transition-colors">
                            <input type="radio"
                                   name="type"
                                   value="automatic"
                                   {{ old('type') === 'automatic' ? 'checked' : '' }}
                                   class="mt-1 w-4 h-4 text-orange-500 border-zinc-600 bg-zinc-700 focus:ring-orange-500">
                            <div>
                                <div class="text-white font-medium">Automatic</div>
                                <div class="text-zinc-400 text-sm">Awarded based on criteria</div>
                            </div>
                        </label>
                    </div>
                    @error('type')
                        <p class="text-orange-400 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Automatic Criteria (shown when automatic is selected) -->
                <div id="criteria-section" class="space-y-4" style="display: none;">
                    <h3 class="text-lg font-semibold text-white mb-4">Automatic Criteria</h3>

                    <div>
                        <label for="criteria_type" class="block text-sm font-medium text-zinc-300 mb-2">
                            Criteria Type
                        </label>
                        <select id="criteria_type" name="criteria_type"
                                class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                            <option value="">Select criteria type...</option>
                            <option value="posts_count" {{ old('criteria_type') == 'posts_count' ? 'selected' : '' }}>Posts Count</option>
                            <option value="topics_count" {{ old('criteria_type') == 'topics_count' ? 'selected' : '' }}>Topics Count</option>
                            <option value="member_days" {{ old('criteria_type') == 'member_days' ? 'selected' : '' }}>Membership Duration</option>
                            <option value="achievements_count" {{ old('criteria_type') == 'achievements_count' ? 'selected' : '' }}>Achievement Count</option>
                        </select>
                    </div>

                    <!-- Posts Count Criteria -->
                    <div id="posts_count_criteria" class="criteria-fields" style="display: none;">
                        <label for="posts_count" class="block text-sm font-medium text-zinc-300 mb-2">
                            Required Posts Count
                        </label>
                        <input type="number" id="posts_count" name="posts_count" value="{{ old('posts_count', 1) }}"
                               min="1" max="10000"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                               placeholder="e.g., 10">
                        <p class="text-zinc-500 text-xs mt-1">User must have at least this many posts</p>
                    </div>

                    <!-- Topics Count Criteria -->
                    <div id="topics_count_criteria" class="criteria-fields" style="display: none;">
                        <label for="topics_count" class="block text-sm font-medium text-zinc-300 mb-2">
                            Required Topics Count
                        </label>
                        <input type="number" id="topics_count" name="topics_count" value="{{ old('topics_count', 1) }}"
                               min="1" max="1000"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                               placeholder="e.g., 5">
                        <p class="text-zinc-500 text-xs mt-1">User must have created at least this many topics</p>
                    </div>

                    <!-- Member Days Criteria -->
                    <div id="member_days_criteria" class="criteria-fields" style="display: none;">
                        <label for="member_days" class="block text-sm font-medium text-zinc-300 mb-2">
                            Required Membership Days
                        </label>
                        <input type="number" id="member_days" name="member_days" value="{{ old('member_days', 30) }}"
                               min="1" max="3650"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                               placeholder="e.g., 30">
                        <p class="text-zinc-500 text-xs mt-1">User must have been a member for at least this many days</p>
                    </div>

                    <!-- Achievement Count Criteria -->
                    <div id="achievements_count_criteria" class="criteria-fields" style="display: none;">
                        <label for="achievements_count" class="block text-sm font-medium text-zinc-300 mb-2">
                            Required Achievement Count
                        </label>
                        <input type="number" id="achievements_count" name="achievements_count" value="{{ old('achievements_count', 3) }}"
                               min="1" max="100"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                               placeholder="e.g., 3">
                        <p class="text-zinc-500 text-xs mt-1">User must have earned at least this many other achievements</p>
                    </div>

                    <input type="hidden" id="criteria_json" name="criteria">
                </div>

                    <!-- Advanced criteria -->
                    <div class="mt-6 border-t border-zinc-800 pt-4">
                        <label class="flex items-center mb-2">
                            <input type="checkbox" id="use_advanced" class="w-4 h-4 text-orange-500 border-zinc-600 bg-zinc-700 rounded">
                            <span class="ml-2 text-sm text-zinc-300">Use advanced criteria (JSON)</span>
                        </label>
                        <textarea id="criteria_advanced" rows="6" class="w-full px-3 py-2 bg-zinc-800 border border-zinc-700 rounded text-white placeholder-zinc-500" placeholder='{"logic":"AND","items":[{"type":"posts_count","count":10},{"type":"member_days","days":30}]}' style="display:none;"></textarea>
                        <p class="text-xs text-zinc-500 mt-1">Leave empty to use the simple selector above. When provided, this JSON will be saved.</p>
                    </div>


                <!-- Status -->
                <div>
                    <label class="flex items-center">
                        <input type="checkbox"
                               name="is_active"
                               {{ old('is_active', true) ? 'checked' : '' }}
                               class="w-4 h-4 text-orange-500 border-zinc-600 bg-zinc-700 focus:ring-orange-500 rounded">
                        <span class="ml-2 text-sm text-zinc-300">Achievement is active</span>
                    </label>
                    <p class="text-zinc-500 text-xs mt-1">
                        Inactive achievements cannot be awarded to users
                    </p>
                </div>

                <!-- Preview -->
                <div class="border-t border-zinc-800 pt-6">
                    <h3 class="text-lg font-semibold text-white mb-4">Preview</h3>
                    <div class="bg-zinc-800 border border-zinc-700 rounded-lg p-4">
                        <div class="flex items-center space-x-3">
                            <div id="preview-icon" class="w-12 h-12 rounded-lg flex items-center justify-center text-xl"
                                 style="background-color: #F59E0B20; color: #F59E0B">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div>
                                <div id="preview-name" class="text-white font-semibold">Achievement Name</div>
                                <div id="preview-description" class="text-zinc-400 text-sm">Achievement description will appear here</div>
                                <div id="preview-points" class="text-yellow-400 text-sm font-medium">10 points</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 pt-6 border-t border-zinc-800">
                    <a href="{{ route('admin.achievements.index') }}"
                       class="inline-flex items-center justify-center px-6 py-3 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white rounded-lg font-medium transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Achievements
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors">
                        <i class="fas fa-plus mr-2"></i> Create Achievement
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.getElementById('name');
    const descriptionInput = document.getElementById('description');
    const pointsInput = document.getElementById('points');
    const iconInput = document.getElementById('icon');
    const colorInput = document.getElementById('color');
    const colorTextInput = document.getElementById('color-text');

    const previewName = document.getElementById('preview-name');
    const previewDescription = document.getElementById('preview-description');
    const previewPoints = document.getElementById('preview-points');
    const previewIcon = document.getElementById('preview-icon');

    function updatePreview() {
        previewName.textContent = nameInput.value || 'Achievement Name';
        previewDescription.textContent = descriptionInput.value || 'Achievement description will appear here';
        previewPoints.textContent = (pointsInput.value || '10') + ' points';

        const iconClass = iconInput.value || 'fas fa-trophy';
        const color = colorInput.value || '#F59E0B';

        previewIcon.innerHTML = `<i class="${iconClass}"></i>`;
        previewIcon.style.backgroundColor = color + '20';
        previewIcon.style.color = color;
    }

    // Sync color inputs
    colorInput.addEventListener('input', function() {
        colorTextInput.value = this.value;
        updatePreview();
    });

    colorTextInput.addEventListener('input', function() {
        if (/^#[0-9A-F]{6}$/i.test(this.value)) {
            colorInput.value = this.value;
            updatePreview();
        }
    });

    // Update preview on input changes
    [nameInput, descriptionInput, pointsInput, iconInput].forEach(input => {
        input.addEventListener('input', updatePreview);
    });

    // Initial preview update
    updatePreview();

    // Handle achievement type changes
    const typeInputs = document.querySelectorAll('input[name="type"]');
    const criteriaSection = document.getElementById('criteria-section');

    function toggleCriteriaSection() {
        const selectedType = document.querySelector('input[name="type"]:checked')?.value;
        if (selectedType === 'automatic') {
            criteriaSection.style.display = 'block';
        } else {
            criteriaSection.style.display = 'none';
        }
    }

    typeInputs.forEach(input => {
        input.addEventListener('change', toggleCriteriaSection);
    });

    // Handle criteria type changes
    const criteriaTypeSelect = document.getElementById('criteria_type');
    const criteriaFields = document.querySelectorAll('.criteria-fields');
    const criteriaJsonInput = document.getElementById('criteria_json');

    function toggleCriteriaFields() {
        const selectedType = criteriaTypeSelect.value;

        // Hide all criteria fields
        criteriaFields.forEach(field => {
            field.style.display = 'none';
        });

        // Show selected criteria field
        if (selectedType) {
            const targetField = document.getElementById(selectedType + '_criteria');
            if (targetField) {
                targetField.style.display = 'block';
            }
        }

        updateCriteriaJson();
    }

    function updateCriteriaJson() {
        const selectedType = criteriaTypeSelect.value;
        let criteria = null;

        if (selectedType) {
            criteria = { type: selectedType };

            // Get the specific value based on type
            switch (selectedType) {
                case 'posts_count':
                    criteria.count = parseInt(document.getElementById('posts_count').value) || 1;
                    break;
                case 'topics_count':
                    criteria.count = parseInt(document.getElementById('topics_count').value) || 1;
                    break;
                case 'member_days':
                    criteria.days = parseInt(document.getElementById('member_days').value) || 30;
                    break;
                case 'achievements_count':
                    criteria.count = parseInt(document.getElementById('achievements_count').value) || 3;
                    break;
            }
        }

        criteriaJsonInput.value = criteria ? JSON.stringify(criteria) : '';
    }

    criteriaTypeSelect.addEventListener('change', toggleCriteriaFields);

    // Advanced criteria handling
    const useAdvanced = document.getElementById('use_advanced');
    const criteriaAdvanced = document.getElementById('criteria_advanced');

    function applyAdvancedToggle(){
        const on = !!useAdvanced?.checked;
        if(criteriaAdvanced){ criteriaAdvanced.style.display = on ? 'block' : 'none'; }
        if(on){
            // When advanced is on, prefer the textarea value
            criteriaJsonInput.value = criteriaAdvanced.value.trim();
        } else {
            // Recompute from simple selector
            updateCriteriaJson();
        }
    }
    useAdvanced?.addEventListener('change', applyAdvancedToggle);
    criteriaAdvanced?.addEventListener('input', ()=>{ if(useAdvanced?.checked){ criteriaJsonInput.value = criteriaAdvanced.value.trim(); }});

    // On submit, ensure criteria_json reflects advanced textarea when enabled
    document.querySelector('form[action="{{ route('admin.achievements.store') }}"]')?.addEventListener('submit', function(){
        if(useAdvanced?.checked){ criteriaJsonInput.value = criteriaAdvanced.value.trim(); } else { updateCriteriaJson(); }
    });

    // Initial setup
    toggleCriteriaSection();
    toggleCriteriaFields();
    applyAdvancedToggle();
});
</script>
@endpush
@endsection