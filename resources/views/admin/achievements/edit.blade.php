@extends('admin.layouts.app')

@section('title', 'Edit Achievement - Admin - ' . config('product.community.name'))
@section('description', 'Edit the ' . $achievement->name . ' achievement.')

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
            <a href="{{ route('admin.achievements.show', $achievement) }}" class="hover:text-orange-400 transition-colors">{{ $achievement->name }}</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-white">Edit</span>
        </nav>

        <!-- Header -->
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Edit Achievement</h1>
                    <p class="text-zinc-400 mt-2">Update the details for the {{ $achievement->name }} achievement.</p>
                </div>
                <div class="flex items-center space-x-3 mt-4 sm:mt-0">
                    <a href="{{ route('admin.achievements.show', $achievement) }}" class="inline-flex items-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Details
                    </a>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        @if (session('success'))
            <div class="mb-6 bg-green-900/50 border border-green-500/50 text-green-400 px-4 py-3 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 bg-red-900/50 border border-red-500/50 text-red-400 px-4 py-3 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 bg-red-900/50 border border-red-500/50 text-red-400 px-4 py-3 rounded-lg">
                <div class="font-medium mb-2">
                    <i class="fas fa-exclamation-triangle mr-2"></i>There were errors with your submission:
                </div>
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Achievement Form -->
        <div class="max-w-4xl">
            <form action="{{ route('admin.achievements.update', $achievement) }}" method="POST" class="bg-zinc-800 rounded-xl p-6 border border-zinc-700">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Achievement Name -->
                    <div class="md:col-span-2">
                        <label for="name" class="block text-sm font-medium text-zinc-300 mb-2">
                            Achievement Name <span class="text-orange-400">*</span>
                        </label>
                        <input type="text" 
                               id="name" 
                               name="name" 
                               value="{{ old('name', $achievement->name) }}"
                               class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('name') border-red-500 @enderror"
                               placeholder="Enter achievement name"
                               required>
                        @error('name')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Achievement Description -->
                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-medium text-zinc-300 mb-2">
                            Description <span class="text-orange-400">*</span>
                        </label>
                        <textarea id="description" 
                                  name="description" 
                                  rows="3"
                                  class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('description') border-red-500 @enderror"
                                  placeholder="Describe what this achievement is for"
                                  required>{{ old('description', $achievement->description) }}</textarea>
                        @error('description')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Icon -->
                    <div>
                        <label for="icon" class="block text-sm font-medium text-zinc-300 mb-2">
                            Icon (FontAwesome class)
                        </label>
                        <input type="text" 
                               id="icon" 
                               name="icon" 
                               value="{{ old('icon', $achievement->icon) }}"
                               class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('icon') border-red-500 @enderror"
                               placeholder="e.g., fas fa-trophy">
                        @error('icon')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-zinc-500 text-sm mt-1">Leave empty to use default trophy icon</p>
                    </div>

                    <!-- Color -->
                    <div>
                        <label for="color" class="block text-sm font-medium text-zinc-300 mb-2">
                            Color <span class="text-orange-400">*</span>
                        </label>
                        <div class="flex items-center space-x-2">
                            <input type="color" 
                                   id="color" 
                                   name="color" 
                                   value="{{ old('color', $achievement->color) }}"
                                   class="w-12 h-10 bg-zinc-900 border border-zinc-600 rounded-lg cursor-pointer @error('color') border-red-500 @enderror">
                            <input type="text" 
                                   id="color_text" 
                                   name="color_text" 
                                   value="{{ old('color', $achievement->color) }}"
                                   class="flex-1 bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="#FF0000"
                                   readonly>
                        </div>
                        @error('color')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Points -->
                    <div>
                        <label for="points" class="block text-sm font-medium text-zinc-300 mb-2">
                            Points <span class="text-orange-400">*</span>
                        </label>
                        <input type="number" 
                               id="points" 
                               name="points" 
                               value="{{ old('points', $achievement->points) }}"
                               min="0" 
                               max="1000"
                               class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('points') border-red-500 @enderror"
                               placeholder="0"
                               required>
                        @error('points')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Achievement Type -->
                    <div>
                        <label for="type" class="block text-sm font-medium text-zinc-300 mb-2">
                            Type <span class="text-orange-400">*</span>
                        </label>
                        <select id="type" 
                                name="type" 
                                class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent @error('type') border-red-500 @enderror"
                                required>
                            <option value="manual" {{ old('type', $achievement->type) === 'manual' ? 'selected' : '' }}>Manual - Awarded by administrators</option>
                            <option value="automatic" {{ old('type', $achievement->type) === 'automatic' ? 'selected' : '' }}>Automatic - Awarded based on criteria</option>
                        </select>
                        @error('type')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="md:col-span-2">
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   id="is_active" 
                                   name="is_active" 
                                   value="1"
                                   {{ old('is_active', $achievement->is_active) ? 'checked' : '' }}
                                   class="w-4 h-4 text-orange-600 bg-zinc-900 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2">
                            <label for="is_active" class="ml-2 text-sm text-zinc-300">
                                Active (achievement can be awarded to users)
                            </label>
                        </div>
                        @error('is_active')
                            <p class="text-orange-400 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Automatic Achievement Criteria -->
                <div id="criteria-section" class="mt-6 {{ old('type', $achievement->type) === 'automatic' ? '' : 'hidden' }}" x-data="achievementCriteria()">
                    <h3 class="text-lg font-semibold text-white mb-4">Achievement Criteria</h3>
                    
                    @php
                        $criteria = old('criteria');
                        if (!$criteria && $achievement->criteria) {
                            $criteria = is_string($achievement->criteria) ? json_decode($achievement->criteria, true) : $achievement->criteria;
                        }
                        
                        // Determine if we have multi-criteria or single criteria format
                        $isMultiCriteria = isset($criteria['items']) && is_array($criteria['items']);
                        $criteriaItems = $isMultiCriteria ? $criteria['items'] : [$criteria];
                        $criteriaLogic = $isMultiCriteria ? ($criteria['logic'] ?? 'AND') : 'AND';
                    @endphp
                    
                    <!-- Criteria Logic -->
                    <div class="mb-4 p-4 bg-zinc-800/30 border border-zinc-700 rounded-lg">
                        <label class="block text-sm font-medium text-zinc-300 mb-2">
                            <i class="fas fa-code-branch mr-2 text-orange-400"></i> Logic Rule
                        </label>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="flex items-center p-2 bg-zinc-800/50 rounded-lg border border-zinc-700 hover:bg-zinc-800 cursor-pointer transition">
                                <input type="radio" 
                                       name="criteria[logic]" 
                                       value="AND"
                                       x-model="criteriaLogic"
                                       {{ $criteriaLogic === 'AND' ? 'checked' : '' }}
                                       class="w-4 h-4 text-orange-600 bg-zinc-900 border-zinc-600 focus:ring-orange-500">
                                <span class="ml-2 text-sm text-zinc-300">ALL criteria must be met (AND)</span>
                            </label>
                            <label class="flex items-center p-2 bg-zinc-800/50 rounded-lg border border-zinc-700 hover:bg-zinc-800 cursor-pointer transition">
                                <input type="radio" 
                                       name="criteria[logic]" 
                                       value="OR"
                                       x-model="criteriaLogic"
                                       {{ $criteriaLogic === 'OR' ? 'checked' : '' }}
                                       class="w-4 h-4 text-orange-600 bg-zinc-900 border-zinc-600 focus:ring-orange-500">
                                <span class="ml-2 text-sm text-zinc-300">ANY criteria can be met (OR)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Criteria Items -->
                    <template x-for="(item, index) in criteriaItems" :key="index">
                        <div class="p-4 bg-zinc-800/50 border border-zinc-700 rounded-lg mb-4">
                            <div class="flex justify-between items-center mb-3">
                                <h4 class="text-sm font-medium text-zinc-300 flex items-center">
                                    <i class="fas fa-check-circle mr-2 text-orange-400"></i>
                                    Criteria #<span x-text="index + 1"></span>
                                </h4>
                                <button type="button" @click="removeCriteria(index)" 
                                        class="p-1 bg-zinc-700 hover:bg-rose-900/50 text-zinc-400 hover:text-rose-400 rounded-lg transition">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            
                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-zinc-400 mb-2">
                                        Criteria Type
                                    </label>
                                    <select :name="'criteria[items]['+index+'][type]'"
                                            x-model="item.type"
                                            @change="updateFields(item)"
                                            class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                                        <option value="">Select criteria type...</option>
                                        <optgroup label="Activity">
                                            <option value="post_count">Number of Posts</option>
                                            <option value="topic_count">Number of Topics</option>
                                            <option value="reply_count">Number of Replies</option>
                                            <option value="best_answers">Best Answers</option>
                                            <option value="status_updates">Status Updates</option>
                                            <option value="likes_received">Likes Received</option>
                                            <option value="likes_given">Likes Given</option>
                                        </optgroup>
                                        <optgroup label="Social">
                                            <option value="followers_count">Followers Count</option>
                                            <option value="following_count">Following Count</option>
                                        </optgroup>
                                        <optgroup label="User Account">
                                            <option value="registration_days">Days Registered</option>
                                            <option value="consecutive_days">Consecutive Login Days</option>
                                            <option value="xp_points">XP Points</option>
                                            <option value="profile_complete">Profile Complete</option>
                                        </optgroup>
                                        <optgroup label="Advanced">
                                            <option value="achievement_count">Number of Achievements</option>
                                            <option value="server_added">Servers Added</option>
                                            <option value="forum_visit_count">Forum Visits</option>
                                            <option value="chat_message_count">Chat Messages</option>
                                            <option value="group_member">Group Membership</option>
                                        </optgroup>
                                    </select>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="item.type">
                                    <div x-show="needsOperation(item)">
                                        <label class="block text-xs font-medium text-zinc-400 mb-2">
                                            Operation
                                        </label>
                                        <select :name="'criteria[items]['+index+'][operation]'"
                                                x-model="item.operation"
                                                class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                                            <option value="equals">Equals exactly</option>
                                            <option value="greater_than_or_equal">Greater than or equal to</option>
                                            <option value="less_than_or_equal">Less than or equal to</option>
                                            <option value="greater_than">Greater than</option>
                                            <option value="less_than">Less than</option>
                                        </select>
                                    </div>
                                    
                                    <div x-show="needsValue(item)">
                                        <label class="block text-xs font-medium text-zinc-400 mb-2">
                                            Value
                                        </label>
                                        <input type="number" 
                                               :name="'criteria[items]['+index+'][value]'"
                                               x-model="item.value"
                                               min="1"
                                               class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white text-sm placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                               placeholder="e.g., 10">
                                    </div>
                                    
                                    <div x-show="item.type === 'group_member'" class="md:col-span-2">
                                        <label class="block text-xs font-medium text-zinc-400 mb-2">
                                            Group
                                        </label>
                                        <select :name="'criteria[items]['+index+'][value]'"
                                                x-model="item.value"
                                                class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                                            <option value="">Select a group...</option>
                                            @foreach(\App\Models\Group::orderBy('name')->get() as $group)
                                                <option value="{{ $group->id }}">{{ $group->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-zinc-400 mb-2">
                                            Description (Optional)
                                        </label>
                                        <input type="text" 
                                               :name="'criteria[items]['+index+'][description]'"
                                               x-model="item.description"
                                               class="w-full bg-zinc-900 border border-zinc-600 rounded-lg px-3 py-2 text-white text-sm placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                               placeholder="Custom description for this criteria">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                    
                    <button type="button" @click="addCriteria()" 
                            class="px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-sm rounded-lg border border-zinc-700 flex items-center">
                        <i class="fas fa-plus mr-2"></i> Add Another Criteria
                    </button>
                </div>

                <!-- Form Actions -->
                <div class="flex items-center justify-between mt-8 pt-6 border-t border-zinc-700">
                    <a href="{{ route('admin.achievements.show', $achievement) }}" class="inline-flex items-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                    
                    <button type="submit" class="inline-flex items-center px-6 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-save mr-2"></i>Update Achievement
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function achievementCriteria() {
    return {
        criteriaLogic: '{{ $criteriaLogic }}',
        criteriaItems: @json($criteriaItems ?? [['type' => '', 'operation' => 'greater_than_or_equal', 'value' => '10']]),
        
        init() {
            // If there are no criteria items, add an empty one
            if (this.criteriaItems.length === 0) {
                this.addCriteria();
            }
            
            // For each criteria, ensure it has operation and value fields
            this.criteriaItems.forEach(item => {
                if (!item.operation) {
                    item.operation = 'greater_than_or_equal';
                }
                
                // If old format used count, convert to value
                if (item.count && !item.value) {
                    item.value = item.count;
                    delete item.count;
                }
                
                // If old format used days, convert to value
                if (item.days && !item.value) {
                    item.value = item.days;
                    delete item.days;
                }
            });
        },
        
        addCriteria() {
            this.criteriaItems.push({ 
                type: '', 
                operation: 'greater_than_or_equal',
                value: '10',
                description: ''
            });
        },
        
        removeCriteria(index) {
            if (this.criteriaItems.length > 1) {
                this.criteriaItems.splice(index, 1);
            } else {
                // If this is the last criteria, just reset it
                this.criteriaItems[0] = { 
                    type: '', 
                    operation: 'greater_than_or_equal',
                    value: '10',
                    description: ''
                };
            }
        },
        
        needsOperation(item) {
            // All numeric criteria types need an operation
            return item.type && item.type !== 'profile_complete' && item.type !== 'group_member';
        },
        
        needsValue(item) {
            // All criteria types except for boolean types need a value
            return item.type && item.type !== 'profile_complete';
        },
        
        updateFields(item) {
            // Set default values based on the criteria type
            switch(item.type) {
                case 'post_count':
                case 'topic_count':
                case 'reply_count':
                    item.value = '10';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'registration_days':
                    item.value = '30';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'xp_points':
                    item.value = '100';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'consecutive_days':
                    item.value = '7';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'likes_received':
                case 'likes_given':
                    item.value = '25';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'best_answers':
                    item.value = '5';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'server_added':
                    item.value = '1';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'profile_complete':
                    // No value needed for boolean criteria
                    item.value = 'true';
                    item.operation = 'equals';
                    break;
                    
                case 'achievement_count':
                    item.value = '5';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'forum_visit_count':
                    item.value = '20';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'chat_message_count':
                    item.value = '50';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'followers_count':
                case 'following_count':
                    item.value = '10';
                    item.operation = 'greater_than_or_equal';
                    break;
                    
                case 'group_member':
                    item.value = '';
                    item.operation = 'equals';
                    break;
                    
                default:
                    item.value = '10';
                    item.operation = 'greater_than_or_equal';
            }
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('type');
    const criteriaSection = document.getElementById('criteria-section');
    const colorPicker = document.getElementById('color');
    const colorText = document.getElementById('color_text');

    // Handle achievement type change
    typeSelect?.addEventListener('change', function() {
        if (this.value === 'automatic') {
            criteriaSection.classList.remove('hidden');
        } else {
            criteriaSection.classList.add('hidden');
        }
    });

    // Sync color picker with text input
    colorPicker?.addEventListener('change', function() {
        colorText.value = this.value;
    });
});
</script>
@endsection