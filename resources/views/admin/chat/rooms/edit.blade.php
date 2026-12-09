@extends('admin.layouts.app')

@section('title', 'Edit Chat Room - Admin Panel - ' . config('product.community.name'))

@section('content')
  
  
<div class="min-h-screen bg-zinc-950">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white mb-2">Edit Chat Room: {{ $room->name }}</h1>
        <div class="flex items-center gap-2 text-sm text-zinc-400">
          <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">Admin Panel</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <a href="{{ route('admin.chat.rooms.index') }}" class="hover:text-orange-400 transition-colors">Chat Rooms</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <span class="text-white">Edit: {{ $room->name }}</span>
        </div>
      </div>
      <a href="{{ route('admin.chat.rooms.index') }}" 
         class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded-xl font-medium transition-all duration-200 border border-zinc-700">
        <i class="fas fa-arrow-left mr-2"></i>Back to Rooms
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Left Column: Edit Room Form -->
      <div class="lg:col-span-2">
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
          <h2 class="text-2xl font-bold text-white mb-6">Room Details</h2>
          
          <form action="{{ route('admin.chat.rooms.update', $room) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Room Name</label>
                <input name="name" value="{{ old('name', $room->name) }}" required
                       class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                       placeholder="Enter room name" />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Room Slug</label>
                <input name="slug" value="{{ old('slug', $room->slug) }}" required
                       class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                       placeholder="room-slug" />
                <p class="text-xs text-zinc-500 mt-1">Used in URLs, lowercase with hyphens only</p>
              </div>
            </div>
            
            <div class="flex items-center gap-3 p-4 bg-zinc-800/50 border border-zinc-700 rounded-xl">
              <input type="checkbox" id="is_private" name="is_private" value="1" 
                     @checked(old('is_private', $room->is_private))
                     class="w-5 h-5 text-orange-500 bg-zinc-800 border-zinc-600 rounded focus:ring-orange-500 focus:ring-2" />
              <label for="is_private" class="text-sm font-medium text-zinc-300">Private Room</label>
              <p class="text-xs text-zinc-500 ml-2">Private rooms can be restricted to certain user groups</p>
            </div>
            
            <div class="border-t border-zinc-700 pt-6">
              <h3 class="text-lg font-bold text-white mb-4">Room Permissions</h3>
              <div class="space-y-4 p-4 bg-zinc-800/30 border border-zinc-700 rounded-xl">
                <p class="text-sm text-zinc-400">You can add specific groups or users who can access this room here.</p>
                
                <div>
                  <label class="block text-sm font-medium text-zinc-300 mb-2">Allowed Groups (Optional)</label>
                  <select name="permissions[]" multiple
                          class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors">
                    @foreach((\App\Models\Group::orderBy('name')->get() ?? []) as $group)
                      <option value="group_{{ $group->id }}" 
                              @selected(isset($room->permissions['groups']) && in_array($group->id, $room->permissions['groups']))>
                        {{ $group->name }}
                      </option>
                    @endforeach
                  </select>
                  <p class="text-xs text-zinc-500 mt-1">Hold Ctrl/Cmd to select multiple groups</p>
                </div>
              </div>
            </div>
            
            <div class="flex justify-end pt-6 border-t border-zinc-700">
              <button type="submit" class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 shadow-lg hover:shadow-orange-500/25">
                <i class="fas fa-save mr-2"></i>
                Save Changes
              </button>
            </div>
          </form>
        </div>
      </div>
      
      <!-- Right Column: Room Moderators -->
      <div>
        <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
          <h2 class="text-2xl font-bold text-white mb-6">Room Moderators</h2>
          
          <!-- Add Moderator Form -->
          <form action="{{ route('admin.chat.rooms.addModerator', $room) }}" method="POST" class="mb-6 p-4 bg-zinc-800/30 border border-zinc-700 rounded-xl">
            @csrf
            <div class="flex flex-col gap-4">
              <div>
                <label class="block text-sm font-medium text-zinc-300 mb-2">Add Moderator (User ID)</label>
                <input type="number" name="user_id" placeholder="Enter User ID" 
                       class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                       required />
              </div>
              <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-xl font-medium transition-all duration-200">
                  <i class="fas fa-user-shield mr-2"></i>Add Moderator
                </button>
              </div>
            </div>
          </form>
          
          <!-- Moderators List -->
          <div class="bg-zinc-800/30 border border-zinc-700 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full">
                <thead class="bg-zinc-800/50 border-b border-zinc-700">
                  <tr>
                    <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-300">User</th>
                    <th class="px-4 py-3 text-right text-sm font-semibold text-zinc-300">Actions</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-zinc-700">
                  @php
                    $moderatorIds = $room->permissions['moderators'] ?? [];
                    $moderators = \App\Models\User::whereIn('id', $moderatorIds)->get();
                  @endphp
                  
                  @forelse($moderators as $mod)
                    <tr class="hover:bg-zinc-800/30 transition-colors">
                      <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                          <img src="{{ $mod->avatar_url }}" alt="{{ $mod->name }}" class="w-8 h-8 rounded-lg border border-zinc-600">
                          <a href="{{ route('profile.public', $mod->name) }}" class="text-orange-400 hover:text-orange-300 font-medium transition-colors">{{ $mod->name }}</a>
                        </div>
                      </td>
                      <td class="px-4 py-3 text-right">
                        <form action="{{ route('admin.chat.rooms.removeModerator', [$room, $mod]) }}" method="POST" class="inline" 
                              onsubmit="return confirm('Are you sure you want to remove {{ $mod->name }} as a moderator?')">
                          @csrf @method('DELETE')
                          <button type="submit" class="inline-flex items-center px-3 py-1 text-red-400 hover:text-red-300 hover:bg-red-500/10 rounded-lg transition-all duration-200">
                            <i class="fas fa-user-times mr-1"></i>Remove
                          </button>
                        </form>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="2" class="px-4 py-8 text-center">
                        <p class="text-zinc-400">No moderators assigned to this room</p>
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection