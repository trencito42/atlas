@props(['group'])

<style>
.permission-card {
    transition: all 0.2s ease;
}
.permission-card:hover {
    transform: translateY(-1px);
}
</style>

<div class="space-y-6" x-data="permissionManager({{ json_encode($group->permissions ?? []) }})">
    <!-- Permission Manager Header -->
    <div class="bg-gradient-to-r from-zinc-900/80 to-zinc-800/60 border border-zinc-700/50 rounded-2xl p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h3 class="text-2xl font-bold text-white mb-2 flex items-center">
                    <i class="material-icons mr-3 text-orange-400">security</i>
                    Permission Management
                </h3>
                <p class="text-zinc-400">Manage what this group can and cannot do on the platform.</p>
            </div>
            <div class="flex items-center gap-3">
                <!-- Search -->
                <div class="relative">
                    <input 
                        type="text" 
                        x-model="search"
                        placeholder="Search permissions..." 
                        class="w-full lg:w-60 bg-zinc-800/50 border border-zinc-600 text-white rounded-xl px-4 py-3 pr-12 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20 transition-all"
                    >
                    <i class="material-icons absolute right-4 top-1/2 -translate-y-1/2 text-zinc-500 !text-lg">search</i>
                </div>
                <!-- Quick Actions -->
                <button 
                    type="button" 
                    @click="toggleAll(true)"
                    class="px-4 py-3 bg-orange-600/20 border border-orange-500/30 rounded-xl text-orange-400 text-sm font-medium hover:bg-orange-600/30 transition-all flex items-center whitespace-nowrap"
                >
                    <i class="material-icons mr-2 !text-sm">check_box</i>Select All
                </button>
                <button 
                    type="button" 
                    @click="toggleAll(false)"
                    class="px-4 py-3 bg-red-600/20 border border-red-500/30 rounded-xl text-red-400 text-sm font-medium hover:bg-red-600/30 transition-all flex items-center whitespace-nowrap"
                >
                    <i class="material-icons mr-2 !text-sm">clear</i>Clear All
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Action Buttons -->
    <div class="flex items-center gap-3 mb-6">
        <button 
            type="button"
            @click="deselectAll()"
            class="px-4 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-zinc-300 text-sm hover:bg-zinc-700 transition"
        >
            <i class="material-icons mr-2 !text-sm">clear</i>Deselect All
        </button>
        <button 
            type="button"
            @click="expandAll(true)"
            class="px-4 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-zinc-300 text-sm hover:bg-zinc-700 transition"
        >
            <i class="material-icons mr-2 !text-sm">expand_more</i>Expand All
        </button>
        <button 
            type="button"
            @click="expandAll(false)"
            class="px-4 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-zinc-300 text-sm hover:bg-zinc-700 transition"
        >
            <i class="material-icons mr-2 !text-sm">chevron_right</i>Collapse All
        </button>
    </div>

    <!-- Permission Categories -->
    <div class="grid gap-6">
        @php
            $permissions = config('permissions');
            $descriptions = config('permission-descriptions');
            $hierarchy = $permissions['hierarchy'] ?? [];
            unset($permissions['hierarchy']);
        @endphp

        <!-- Required fields for form submission -->
        <template x-for="perm in selectedPermissions">
            <input type="hidden" :name="'permissions[]'" :value="perm">
        </template>
        
        <!-- Permission Categories Grid -->
        @foreach($permissions as $category => $perms)
            @if(empty($perms)) @continue @endif
            <div 
                class="bg-zinc-900/30 border border-zinc-800/50 rounded-2xl overflow-hidden" 
                x-data="{ expanded: true }"
            >
                <!-- Category Header -->
                <div 
                    class="p-6 cursor-pointer hover:bg-zinc-800/30 transition-all duration-200"
                    @click="expanded = !expanded"
                    :class="allSelected('{{ $category }}') ? 'bg-orange-500/5 border-b border-orange-500/20' : 'border-b border-zinc-800'"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="flex items-center">
                                <i 
                                    :class="expanded ? 'rotate-90' : 'rotate-0'" 
                                    class="material-icons text-zinc-500 transition-transform duration-200 !text-lg mr-3"
                                >chevron_right</i>
                                
                                <!-- Category Icon -->
                                <div 
                                    class="w-10 h-10 rounded-xl flex items-center justify-center mr-4"
                                    :class="allSelected('{{ $category }}') ? 'bg-orange-500/20' : 'bg-zinc-800'"
                                >
                                    <i 
                                        class="material-icons !text-lg"
                                        :class="allSelected('{{ $category }}') ? 'text-orange-400' : 'text-zinc-500'"
                                    >
                                        @switch($category)
                                            @case('forum') security @break
                                            @case('chat') chat @break
                                            @case('user') person @break
                                            @case('admin') admin_panel_settings @break
                                            @case('cosmetics') style @break
                                            @default settings
                                        @endswitch
                                    </i>
                                </div>
                            </div>
                            
                            <div>
                                <h4 class="text-lg font-semibold text-white capitalize">
                                    {{ str_replace('_', ' ', $category) }} Permissions
                                </h4>
                                <p class="text-sm text-zinc-400 mt-1">
                                    <span x-text="countSelected('{{ $category }}')"></span> of {{ count($perms) }} permissions selected
                                </p>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-3">
                            <!-- Status Badge -->
                            <div 
                                class="px-3 py-1.5 rounded-lg text-xs font-medium"
                                :class="allSelected('{{ $category }}') 
                                    ? 'bg-orange-500/20 text-orange-300 border border-orange-500/30' 
                                    : (anySelected('{{ $category }}') 
                                        ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' 
                                        : 'bg-zinc-700/50 text-zinc-400 border border-zinc-700')"
                            >
                                <span x-text="allSelected('{{ $category }}') ? 'All Selected' : (anySelected('{{ $category }}') ? 'Partial' : 'None Selected')"></span>
                            </div>
                            
                            <!-- Toggle All Button -->
                            <button 
                                type="button" 
                                @click.stop="toggleCategory('{{ $category }}', !allSelected('{{ $category }}'))"
                                class="px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200"
                                :class="allSelected('{{ $category }}') 
                                    ? 'bg-red-500/20 border border-red-500/30 text-red-400 hover:bg-red-500/30' 
                                    : 'bg-orange-500/20 border border-orange-500/30 text-orange-400 hover:bg-orange-500/30'"
                            >
                                <i 
                                    class="material-icons mr-1 !text-sm"
                                    x-text="allSelected('{{ $category }}') ? 'remove_circle' : 'add_circle'"
                                ></i>
                                <span x-text="allSelected('{{ $category }}') ? 'Remove All' : 'Add All'"></span>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Category Content -->
                <div x-show="expanded" x-transition class="p-6 pt-0">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($perms as $perm)
                            <div 
                                class="permission-card group"
                                x-show="showPermission('{{ $perm }}')"
                                :class="isSelected('{{ $perm }}') ? 'bg-orange-500/10 border-orange-500/30 shadow-[0_0_0_1px_rgba(16,185,129,0.1)]' : 'bg-zinc-800/30 border-zinc-700 hover:bg-zinc-800/50'"
                            >
                                <label class="flex items-center cursor-pointer p-4 rounded-xl border transition-all duration-200 h-full">
                                    <div class="flex items-start space-x-3 w-full">
                                        <!-- Checkbox -->
                                        <div class="flex-shrink-0 mt-0.5">
                                            <input 
                                                type="checkbox" 
                                                :checked="isSelected('{{ $perm }}')"
                                                @change="togglePermission('{{ $perm }}')"
                                                class="w-4 h-4 text-orange-500 bg-zinc-800 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2"
                                            >
                                        </div>
                                        
                                        <!-- Permission Info -->
                                        <div class="flex-1 min-w-0">
                                            <div class="text-sm font-medium text-white group-hover:text-orange-300 transition-colors">
                                                {{ ucwords(str_replace('-', ' ', $perm)) }}
                                            </div>
                                            @if(isset($descriptions[$perm]))
                                                <div class="text-xs text-zinc-500 mt-1 leading-relaxed">
                                                    {{ $descriptions[$perm] }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
function permissionManager(initialPerms) {
    return {
        search: '',
        expanded: {},
        selectedPermissions: initialPerms || [],
        
        init() {
            // Ensure selectedPermissions is an array
            if (!Array.isArray(this.selectedPermissions)) {
                this.selectedPermissions = [];
            }
        },
        
        isSelected(permission) {
            return this.selectedPermissions.includes(permission);
        },
        
        togglePermission(permission) {
            const index = this.selectedPermissions.indexOf(permission);
            if (index === -1) {
                this.selectedPermissions.push(permission);
            } else {
                this.selectedPermissions.splice(index, 1);
            }
        },
        
        toggleCategory(category, state) {
            const perms = @json($permissions);
            const categoryPerms = perms[category] || [];
            
            if (state) {
                // Add all permissions from this category that aren't already selected
                categoryPerms.forEach(perm => {
                    if (!this.selectedPermissions.includes(perm)) {
                        this.selectedPermissions.push(perm);
                    }
                });
            } else {
                // Remove all permissions from this category
                this.selectedPermissions = this.selectedPermissions.filter(
                    perm => !categoryPerms.includes(perm)
                );
            }
        },
        
        toggleAll(state) {
            const allPerms = [];
            const perms = @json($permissions);
            
            // Collect all permissions
            Object.keys(perms).forEach(category => {
                if (category !== 'hierarchy') {
                    perms[category].forEach(perm => {
                        allPerms.push(perm);
                    });
                }
            });
            
            if (state) {
                // Add all permissions
                this.selectedPermissions = [...new Set([...this.selectedPermissions, ...allPerms])];
            } else {
                // Remove all permissions
                this.selectedPermissions = [];
            }
        },
        
        deselectAll() {
            this.selectedPermissions = [];
        },
        
        expandAll(state) {
            const perms = @json($permissions);
            Object.keys(perms).forEach(category => {
                if (category !== 'hierarchy') {
                    this.expanded[category] = state;
                }
            });
        },
        
        countSelected(category) {
            const perms = @json($permissions);
            const categoryPerms = perms[category] || [];
            return categoryPerms.filter(perm => this.selectedPermissions.includes(perm)).length;
        },
        
        allSelected(category) {
            const perms = @json($permissions);
            const categoryPerms = perms[category] || [];
            return categoryPerms.length > 0 && categoryPerms.every(perm => this.selectedPermissions.includes(perm));
        },
        
        anySelected(category) {
            const perms = @json($permissions);
            const categoryPerms = perms[category] || [];
            return categoryPerms.some(perm => this.selectedPermissions.includes(perm));
        },
        
        showPermission(permission) {
            if (!this.search) return true;
            return permission.toLowerCase().includes(this.search.toLowerCase());
        }
    }
}
</script>
@endpush