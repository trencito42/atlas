@extends('admin.layouts.app')

@section('title', 'Edit Subscription Plan - ' . $plan->name)
@section('description', 'Edit subscription plan details and features.')

@section('content')
<div>
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-white">Edit Subscription Plan</h1>
                <p class="text-zinc-400">Update details for plan: {{ $plan->name }}</p>
            </div>
            <a href="{{ route('admin.subscriptions.index') }}" class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-zinc-300 hover:text-white rounded-lg border border-zinc-700 transition-colors">
                <span class="material-icons mr-2">arrow_back</span>
                <span>Back to Plans</span>
            </a>
        </div>

        <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden p-6">
            <form id="subscription-form" action="{{ route('admin.subscriptions.update', $plan->id) }}" method="POST" class="space-y-6">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h2 class="text-xl font-semibold text-white mb-4">Plan Details</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label for="name" class="block text-sm font-medium text-zinc-400">Plan Name</label>
                                <div class="mt-1">
                                    <input type="text" id="name" name="name" value="{{ old('name', $plan->name) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="e.g. Phoenix Rising">
                                </div>
                                @error('name')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label for="slug" class="block text-sm font-medium text-zinc-400">Plan Slug</label>
                                <div class="mt-1">
                                    <input type="text" id="slug" name="slug" value="{{ old('slug', $plan->slug) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="e.g. phoenix-rising">
                                </div>
                                @error('slug')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label for="description" class="block text-sm font-medium text-zinc-400">Description</label>
                                <div class="mt-1">
                                    <textarea id="description" name="description" rows="3" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="Describe the plan benefits">{{ old('description', $plan->description) }}</textarea>
                                </div>
                                @error('description')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label for="theme" class="block text-sm font-medium text-zinc-400">Plan Theme</label>
                                <div class="mt-1">
                                    <select id="theme" name="theme" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white">
                                        <option value="phoenix" {{ old('theme', $plan->theme) == 'phoenix' ? 'selected' : '' }}>Phoenix</option>
                                        <option value="dragon" {{ old('theme', $plan->theme) == 'dragon' ? 'selected' : '' }}>Dragon</option>
                                        <option value="griffin" {{ old('theme', $plan->theme) == 'griffin' ? 'selected' : '' }}>Griffin</option>
                                        <option value="titan" {{ old('theme', $plan->theme) == 'titan' ? 'selected' : '' }}>Titan</option>
                                        <option value="olympian" {{ old('theme', $plan->theme) == 'olympian' ? 'selected' : '' }}>Olympian</option>
                                    </select>
                                </div>
                                @error('theme')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="price" class="block text-sm font-medium text-zinc-400">Price</label>
                                    <div class="mt-1">
                                        <input type="number" step="0.01" id="price" name="price" value="{{ old('price', $plan->price) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="9.99">
                                    </div>
                                    @error('price')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                                </div>
                                
                                <div>
                                    <label for="currency" class="block text-sm font-medium text-zinc-400">Currency</label>
                                    <div class="mt-1">
                                        <select id="currency" name="currency" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white">
                                            <option value="USD" {{ old('currency', $plan->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                            <option value="EUR" {{ old('currency', $plan->currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                                            <option value="GBP" {{ old('currency', $plan->currency) == 'GBP' ? 'selected' : '' }}>GBP</option>
                                            <option value="RON" {{ old('currency', $plan->currency) == 'RON' ? 'selected' : '' }}>RON</option>
                                        </select>
                                    </div>
                                    @error('currency')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            
                            <div>
                                <label for="duration_days" class="block text-sm font-medium text-zinc-400">Duration (days)</label>
                                <div class="mt-1">
                                    <input type="number" id="duration_days" name="duration_days" value="{{ old('duration_days', $plan->duration_days) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white">
                                </div>
                                @error('duration_days')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <h2 class="text-xl font-semibold text-white mb-4">Appearance & Bonuses</h2>
                        
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="icon" class="block text-sm font-medium text-zinc-400">Icon</label>
                                    <div class="mt-1">
                                        <input type="text" id="icon" name="icon" value="{{ old('icon', $plan->icon) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="fa-fire">
                                    </div>
                                    <p class="mt-1 text-xs text-zinc-500">FontAwesome icon name</p>
                                    @error('icon')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                                </div>
                                
                                <div>
                                    <label for="color" class="block text-sm font-medium text-zinc-400">Color</label>
                                    <div class="mt-1">
                                        <input type="color" id="color" name="color" value="{{ old('color', $plan->color) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white">
                                    </div>
                                    @error('color')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            
                            <div>
                                <label for="image_url" class="block text-sm font-medium text-zinc-400">Plan Image URL</label>
                                <div class="mt-1">
                                    <input type="text" id="image_url" name="image_url" value="{{ old('image_url', $plan->image_url) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="https://example.com/plan-image.jpg">
                                </div>
                                <p class="mt-1 text-xs text-zinc-500">URL to an image representing this plan</p>
                                @error('image_url')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label for="badge_id" class="block text-sm font-medium text-zinc-400">Badge</label>
                                <div class="mt-1">
                                    <select id="badge_id" name="badge_id" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white">
                                        <option value="">No Badge</option>
                                        @foreach(\App\Models\Badge::orderBy('name')->get() as $badge)
                                            <option value="{{ $badge->id }}" {{ old('badge_id', $plan->badge_id) == $badge->id ? 'selected' : '' }}>
                                                {{ $badge->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="mt-1 text-xs text-zinc-500">Badge awarded to subscribers</p>
                                @error('badge_id')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label for="group_id" class="block text-sm font-medium text-zinc-400">User Group</label>
                                <div class="mt-1">
                                    <select id="group_id" name="group_id" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white">
                                        <option value="">No Group</option>
                                        @foreach($groups as $group)
                                            <option value="{{ $group->id }}" {{ old('group_id', $plan->group_id) == $group->id ? 'selected' : '' }}>
                                                {{ $group->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="mt-1 text-xs text-zinc-500">Group to assign to subscribers</p>
                                @error('group_id')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label for="xp_multiplier" class="block text-sm font-medium text-zinc-400">XP Multiplier</label>
                                <div class="mt-1">
                                    <input type="number" step="0.01" id="xp_multiplier" name="xp_multiplier" value="{{ old('xp_multiplier', $plan->xp_multiplier) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" min="1.0" max="10.0">
                                </div>
                                <p class="mt-1 text-xs text-zinc-500">How much to multiply earned XP (1.0 = normal, 2.0 = double)</p>
                                @error('xp_multiplier')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-6 border-t border-zinc-800">
                    <div>
                        <h2 class="text-xl font-semibold text-white mb-4">Features & Benefits</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-zinc-400 mb-2">Features (one per line)</label>
                                <div>
                                    <textarea id="features_input" rows="6" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="XP multiplier x1.5&#10;Premium forum access&#10;Custom status length">{{ old('features', $plan->features ? implode("\n", $plan->features) : '') }}</textarea>
                                </div>
                                <div id="features_container"></div>
                                @error('features')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                                @error('features.*')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-zinc-400 mb-2">Server Benefits (one per line)</label>
                                <div>
                                    <textarea id="server_benefits_input" rows="6" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="Priority slot on all game servers&#10;Access to VIP-only weapons">{{ old('server_benefits', $plan->server_benefits ? implode("\n", $plan->server_benefits) : '') }}</textarea>
                                </div>
                                <div id="server_benefits_container"></div>
                                @error('server_benefits')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                                @error('server_benefits.*')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-zinc-400 mb-2">Additional Perks (one per line)</label>
                                <div>
                                    <textarea id="perks_input" rows="6" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white" placeholder="Custom player title&#10;Priority support">{{ old('perks', $plan->perks ? implode("\n", $plan->perks) : '') }}</textarea>
                                </div>
                                <div id="perks_container"></div>
                                @error('perks')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                                @error('perks.*')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <h2 class="text-xl font-semibold text-white mb-4">Server Access</h2>
                        
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <input type="hidden" name="all_servers_access" value="0">
                                <input type="checkbox" id="all_servers_access" name="all_servers_access" value="1" {{ old('all_servers_access', $plan->all_servers_access) ? 'checked' : '' }} class="bg-zinc-800 border-zinc-700 rounded text-orange-500 focus:ring-orange-500">
                                <label for="all_servers_access" class="ml-2 block text-sm text-white">
                                    All servers access
                                </label>
                            </div>                            <div id="specific_servers" class="{{ old('all_servers_access', $plan->all_servers_access) ? 'hidden' : '' }}">
                                <label class="block text-sm font-medium text-zinc-400 mb-2">Select specific servers</label>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 max-h-96 overflow-y-auto p-2">
                                    @foreach(\App\Models\Server::orderBy('name')->get() as $server)
                                        <div class="flex items-center">
                                            <input type="checkbox" id="server_{{ $server->id }}" name="server_ids[]" value="{{ $server->id }}" 
                                                {{ (is_array(old('server_ids', $plan->server_ids)) && in_array($server->id, old('server_ids', $plan->server_ids ?? []))) ? 'checked' : '' }}
                                                class="bg-zinc-800 border-zinc-700 rounded text-orange-500 focus:ring-orange-500">
                                            <label for="server_{{ $server->id }}" class="ml-2 block text-sm text-zinc-300">
                                                {{ $server->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('server_ids')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <h3 class="text-lg font-semibold text-white mb-4">Display Settings</h3>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="sort_order" class="block text-sm font-medium text-zinc-400">Sort Order</label>
                                    <div class="mt-1">
                                        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $plan->sort_order) }}" class="block w-full bg-zinc-800 border-zinc-700 rounded-md text-white">
                                    </div>
                                    <p class="mt-1 text-xs text-zinc-500">Lower numbers appear first</p>
                                </div>
                                
                                <div class="flex items-center pt-6">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $plan->is_active) ? 'checked' : '' }} class="bg-zinc-800 border-zinc-700 rounded text-orange-500 focus:ring-orange-500">
                                    <label for="is_active" class="ml-2 block text-sm text-white">
                                        Plan is active
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Update Plan button - INSIDE the main form -->
                <div class="flex justify-end pt-6 border-t border-zinc-800">
                    <button type="submit" class="px-6 py-3 bg-orange-600 text-white font-medium rounded-lg hover:bg-orange-500 transition-colors">
                        Update Plan
                    </button>
                </div>
            </form>
            
            <!-- Delete form - SEPARATE from main form -->
            <div class="mt-4">
                <form action="{{ route('admin.subscriptions.destroy', $plan->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this plan? This cannot be undone.');" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white font-medium rounded-lg hover:bg-red-500 transition-colors">
                        Delete Plan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Handle array inputs
    function setupArrayInput(textareaId, containerName) {
        const textarea = document.getElementById(textareaId);
        const container = document.getElementById(containerName + '_container');
        
        function updateHiddenInputs() {
            // Clear existing hidden inputs
            container.innerHTML = '';
            
            // Create new hidden inputs
            const lines = textarea.value.split('\n').filter(line => line.trim() !== '');
            lines.forEach((line, index) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = containerName + '[]';
                input.value = line.trim();
                container.appendChild(input);
            });
        }
        
        textarea.addEventListener('input', updateHiddenInputs);
        updateHiddenInputs(); // Initialize on page load
    }
    
    // Handle server access toggle
    document.getElementById('all_servers_access').addEventListener('change', function() {
        const specificServersDiv = document.getElementById('specific_servers');
        if (this.checked) {
            specificServersDiv.classList.add('hidden');
        } else {
            specificServersDiv.classList.remove('hidden');
        }
    });
    
    // Initialize array inputs immediately (don't wait for DOMContentLoaded to ensure it runs)
    setupArrayInput('features_input', 'features');
    setupArrayInput('server_benefits_input', 'server_benefits');
    setupArrayInput('perks_input', 'perks');
    
    // Also run on DOMContentLoaded as a safety measure
    document.addEventListener('DOMContentLoaded', function() {
        setupArrayInput('features_input', 'features');
        setupArrayInput('server_benefits_input', 'server_benefits');
        setupArrayInput('perks_input', 'perks');
    });
    
    // Add a form submit handler to ensure arrays are processed
    document.querySelector('form').addEventListener('submit', function(e) {
        // Make sure all textareas are processed into hidden inputs
        setupArrayInput('features_input', 'features');
        setupArrayInput('server_benefits_input', 'server_benefits');
        setupArrayInput('perks_input', 'perks');
    });
</script>
@endsection