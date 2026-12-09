@extends('admin.layouts.app')

@section('title', 'Edit Group: ' . $group->name . ' - Admin Panel - ' . config('product.community.name'))

@section('content')
  
<div class="min-h-screen bg-zinc-950">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white mb-2">Edit Group</h1>
        <div class="flex items-center gap-2 text-sm text-zinc-400">
          <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">Admin Panel</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <a href="{{ route('admin.groups.index') }}" class="hover:text-orange-400 transition-colors">Groups</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <span class="text-white">{{ $group->name }}</span>
        </div>
      </div>
      <a href="{{ route('admin.groups.index') }}" 
         class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded-xl font-medium transition-all duration-200 border border-zinc-700">
        <i class="fas fa-arrow-left mr-2"></i>Back to Groups
      </a>
    </div>

    <!-- Status Messages -->
    @if(session('status'))
      <div class="mb-6 p-4 bg-orange-500/20 border border-orange-500/30 text-orange-300 rounded-xl">
        <div class="flex items-center">
          <i class="fas fa-check-circle mr-2"></i>
          {{ session('status') }}
        </div>
      </div>
    @endif
    @if($errors->any())
      <div class="mb-6 p-4 bg-red-500/20 border border-red-500/30 text-red-300 rounded-xl">
        <div class="flex items-center">
          <i class="fas fa-exclamation-circle mr-2"></i>
          {{ $errors->first() }}
        </div>
      </div>
    @endif

    <!-- Group Settings Form -->
    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8 mb-8">
      <h2 class="text-2xl font-bold text-white mb-6">Group Settings</h2>
      
      <form action="{{ route('admin.groups.update', $group) }}" method="POST" class="space-y-6">
        @csrf @method('PUT')
        
        <!-- Basic Information -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Group Name</label>
            <input name="name" value="{{ old('name', $group->name) }}" 
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                   placeholder="Enter group name" />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Group Color</label>
            <div class="flex items-center gap-3">
              <input type="color" id="color_picker" value="{{ old('color', $group->color) }}" 
                     class="w-12 h-12 rounded-lg border border-zinc-700 bg-zinc-800 cursor-pointer"/>
              <input type="text" id="color_text" name="color" value="{{ old('color', $group->color) }}" 
                     class="flex-1 px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors"
                     placeholder="#000000"/>
            </div>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Priority</label>
            <input type="number" name="priority" min="0" max="1000" value="{{ old('priority', $group->priority) }}" 
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                   placeholder="0" />
            <p class="text-xs text-zinc-500 mt-1">Higher priority groups take precedence</p>
          </div>
        </div>

        <!-- Custom CSS Styling Section -->
        <div class="border border-zinc-700 rounded-xl p-6 bg-zinc-800/30" x-data="{ useCustomCSS: {{ old('use_custom_css', $group->use_custom_css) ? 'true' : 'false' }} }">
          <div class="flex items-center gap-3 mb-4">
            <input type="checkbox" id="use_custom_css" name="use_custom_css" value="1" 
                   x-model="useCustomCSS" @checked(old('use_custom_css', $group->use_custom_css))
                   class="w-4 h-4 text-orange-600 bg-zinc-800 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2" />
            <label for="use_custom_css" class="text-sm font-medium text-zinc-300">Use Custom CSS Styling</label>
            <span class="text-xs text-zinc-500">(instead of simple color)</span>
          </div>
          
          <div x-show="useCustomCSS" x-transition class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-zinc-300 mb-2">CSS Prefix</label>
              <textarea name="css_prefix" rows="4" 
                        placeholder='&lt;span style="color: #E474CD; font-weight: 700!important; text-shadow: 0 0 1em #E474CD!important; background-image: url(https://i.imgur.com/Xe4sLdT.gif); background-repeat: repeat;"&gt;&lt;i aria-hidden="true"&gt;&lt;/i&gt;' 
                        class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors text-sm font-mono resize-none">{{ old('css_prefix', $group->css_prefix) }}</textarea>
              <p class="text-xs text-zinc-500 mt-1">HTML/CSS that will be placed BEFORE the username</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-zinc-300 mb-2">CSS Suffix</label>
              <textarea name="css_suffix" rows="2" 
                        placeholder="&lt;/span&gt;" 
                        class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors text-sm font-mono resize-none">{{ old('css_suffix', $group->css_suffix) }}</textarea>
              <p class="text-xs text-zinc-500 mt-1">HTML/CSS that will be placed AFTER the username</p>
            </div>
            <div class="bg-yellow-900/20 border border-yellow-600/30 rounded-lg p-4">
              <div class="flex items-start gap-2">
                <i class="fas fa-exclamation-triangle text-yellow-400 text-sm mt-0.5"></i>
                <div class="text-xs text-yellow-200">
                  <strong>Security Notice:</strong> Custom CSS will be rendered as-is in HTML. Only use trusted CSS/HTML content.
                  Make sure to properly close all HTML tags (prefix opens, suffix closes).
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Legend Settings -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="flex items-center gap-3 p-4 bg-zinc-800/50 border border-zinc-700 rounded-xl">
            <input type="checkbox" id="show_in_legend" name="show_in_legend" value="1" 
                   @checked(old('show_in_legend', $group->show_in_legend))
                   class="w-5 h-5 text-orange-500 bg-zinc-800 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2" />
            <label for="show_in_legend" class="text-sm font-medium text-zinc-300">Show in legend</label>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Legend Order</label>
            <input type="number" name="legend_order" min="0" max="10000" value="{{ old('legend_order', $group->legend_order) }}" 
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                   placeholder="0" />
          </div>
          <div class="flex items-center gap-3 p-4 bg-zinc-800/50 border border-zinc-700 rounded-xl">
            <input type="checkbox" id="is_supporter" name="is_supporter" value="1"
                   @checked(old('is_supporter', $group->is_supporter))
                   class="w-5 h-5 text-orange-500 bg-zinc-800 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2" />
            <label for="is_supporter" class="text-sm font-medium text-zinc-300">Supporter Tier</label>
          </div>
        </div>

        <!-- Supporter / Perk Settings -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">XP Multiplier</label>
            <input type="number" step="0.01" name="xp_multiplier" min="0" max="10" value="{{ old('xp_multiplier', number_format($group->xp_multiplier ?? 1,2) ) }}"
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" />
            <p class="text-xs text-zinc-500 mt-1">Applies to calculated XP</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Max Status Length</label>
            <input type="number" name="max_status_length" min="500" max="20000" value="{{ old('max_status_length', $group->max_status_length) }}"
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" />
            <p class="text-xs text-zinc-500 mt-1">Default: {{ config('xp.status_default_length') }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Avatar Frame Style</label>
            <input type="text" name="avatar_frame_style" value="{{ old('avatar_frame_style', $group->avatar_frame_style) }}"
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" />
          </div>
        </div>

        <!-- Content Length Requirements -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-5 bg-zinc-800/20 border border-zinc-700/50 rounded-xl">
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">
              <i class="fas fa-comment-alt mr-2 text-orange-400"></i>
              Minimum Post Length
            </label>
            <input type="number" name="min_post_length" min="0" max="1000" value="{{ old('min_post_length', $group->min_post_length) }}"
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" />
            <p class="text-xs text-zinc-500 mt-1">Minimum characters required for forum posts (0 = use system default)</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">
              <i class="fas fa-sticky-note mr-2 text-blue-400"></i>
              Minimum Topic Content Length
            </label>
            <input type="number" name="min_topic_content_length" min="0" max="1000" value="{{ old('min_topic_content_length', $group->min_topic_content_length) }}"
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" />
            <p class="text-xs text-zinc-500 mt-1">Minimum characters required for topic content (0 = use system default)</p>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-zinc-300 mb-2">Perks (JSON)</label>
          <textarea name="perks" rows="3" class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors resize-none" placeholder='{"early_access":true,"exclusive_badge":true}'>{{ old('perks', $group->perks ? json_encode($group->perks) : '') }}</textarea>
        </div>

        <!-- Description -->
        <div>
          <label class="block text-sm font-medium text-zinc-300 mb-2">Description</label>
          <textarea name="description" rows="4" 
                    class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors resize-none" 
                    placeholder="Enter group description...">{{ old('description', $group->description) }}</textarea>
        </div>

        <!-- Permissions Section -->
        <div class="border-t border-zinc-700 pt-6">
          <h3 class="text-xl font-bold text-white mb-6">Permissions Management</h3>
          
          <!-- Include Permission Manager Component -->
          <x-admin.permission-manager :group="$group" />
        </div>
        
        <!-- Per-Category Permissions -->
        <div class="mt-8">
          <details class="bg-zinc-800/30 border border-zinc-700 rounded-xl p-6" @if(old('permissions', $group->permissions ?? [])) open @endif>
            <summary class="cursor-pointer text-lg font-semibold text-white flex items-center">
              <i class="fas fa-folder text-blue-400 mr-2"></i>
              Per-Category/Forum Permissions
              <i class="fas fa-chevron-down ml-2 text-sm text-zinc-400"></i>
            </summary>
            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @php
          $selected = old('permissions', $group->permissions ?? []);
        @endphp
              @foreach(($forums ?? collect()) as $f)
                <div class="bg-zinc-800/50 border border-zinc-700 rounded-xl p-4">
                  <div class="text-sm font-semibold text-white mb-3 flex items-center">
                    <i class="fas fa-comments text-orange-400 mr-2"></i>
                    {{ $f->name }} 
                    <span class="text-zinc-500 text-xs ml-2">#{{ $f->id }}</span>
                  </div>
                  <div class="space-y-2">
                    <label class="flex items-center gap-2 text-xs cursor-pointer hover:bg-zinc-700/30 p-2 rounded-lg transition-colors">
                      <input type="checkbox" name="permissions[]" value="access_category_{{ $f->id }}" 
                             @checked(in_array('access_category_'.$f->id, $selected) || in_array('access_category_*', $selected))
                             class="w-3 h-3 text-orange-500 bg-zinc-800 border-zinc-600 rounded focus:ring-orange-500 focus:ring-1" />
                      <span class="text-zinc-300">access_category_{{ $f->id }}</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs cursor-pointer hover:bg-zinc-700/30 p-2 rounded-lg transition-colors">
                      <input type="checkbox" name="permissions[]" value="moderate_category_{{ $f->id }}" 
                             @checked(in_array('moderate_category_'.$f->id, $selected) || in_array('moderate_category_*', $selected))
                             class="w-3 h-3 text-orange-500 bg-zinc-800 border-zinc-600 rounded focus:ring-orange-500 focus:ring-1" />
                      <span class="text-zinc-300">moderate_category_{{ $f->id }}</span>
                    </label>
                  </div>
                </div>
              @endforeach
            </div>
          </details>
        </div>

        <!-- Save Button -->
        <div class="flex justify-end pt-6 border-t border-zinc-700">
          <button type="submit" class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 shadow-lg hover:shadow-orange-500/25">
            <i class="fas fa-save mr-2"></i>
            Save Group Settings
          </button>
        </div>
      </form>
    </div>

    <script>
      (function(){
        const picker = document.getElementById('color_picker');
        const text = document.getElementById('color_text');
        if(picker && text){
          picker.addEventListener('input', ()=>{ text.value = picker.value; });
          text.addEventListener('input', ()=>{ picker.value = text.value; });
        }
      })();
    </script>

    <!-- Group Members Section -->
    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-white">Group Members</h2>
        <div class="flex items-center gap-2 px-3 py-1.5 bg-zinc-800/50 border border-zinc-700 rounded-lg">
          <i class="fas fa-users text-orange-400"></i>
          <span class="text-orange-400 font-medium">{{ $members->total() }} Members</span>
        </div>
      </div>

      <!-- Add Member Form -->
      <form action="{{ route('admin.groups.members.add', $group) }}" method="POST" class="mb-6 p-4 bg-zinc-800/30 border border-zinc-700 rounded-xl">
        @csrf
        <div class="flex items-center gap-4">
          <div class="flex-1">
            <label class="block text-sm font-medium text-zinc-300 mb-2">Add User to Group</label>
            <input type="number" name="user_id" placeholder="Enter User ID" 
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                   required />
          </div>
          <div class="pt-6">
            <button type="submit" class="inline-flex items-center px-4 py-3 bg-blue-500 hover:bg-blue-600 text-white rounded-xl font-medium transition-all duration-200">
              <i class="fas fa-user-plus mr-2"></i>Add User
            </button>
          </div>
        </div>
        <p class="text-xs text-zinc-500 mt-2">
          <i class="fas fa-info-circle mr-1"></i>
          Tip: Use Admin → Users search to find User IDs. A user search interface will be added here in the future.
        </p>
      </form>

      <!-- Members Table -->
      <div class="bg-zinc-800/30 border border-zinc-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-zinc-800/50 border-b border-zinc-700">
              <tr>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">ID</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">User</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">Email</th>
                <th class="px-6 py-4 text-right text-sm font-semibold text-zinc-300">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-zinc-700">
              @forelse($members as $u)
                <tr class="hover:bg-zinc-800/30 transition-colors">
                  <td class="px-6 py-4 text-sm text-zinc-400">{{ $u->id }}</td>
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                      <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="w-8 h-8 rounded-lg border border-zinc-600">
                      <a href="{{ $u->profile_url }}" class="text-orange-400 hover:text-orange-300 font-medium transition-colors">{{ $u->name }}</a>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-sm text-zinc-300">{{ $u->email }}</td>
                  <td class="px-6 py-4 text-right">
                    <form action="{{ route('admin.groups.members.remove', [$group, $u]) }}" method="POST" class="inline" 
                          onsubmit="return confirm('Are you sure you want to remove {{ $u->name }} from this group?')">
                      @csrf @method('DELETE')
                      <button type="submit" class="inline-flex items-center px-3 py-1.5 text-red-400 hover:text-red-300 hover:bg-red-500/10 rounded-lg transition-all duration-200">
                        <i class="fas fa-user-minus mr-1"></i>Remove
                      </button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="px-6 py-12 text-center">
                    <div class="flex flex-col items-center">
                      <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fas fa-users text-zinc-600 text-2xl"></i>
                      </div>
                      <p class="text-zinc-400">No members in this group yet</p>
                    </div>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      
      <!-- Pagination -->
      @if($members->hasPages())
        <div class="mt-6">
          {{ $members->links() }}
        </div>
      @endif
    </div>
  </div>
</div>
@endsection

