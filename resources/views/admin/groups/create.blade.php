@extends('admin.layouts.app')

@section('content')
  
<div class="max-w-4xl mx-auto p-4">

  <h1 class="text-2xl font-semibold mb-4">Create Group</h1>

  @if($errors->any())
    <div class="mb-3 p-3 bg-red-50 text-red-700 rounded">{{ $errors->first() }}</div>
  @endif

  <form action="{{ route('admin.groups.store') }}" method="POST" class="space-y-4 bg-white/5 p-4 rounded border border-white/10">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm mb-1">Name</label>
        <input name="name" value="{{ old('name') }}" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded" required />
      </div>
      <div>
        <label class="block text-sm mb-1">Color</label>
        <div class="flex items-center gap-2">
          <input type="color" id="color_picker" value="{{ old('color', '#22c55e') }}" class="w-16 h-10 p-0 bg-transparent border-0"/>
          <input type="text" id="color_text" name="color" value="{{ old('color', '#22c55e') }}" class="w-32 px-3 py-2 bg-black/20 border border-white/10 rounded"/>
        </div>
      </div>
      <div>
        <label class="block text-sm mb-1">Priority</label>
        <input type="number" name="priority" min="0" max="1000" value="{{ old('priority', config('permissions.hierarchy.default_priority',50)) }}" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded" />
      </div>
    </div>

    <!-- Custom CSS Styling Section -->
    <div class="border border-white/20 rounded-lg p-4 bg-white/5" x-data="{ useCustomCSS: {{ old('use_custom_css') ? 'true' : 'false' }} }">
      <div class="flex items-center gap-3 mb-4">
        <input type="checkbox" id="use_custom_css" name="use_custom_css" value="1" 
               x-model="useCustomCSS" @checked(old('use_custom_css')) />
        <label for="use_custom_css" class="text-sm font-medium">Use Custom CSS Styling</label>
        <span class="text-xs text-gray-400">(instead of simple color)</span>
      </div>
      
      <div x-show="useCustomCSS" x-transition class="space-y-4">
        <div>
          <label class="block text-sm mb-1">CSS Prefix</label>
          <textarea name="css_prefix" rows="3" placeholder='&lt;span style="color: #E474CD; font-weight: 700!important; text-shadow: 0 0 1em #E474CD!important; background-image: url(https://i.imgur.com/Xe4sLdT.gif); background-repeat: repeat;"&gt;&lt;i aria-hidden="true"&gt;&lt;/i&gt;' 
                    class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded text-sm font-mono">{{ old('css_prefix') }}</textarea>
          <p class="text-xs text-gray-400 mt-1">HTML/CSS that will be placed BEFORE the username</p>
        </div>
        <div>
          <label class="block text-sm mb-1">CSS Suffix</label>
          <textarea name="css_suffix" rows="2" placeholder="&lt;/span&gt;" 
                    class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded text-sm font-mono">{{ old('css_suffix') }}</textarea>
          <p class="text-xs text-gray-400 mt-1">HTML/CSS that will be placed AFTER the username</p>
        </div>
        <div class="bg-yellow-900/20 border border-yellow-600/30 rounded p-3">
          <div class="flex items-start gap-2">
            <span class="material-icons text-yellow-400 !text-base mt-0.5">warning</span>
            <div class="text-xs text-yellow-200">
              <strong>Security Notice:</strong> Custom CSS will be rendered as-is in HTML. Only use trusted CSS/HTML content.
              Make sure to properly close all HTML tags (prefix opens, suffix closes).
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="flex items-center gap-2">
        <input type="checkbox" id="show_in_legend" name="show_in_legend" value="1" @checked(old('show_in_legend', true)) />
        <label for="show_in_legend" class="text-sm">Show in legend</label>
      </div>
      <div>
        <label class="block text-sm mb-1">Legend order</label>
        <input type="number" name="legend_order" min="0" max="10000" value="{{ old('legend_order') }}" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded" />
      </div>
      <div class="flex items-center gap-2">
        <input type="checkbox" id="is_supporter" name="is_supporter" value="1" @checked(old('is_supporter')) />
        <label for="is_supporter" class="text-sm">Supporter Tier</label>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="block text-sm mb-1">XP Multiplier</label>
        <input type="number" step="0.01" name="xp_multiplier" min="0" max="10" value="{{ old('xp_multiplier', '1.00') }}" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded" />
        <p class="text-xs text-white/50 mt-1">Apply multiplier to calculated XP</p>
      </div>
      <div>
        <label class="block text-sm mb-1">Max Status Length</label>
        <input type="number" name="max_status_length" min="500" max="20000" value="{{ old('max_status_length') }}" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded" />
        <p class="text-xs text-white/50 mt-1">Blank = default ({{ config('xp.status_default_length') }})</p>
      </div>
      <div>
        <label class="block text-sm mb-1">Avatar Frame Style (CSS class)</label>
        <input type="text" name="avatar_frame_style" value="{{ old('avatar_frame_style') }}" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded" />
      </div>
    </div>

    <div>
      <label class="block text-sm mb-1">Perks (JSON)</label>
      <textarea name="perks" rows="3" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded" placeholder='{"early_access":true,"exclusive_badge":true}'>{{ old('perks') }}</textarea>
    </div>


    <div>
      <label class="block text-sm mb-1">Description</label>
      <textarea name="description" rows="3" class="w-full px-3 py-2 bg-black/20 border border-white/10 rounded">{{ old('description') }}</textarea>
    </div>

    <div>
      <h2 class="text-lg font-semibold mb-2">Permissions</h2>
      @php
        $help = [
        'create_topics'=>'User can create new topics',
        'create_posts'=>'User can reply/post in topics',
        'reply_in_locked_topics'=>'Can reply in locked topics',
        'move_posts'=>'Moderator tool: move posts',
        'delete_posts'=>'Moderator tool: delete posts',
        'edit_posts'=>'Can edit own posts (or any if moderator)',
        'lock_topics'=>'Moderator tool: lock topics',
        'access_category_*'=>'Access to all (or matching) categories',
        'moderate_category_*'=>'Moderator access to categories',
        'send_private_messages'=>'Can use private messages',
        'upload_avatars'=>'Can upload avatars',
        'upload_covers'=>'Can upload cover images',
        'add_servers'=>'Can submit servers',
        'access_admin_panel'=>'Can access admin area',
        'can_mention_users'=>'Can tag/mention other users (@username). If disabled, user cannot trigger mention notifications and mention dropdown is hidden.',
        'ban_users'=>'Can ban users',
        'edit_user_profiles'=>'Can edit others profiles',
        'view_user_ips'=>'Can view user IP addresses',
  ];
  @endphp
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($permissions as $section => $items)
          @if($section === 'hierarchy') @continue @endif
          <div class="p-3 rounded border border-white/10 bg-white/5">
            <h3 class="text-sm font-semibold mb-2 capitalize">{{ str_replace('_',' ', $section) }}</h3>
            @foreach($items as $perm)
              <label class="flex items-center gap-2 text-sm mb-1" title="{{ $help[$perm] ?? $perm }}">
                <input type="checkbox" name="permissions[]" value="{{ $perm }}" @checked(in_array($perm, old('permissions', []))) />
                <span>{{ $perm }}</span>
              </label>
            @endforeach
          </div>
        @endforeach
      </div>
    </div>
    <div class="mt-4">
      <details class="p-3 rounded border border-white/10 bg-white/5" @if(old('permissions')) open @endif>
        <summary class="cursor-pointer text-sm font-semibold">Per-category/forum permissions</summary>
        <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-3">
      @php
        $selected = old('permissions', []);
      @endphp
          @foreach(($forums ?? collect()) as $f)
            <div class="p-2 border border-white/10 rounded">
              <div class="text-sm font-medium mb-2">{{ $f->name }} <span class="opacity-60">#{{ $f->id }}</span></div>
              <label class="flex items-center gap-2 text-xs mb-1">
                <input type="checkbox" name="permissions[]" value="access_category_{{ $f->id }}" @checked(in_array('access_category_'.$f->id, $selected) || in_array('access_category_*', $selected)) />
                <span>access_category_{{ $f->id }}</span>
              </label>
              <label class="flex items-center gap-2 text-xs">
                <input type="checkbox" name="permissions[]" value="moderate_category_{{ $f->id }}" @checked(in_array('moderate_category_'.$f->id, $selected) || in_array('moderate_category_*', $selected)) />
                <span>moderate_category_{{ $f->id }}</span>
              </label>
            </div>
          @endforeach
        </div>
      </details>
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


    <div class="flex justify-end gap-2">
      <a href="{{ route('admin.groups.index') }}" class="px-3 py-2 border border-white/10 rounded">Cancel</a>
      <button class="px-3 py-2 bg-orange-600 text-white rounded">Create</button>
    </div>
  </form>
</div>
@endsection

