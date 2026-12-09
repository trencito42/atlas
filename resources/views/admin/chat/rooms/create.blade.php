@extends('admin.layouts.app')

@section('title', 'Create Chat Room - Admin Panel - ' . config('product.community.name'))

@section('content')
  
  
<div class="min-h-screen bg-zinc-950">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white mb-2">Create Chat Room</h1>
        <div class="flex items-center gap-2 text-sm text-zinc-400">
          <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">Admin Panel</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <a href="{{ route('admin.chat.rooms.index') }}" class="hover:text-orange-400 transition-colors">Chat Rooms</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <span class="text-white">Create</span>
        </div>
      </div>
      <a href="{{ route('admin.chat.rooms.index') }}" 
         class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded-xl font-medium transition-all duration-200 border border-zinc-700">
        <i class="fas fa-arrow-left mr-2"></i>Back to Rooms
      </a>
    </div>

    <!-- Status Messages -->
    @if($errors->any())
      <div class="mb-6 p-4 bg-red-500/20 border border-red-500/30 text-red-300 rounded-xl">
        <div class="flex items-center">
          <i class="fas fa-exclamation-circle mr-2"></i>
          {{ $errors->first() }}
        </div>
      </div>
    @endif

    <!-- Create Room Form -->
    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
      <h2 class="text-2xl font-bold text-white mb-6">Room Details</h2>
      
      <form action="{{ route('admin.chat.rooms.store') }}" method="POST" class="space-y-6">
        @csrf
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Room Name</label>
            <input name="name" value="{{ old('name') }}" required
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                   placeholder="Enter room name" />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-zinc-300 mb-2">Room Slug</label>
            <input name="slug" value="{{ old('slug') }}" required
                   class="w-full px-4 py-3 bg-zinc-800 border border-zinc-700 rounded-xl text-white placeholder-zinc-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 transition-colors" 
                   placeholder="room-slug" />
            <p class="text-xs text-zinc-500 mt-1">Used in URLs, lowercase with hyphens only</p>
          </div>
        </div>
        
        <div class="flex items-center gap-3 p-4 bg-zinc-800/50 border border-zinc-700 rounded-xl">
          <input type="checkbox" id="is_private" name="is_private" value="1" 
                 @checked(old('is_private'))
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
                  <option value="group_{{ $group->id }}">{{ $group->name }}</option>
                @endforeach
              </select>
              <p class="text-xs text-zinc-500 mt-1">Hold Ctrl/Cmd to select multiple groups</p>
            </div>
          </div>
        </div>
        
        <div class="flex justify-end pt-6 border-t border-zinc-700">
          <button type="submit" class="inline-flex items-center px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200 shadow-lg hover:shadow-orange-500/25">
            <i class="fas fa-plus mr-2"></i>
            Create Room
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection