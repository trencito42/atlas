<div class="bg-zinc-900/50 border border-zinc-800 rounded-xl p-6" x-data="permissionManager({{ json_encode($group->permissions ?? []) }})">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <h3 class="text-xl font-bold text-white">Permission Management</h3>
        <div class="mt-4 sm:mt-0">
            <div class="relative">
                <input 
                    type="text" 
                    x-model="search"
                    placeholder="Search permissions..." 
                    class="w-full sm:w-60 bg-zinc-800 border border-zinc-700 text-white rounded-lg px-4 py-2 pr-10 focus:border-orange-500 focus:outline-none focus:ring-1 focus:ring-orange-500"
                >
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                    <i class="fas fa-search text-zinc-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Controls -->
    <div class="flex flex-wrap gap-3 mb-6">
        <button 
            type="button" 
            @click="toggleAll(true)"
            class="px-4 py-2 bg-orange-600/20 border border-orange-600/30 rounded-lg text-orange-400 text-sm hover:bg-orange-600/30 transition"
        >
            <i class="fas fa-check-square mr-2"></i>Select All
        </button>
        <button 
            type="button" 
            @click="toggleAll(false)"
            class="px-4 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-zinc-300 text-sm hover:bg-zinc-700 transition"
        >
            <i class="fas fa-square mr-2"></i>Deselect All
        </button>
        <button 
            type="button"
            @click="expandAll(true)"
            class="px-4 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-zinc-300 text-sm hover:bg-zinc-700 transition"
        >
            <i class="fas fa-chevron-down mr-2"></i>Expand All
        </button>
        <button 
            type="button"
            @click="expandAll(false)"
            class="px-4 py-2 bg-zinc-800 border border-zinc-700 rounded-lg text-zinc-300 text-sm hover:bg-zinc-700 transition"
        >
            <i class="fas fa-chevron-up mr-2"></i>Collapse All
        </button>
    </div>

    <!-- Permission Categories -->
    <div class="space-y-4">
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
        
        <!-- Permission Categories -->
        @foreach($permissions as $category => $perms)
            @if(empty($perms)) @continue @endif
            <div 
                class="permission-group" 
                :class="{'border-l-2 border-l-orange-500': allSelected('{{ $category }}')}"
                x-data="{ expanded: true }"
            >
                <div class="permission-group-header" @click="expanded = !expanded">
                    <h4 class="permission-group-title flex items-center">
                        <i :class="expanded ? 'fas fa-chevron-down' : 'fas fa-chevron-right'" class="mr-2 text-zinc-500"></i>
                        <span class="capitalize">{{ str_replace('_', ' ', $category) }}</span>
                        
                        <div class="ml-3 flex items-center">
                            <span 
                                class="px-1.5 py-0.5 text-xs rounded"
                                :class="allSelected('{{ $category }}') ? 'bg-orange-500/20 text-orange-300 border border-orange-500/30' : (anySelected('{{ $category }}') ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-zinc-700 text-zinc-400')"
                            >
                                <span x-text="countSelected('{{ $category }}')"></span>/<span>{{ count($perms) }}</span>
                            </span>
                        </div>
                    </h4>
                    
                    <div>
                        <button 
                            type="button" 
                            @click.stop="toggleCategory('{{ $category }}', !allSelected('{{ $category }}'))"
                            :class="allSelected('{{ $category }}') ? 'bg-orange-500/20 border-orange-500/30 text-orange-400' : 'bg-zinc-800 border-zinc-700 text-zinc-400'"
                            class="px-2 py-1 rounded border text-xs"
                        >
                            <i :class="allSelected('{{ $category }}') ? 'fas fa-check-square' : 'far fa-square'"></i>
                            <span x-text="allSelected('{{ $category }}') ? 'Deselect All' : 'Select All'"></span>
                        </button>
                    </div>
                </div>
                
                <div x-show="expanded" class="mt-3 space-y-1">
                    @foreach($perms as $perm)
                        <div 
                            class="permission-item"
                            x-show="showPermission('{{ $perm }}')"
                        >
                            <div class="permission-name">
                                <div class="font-medium text-zinc-200">{{ $perm }}</div>
                                @if(isset($descriptions[$perm]))
                                    <div class="text-xs text-zinc-500 mt-0.5">{{ $descriptions[$perm] }}</div>
                                @endif
                            </div>
                            
                            <div 
                                @click="togglePermission('{{ $perm }}')" 
                                class="permission-toggle" 
                                :aria-checked="isSelected('{{ $perm }}')"
                                role="checkbox"
                                tabindex="0"
                            >
                                <span class="permission-toggle-dot"></span>
                            </div>
                        </div>
                    @endforeach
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
    };
}
</script>
@endpush