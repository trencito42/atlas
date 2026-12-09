@extends('admin.layouts.app')

@section('title', 'Create Forum - Admin Panel - ' . config('product.community.name'))
@section('description', 'Create a new forum or category in the ' . config('product.community.name') . ' admin panel.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-6 lg:mb-8">
            <div class="flex items-center text-sm text-zinc-400 mb-4">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">dashboard</span>Admin
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <a href="{{ route('admin.forums.index') }}" class="hover:text-orange-400 transition-colors">
                    <span class="material-icons align-text-bottom mr-1">forum</span>Forums
                </a>
                <span class="material-icons mx-2 text-zinc-600 text-sm">chevron_right</span>
                <span class="text-white">Create</span>
            </div>
            <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                <span class="material-icons text-orange-500 mr-3">add_circle</span>
                Create Forum
            </h1>
            <p class="text-zinc-400 text-sm lg:text-base">Create a new forum category or sub-forum for discussions</p>
        </div>

        @if($errors->any())
            <div class="mb-6 bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg">
                    <div class="flex items-center mb-2">
                        <span class="material-icons mr-2 text-orange-400">error</span>
                        <span class="font-medium text-orange-400">Please fix the following errors:</span>
                    </div>
                    <ul class="list-disc list-inside text-sm space-y-1 text-orange-400">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                </ul>
            </div>
        @endif

        <!-- Create Forum Form -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
            <form method="POST" action="{{ route('admin.forums.store') }}" class="space-y-6 p-6">
                @csrf

                <!-- Forum Type Selection -->
                <div>
                    <label class="block text-sm font-medium text-zinc-300 mb-3">Forum Type</label>
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4" x-data="{ type: 'category' }">
                        <!-- Category Option -->
                        <label class="relative">
                            <input type="radio" name="forum_type" value="category" x-model="type" class="sr-only">
                            <div class="border-2 border-zinc-700 rounded-lg p-4 cursor-pointer transition-all"
                                 :class="type === 'category' ? 'border-blue-500 bg-blue-500/10' : 'border-zinc-700 hover:border-zinc-600'">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-folder text-blue-400"></i>
                                    </div>
                                    <div>
                                        <div class="font-medium text-white">Category</div>
                                        <div class="text-xs text-zinc-400">Top-level</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                        
                        <!-- Forum Option -->
                        <label class="relative">
                            <input type="radio" name="forum_type" value="forum" x-model="type" class="sr-only">
                            <div class="border-2 border-zinc-700 rounded-lg p-4 cursor-pointer transition-all"
                                 :class="type === 'forum' ? 'border-green-500 bg-green-500/10' : 'border-zinc-700 hover:border-zinc-600'">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-comments text-green-400"></i>
                                    </div>
                                    <div>
                                        <div class="font-medium text-white">Forum</div>
                                        <div class="text-xs text-zinc-400">Mid-level</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                        
                        <!-- Subforum Option -->
                        <label class="relative">
                            <input type="radio" name="forum_type" value="subforum" x-model="type" class="sr-only">
                            <div class="border-2 border-zinc-700 rounded-lg p-4 cursor-pointer transition-all"
                                 :class="type === 'subforum' ? 'border-amber-500 bg-amber-500/10' : 'border-zinc-700 hover:border-zinc-600'">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-amber-500/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-comment-alt text-amber-400"></i>
                                    </div>
                                    <div>
                                        <div class="font-medium text-white">Subforum</div>
                                        <div class="text-xs text-zinc-400">Lowest-level</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                        
                        <!-- Server Forum Option -->
                        <label class="relative">
                            <input type="radio" name="forum_type" value="server" x-model="type" class="sr-only">
                            <div class="border-2 border-zinc-700 rounded-lg p-4 cursor-pointer transition-all"
                                 :class="type === 'server' ? 'border-purple-500 bg-purple-500/10' : 'border-zinc-700 hover:border-zinc-600'">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-server text-purple-400"></i>
                                    </div>
                                    <div>
                                        <div class="font-medium text-white">Server Forum</div>
                                        <div class="text-xs text-zinc-400">Server-specific</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Forum Name -->
                <div>
                    <label for="name" class="block text-sm font-medium text-zinc-300 mb-2">
                        Forum Name <span class="text-orange-400">*</span>
                    </label>
                    <input type="text" 
                           name="name" 
                           id="name" 
                           value="{{ old('name') }}"
                           class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors"
                           placeholder="Enter forum name..."
                           required>
                    <p class="mt-1 text-xs text-zinc-500">Choose a clear, descriptive name for your forum</p>
                </div>

                <!-- Forum Description -->
                <div>
                    <label for="description" class="block text-sm font-medium text-zinc-300 mb-2">
                        Description
                    </label>
                    <x-bbcode.toolbar :for="'description'" />
                    <textarea name="description"
                              id="description"
                              rows="6"
                              class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors"
                              placeholder="Describe what this forum is for...">{{ old('description') }}</textarea>
                    <p class="mt-1 text-xs text-zinc-500">Supports BBCode (bold, italics, lists, links, images, quotes)</p>

                    <!-- Live Preview -->
                    <div class="mt-4 bg-zinc-800 border border-zinc-700 rounded-lg p-4">
                        <div class="text-zinc-400 mb-2 font-semibold flex items-center"><i class="fas fa-eye mr-2"></i>Live Preview</div>
                        <div id="forum-desc-preview" class="prose prose-invert max-w-none text-zinc-200"></div>
                    </div>
                </div>

                <!-- Forum Icon -->
                <div class="space-y-4">
                    <!-- Icon Type Selection -->
                    <div>
                        <label class="block text-sm font-medium text-zinc-300 mb-3">Icon Type</label>
                        <div class="grid grid-cols-2 gap-4" x-data="{ iconType: 'material' }">
                            <label class="relative">
                                <input type="radio" name="icon_type" value="material" x-model="iconType" class="sr-only">
                                <div class="border-2 border-zinc-700 rounded-lg p-3 cursor-pointer transition-all"
                                     :class="iconType === 'material' ? 'border-orange-500 bg-orange-500/10' : 'border-zinc-700 hover:border-zinc-600'">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-orange-500/20 rounded-lg flex items-center justify-center">
                                            <span class="material-icons text-orange-400 text-sm">widgets</span>
                                        </div>
                                        <div>
                                            <div class="font-medium text-white">Material Icons</div>
                                            <div class="text-xs text-zinc-400">Google Material Design</div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                            
                            <label class="relative">
                                <input type="radio" name="icon_type" value="fontawesome" x-model="iconType" class="sr-only">
                                <div class="border-2 border-zinc-700 rounded-lg p-3 cursor-pointer transition-all"
                                     :class="iconType === 'fontawesome' ? 'border-blue-500 bg-blue-500/10' : 'border-zinc-700 hover:border-zinc-600'">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-blue-500/20 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-font-awesome-flag text-blue-400 text-sm"></i>
                                        </div>
                                        <div>
                                            <div class="font-medium text-white">FontAwesome</div>
                                            <div class="text-xs text-zinc-400">Classic icon library</div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Icon Input -->
                    <div>
                        <label for="icon" class="block text-sm font-medium text-zinc-300 mb-2">
                            <span x-show="iconType === 'material'">Icon Name (Material)</span>
                            <span x-show="iconType === 'fontawesome'">Icon Class (FontAwesome)</span>
                        </label>
                        <input type="text"
                               name="icon"
                               id="icon"
                               value="{{ old('icon') }}"
                               class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white placeholder-zinc-400 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors"
                               :placeholder="iconType === 'material' ? 'forum' : 'fas fa-comments'"
                               x-ref="iconInput">
                        <div x-show="iconType === 'material'">
                            <p class="mt-1 text-xs text-zinc-500">Material icon name (e.g., forum, gamepad, dns, folder)</p>
                        </div>
                        <div x-show="iconType === 'fontawesome'">
                            <p class="mt-1 text-xs text-zinc-500">FontAwesome icon class (e.g., fas fa-gamepad, fas fa-server, fas fa-comments)</p>
                        </div>
                        <div class="mt-2 flex items-center gap-3 text-sm text-zinc-400">
                            <span>Preview:</span>
                            <div class="flex items-center gap-2 p-2 bg-zinc-800 rounded-lg">
                                <span x-show="iconType === 'material'" class="material-icons text-orange-400" x-ref="materialPreview">forum</span>
                                <i x-show="iconType === 'fontawesome'" class="fas fa-comments text-orange-400" x-ref="fontawesomePreview"></i>
                                <span class="text-xs text-zinc-500" x-text="iconType === 'material' ? 'Material Icons' : 'FontAwesome'"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Icon Browser/Picker -->
                    <div class="bg-zinc-800/50 border border-zinc-700 rounded-lg p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-medium text-white">Popular Icons</h4>
                            <span class="text-xs text-zinc-500" x-text="iconType === 'material' ? 'Material Icons' : 'FontAwesome'"></span>
                        </div>
                        
                        <!-- Material Icons -->
                        <div x-show="iconType === 'material'" class="grid grid-cols-8 gap-2">
                            <button type="button" @click="$refs.iconInput.value = 'forum'; $refs.materialPreview.textContent = 'forum'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">forum</span>
                                <div class="text-xs text-zinc-400 mt-1">forum</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'gamepad'; $refs.materialPreview.textContent = 'gamepad'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">gamepad</span>
                                <div class="text-xs text-zinc-400 mt-1">gamepad</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'dns'; $refs.materialPreview.textContent = 'dns'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">dns</span>
                                <div class="text-xs text-zinc-400 mt-1">dns</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'folder'; $refs.materialPreview.textContent = 'folder'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">folder</span>
                                <div class="text-xs text-zinc-400 mt-1">folder</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'sports_esports'; $refs.materialPreview.textContent = 'sports_esports'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">sports_esports</span>
                                <div class="text-xs text-zinc-400 mt-1">esports</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'groups'; $refs.materialPreview.textContent = 'groups'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">groups</span>
                                <div class="text-xs text-zinc-400 mt-1">groups</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'chat'; $refs.materialPreview.textContent = 'chat'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">chat</span>
                                <div class="text-xs text-zinc-400 mt-1">chat</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'announcement'; $refs.materialPreview.textContent = 'announcement'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <span class="material-icons text-orange-400 text-lg">announcement</span>
                                <div class="text-xs text-zinc-400 mt-1">news</div>
                            </button>
                        </div>

                        <!-- FontAwesome Icons -->
                        <div x-show="iconType === 'fontawesome'" class="grid grid-cols-8 gap-2">
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-comments'; $refs.fontawesomePreview.className = 'fas fa-comments text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-comments text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">comments</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-gamepad'; $refs.fontawesomePreview.className = 'fas fa-gamepad text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-gamepad text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">gamepad</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-server'; $refs.fontawesomePreview.className = 'fas fa-server text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-server text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">server</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-folder'; $refs.fontawesomePreview.className = 'fas fa-folder text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-folder text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">folder</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-trophy'; $refs.fontawesomePreview.className = 'fas fa-trophy text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-trophy text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">trophy</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-users'; $refs.fontawesomePreview.className = 'fas fa-users text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-users text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">users</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-bullhorn'; $refs.fontawesomePreview.className = 'fas fa-bullhorn text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-bullhorn text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">news</div>
                            </button>
                            <button type="button" @click="$refs.iconInput.value = 'fas fa-cog'; $refs.fontawesomePreview.className = 'fas fa-cog text-orange-400'" 
                                    class="p-2 bg-zinc-700 hover:bg-zinc-600 rounded-lg text-center transition-colors">
                                <i class="fas fa-cog text-orange-400 text-lg"></i>
                                <div class="text-xs text-zinc-400 mt-1">settings</div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Parent Category Selection (for forums) -->
                <div x-show="type === 'forum'" x-transition>
                    <label for="forum_parent_id" class="block text-sm font-medium text-zinc-300 mb-2">
                        Parent Category <span class="text-orange-400">*</span>
                    </label>
                    <select id="forum_parent_id"
                            class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors"
                            onchange="document.querySelector('input[name=\'parent_id\']').value = this.value;">
                        <option value="">Select a parent category...</option>
                        
                        @foreach($parentForums as $parentForum)
                            @if(is_null($parentForum->parent_id))
                                {{-- Only show categories (top level) for forums --}}
                                <option value="{{ $parentForum->id }}" {{ old('parent_id') == $parentForum->id ? 'selected' : '' }} class="font-bold text-blue-400">
                                    📁 {{ $parentForum->name }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-zinc-500">Choose which category this forum belongs to</p>
                </div>
                
                <!-- Parent Forum Selection (for subforums) -->
                <div x-show="type === 'subforum'" x-transition>
                    <label for="subforum_parent_id" class="block text-sm font-medium text-zinc-300 mb-2">
                        Parent Forum <span class="text-orange-400">*</span>
                    </label>
                    <select id="subforum_parent_id"
                            class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors"
                            onchange="document.querySelector('input[name=\'parent_id\']').value = this.value;">
                        <option value="">Select a parent forum...</option>
                        
                        @foreach($parentForums as $parentForum)
                            @if(!is_null($parentForum->parent_id) && is_null($parentForum->parent->parent_id))
                                {{-- Only show forums (mid level) for subforums --}}
                                <option value="{{ $parentForum->id }}" {{ old('parent_id') == $parentForum->id ? 'selected' : '' }} class="text-green-300">
                                    � {{ $parentForum->name }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-zinc-500">Choose which forum this subforum belongs to</p>
                </div>

                <!-- Server Selection (for server forums) -->
                <div x-show="type === 'server'" x-transition>
                    <label for="server_id" class="block text-sm font-medium text-zinc-300 mb-2">
                        Server <span class="text-orange-400">*</span>
                    </label>
                    <select name="server_id" 
                            id="server_id"
                            class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors">
                        <option value="">Select a server...</option>
                        @foreach($servers as $server)
                            <option value="{{ $server->id }}" {{ old('server_id') == $server->id ? 'selected' : '' }}>
                                {{ $server->name }} ({{ strtoupper($server->game_type) }})
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-zinc-500">Choose which server this forum is for</p>
                </div>

                <!-- Parent Server Forum Selection (optional for server sub-forums) -->
                <div x-show="type === 'server'" x-transition>
                    <label for="parent_server_id" class="block text-sm font-medium text-zinc-300 mb-2">
                        Parent Server Forum <span class="text-zinc-500">(Optional)</span>
                    </label>
                    <select id="parent_server_id"
                            class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-lg text-white focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-colors"
                            onchange="document.querySelector('input[name=\'parent_id\']').value = this.value;">
                        <option value="">No parent (top-level server forum)</option>
                        
                        @foreach($servers as $server)
                            @if(isset($serverParentForums[$server->id]) && $serverParentForums[$server->id]->count() > 0)
                                <optgroup label="{{ $server->name }} ({{ strtoupper($server->game_type) }})" data-server-id="{{ $server->id }}">
                                    @foreach($serverParentForums[$server->id] as $serverForum)
                                        <option value="{{ $serverForum->id }}" 
                                                {{ old('parent_id') == $serverForum->id ? 'selected' : '' }}
                                                data-server-id="{{ $server->id }}">
                                            🌐 {{ $serverForum->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-zinc-500">Optionally choose a parent server forum to create a sub-forum</p>
                    
                    <!-- Hidden field to store the actual parent_id value -->
                    <input type="hidden" name="parent_id" value="{{ old('parent_id') }}">
                </div>

                <!-- Form Actions -->
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 pt-4 border-t border-zinc-800">
                    <a href="{{ route('admin.forums.index') }}" 
                       class="inline-flex items-center justify-center px-6 py-3 bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 text-white rounded-lg font-medium transition-colors touch-manipulation">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Forums
                    </a>
                    
                    <button type="submit" 
                            class="inline-flex items-center justify-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                        <span class="material-icons mr-2">add</span> Create Forum
                    </button>
                </div>
            </form>
        </div>

        <!-- Forum Types Info -->
        <div class="mt-8 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                <span class="material-icons text-blue-400 mr-2">info</span>
                Forum Types Explained
            </h3>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-sm">
                <div>
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-blue-400 mr-2">folder</span>
                        <span class="font-medium text-white">Category</span>
                    </div>
                    <p class="text-zinc-400">Creates a top-level category that can contain multiple forums. Use for organizing related discussion areas.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-green-400 mr-2">forum</span>
                        <span class="font-medium text-white">Forum</span>
                    </div>
                    <p class="text-zinc-400">Creates a sub-forum under a category or another forum where users can create topics and posts. Requires a parent.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-purple-400 mr-2">dns</span>
                        <span class="font-medium text-white">Server Forum</span>
                    </div>
                    <p class="text-zinc-400">Creates a forum dedicated to a specific game server. Perfect for server-specific discussions and support.</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Hide parent/server fields based on forum type selection
    document.addEventListener('DOMContentLoaded', function() {
        const typeRadios = document.querySelectorAll('input[name="forum_type"]');
        const parentField = document.getElementById('parent_id');
        const serverField = document.getElementById('server_id');
        const parentServerField = document.getElementById('parent_server_id');
        const hiddenParentInput = document.querySelector('input[type="hidden"][name="parent_id"]');
        
        // Initialize hidden parent_id from the currently selected dropdown
        const forumType = document.querySelector('input[name="forum_type"]:checked')?.value;
        if (forumType === 'forum' && parentField && parentField.value) {
            hiddenParentInput.value = parentField.value;
        } else if (forumType === 'server' && parentServerField && parentServerField.value) {
            hiddenParentInput.value = parentServerField.value;
        }
        
        function updateFields() {
            const selectedType = document.querySelector('input[name="forum_type"]:checked')?.value;
            
            // Clear values and adjust requirements when switching types
            if (selectedType === 'category') {
                // Categories: no parent, no server
                parentField.value = '';
                serverField.value = '';
                if (parentServerField) parentServerField.value = '';
                
                parentField.removeAttribute('required');
                serverField.removeAttribute('required');
                if (parentServerField) parentServerField.removeAttribute('required');
                
            } else if (selectedType === 'forum') {
                // Forums: require parent, no server
                serverField.value = '';
                if (parentServerField) parentServerField.value = '';
                
                serverField.removeAttribute('required');
                if (parentServerField) parentServerField.removeAttribute('required');
                parentField.setAttribute('required', 'required');
                
            } else if (selectedType === 'server') {
                // Server forums: require server, parent is optional
                parentField.value = '';
                if (parentServerField) parentServerField.value = '';
                
                parentField.removeAttribute('required');
                serverField.setAttribute('required', 'required');
            }
        }
        
        typeRadios.forEach(radio => {
            radio.addEventListener('change', updateFields);
        });
        
        // Server change event for parent server forums
        if (serverField) {
            serverField.addEventListener('change', function(event) {
                if (document.querySelector('input[name="forum_type"]:checked')?.value === 'server') {
                    const serverId = event.target.value;
                    const parentServerSelect = document.getElementById('parent_server_id');
                    
                    if (parentServerSelect) {
                        // Hide all optgroups first
                        const optgroups = parentServerSelect.querySelectorAll('optgroup');
                        optgroups.forEach(group => {
                            group.style.display = 'none';
                        });
                        
                        // Show only the optgroup for the selected server
                        if (serverId) {
                            const selectedGroup = parentServerSelect.querySelector(`optgroup[data-server-id='${serverId}']`);
                            if (selectedGroup) {
                                selectedGroup.style.display = '';
                            }
                            
                            // Reset selection if current selection is for a different server
                            const currentOption = parentServerSelect.options[parentServerSelect.selectedIndex];
                            if (currentOption && currentOption.getAttribute('data-server-id') !== serverId) {
                                parentServerSelect.value = '';
                                document.querySelector('input[name="parent_id"]').value = '';
                            }
                        }
                    }
                }
            });
        }
        
        // Handle the parent ID selection to ensure the correct value is set
        const parentSelect = document.getElementById('parent_id');
        const parentServerSelect = document.getElementById('parent_server_id');
        const hiddenParentInput = document.querySelector('input[type="hidden"][name="parent_id"]');
        
        // Update the hidden input when regular parent changes
        if (parentSelect) {
            parentSelect.addEventListener('change', function() {
                hiddenParentInput.value = this.value;
            });
        }
        
        // Update the hidden input when server parent changes
        if (parentServerSelect) {
            parentServerSelect.addEventListener('change', function() {
                hiddenParentInput.value = this.value;
            });
        }
        
        // Initial setup
        updateFields();

        // Icon preview
        const iconInput = document.getElementById('icon');
        
        // Setup icon preview listeners using Alpine.js reactive data
        document.addEventListener('alpine:init', () => {
            Alpine.store('iconPreview', {
                updatePreview() {
                    const iconType = document.querySelector('input[name="icon_type"]:checked').value;
                    const iconValue = iconInput.value || (iconType === 'material' ? 'forum' : 'fas fa-comments');
                    
                    const materialPreview = document.querySelector('[x-ref="materialPreview"]');
                    const fontAwesomePreview = document.querySelector('[x-ref="fontawesomePreview"]');
                    
                    if (iconType === 'material' && materialPreview) {
                        materialPreview.textContent = iconValue;
                    } else if (iconType === 'fontawesome' && fontAwesomePreview) {
                        fontAwesomePreview.className = iconValue + ' text-orange-400';
                    }
                }
            });
        });
        
        // Listen for icon input changes
        iconInput.addEventListener('input', function() {
            if (window.Alpine && window.Alpine.store('iconPreview')) {
                window.Alpine.store('iconPreview').updatePreview();
            }
        });
        
        // Listen for icon type changes
        document.querySelectorAll('input[name="icon_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (window.Alpine && window.Alpine.store('iconPreview')) {
                    window.Alpine.store('iconPreview').updatePreview();
                }
            });
        });

        // BBCode Description Live Preview
        const desc = document.getElementById('description');
        const descPreview = document.getElementById('forum-desc-preview');
        let bbTimeout;
        async function updatePreview(){
            if(!desc || !descPreview) return;
            try {
                const res = await fetch("{{ route('bbcode.preview') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')
                    },
                    body: JSON.stringify({ content: desc.value })
                });
                if (res.ok) { const data = await res.json(); descPreview.innerHTML = data.html || ''; }
            } catch(e) { /* ignore */ }
        }
        if (desc && descPreview){
            desc.addEventListener('input', ()=>{ clearTimeout(bbTimeout); bbTimeout = setTimeout(updatePreview, 250); });
            updatePreview();
        }
    });
</script>
@endpush
@endsection