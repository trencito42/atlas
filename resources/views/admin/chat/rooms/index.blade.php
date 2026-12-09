@extends('admin.layouts.app')

@section('title', 'Chat Room Management - Admin Panel - ' . config('product.community.name'))

@section('content')
  
  
<div class="min-h-screen bg-zinc-950">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white mb-2">Chat Room Management</h1>
        <div class="flex items-center gap-2 text-sm text-zinc-400">
          <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">Admin Panel</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <span class="text-white">Chat Rooms</span>
        </div>
      </div>
      <a href="{{ route('admin.chat.rooms.create') }}" 
         class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-xl font-medium transition-all duration-200">
        <i class="fas fa-plus mr-2"></i>Create Room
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

    <!-- Chat Rooms Table -->
    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-white">Chat Rooms</h2>
        <div class="flex items-center gap-2 px-3 py-1.5 bg-zinc-800/50 border border-zinc-700 rounded-lg">
          <i class="fas fa-comments text-orange-400"></i>
          <span class="text-orange-400 font-medium">{{ $rooms->total() }} Rooms</span>
        </div>
      </div>

      <div class="bg-zinc-800/30 border border-zinc-700 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-zinc-800/50 border-b border-zinc-700">
              <tr>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">ID</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">Name</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">Slug</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">Created By</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">Status</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-zinc-300">Messages</th>
                <th class="px-6 py-4 text-right text-sm font-semibold text-zinc-300">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-zinc-700">
              @forelse($rooms as $room)
                <tr class="hover:bg-zinc-800/30 transition-colors">
                  <td class="px-6 py-4 text-sm text-zinc-400">{{ $room->id }}</td>
                  <td class="px-6 py-4 text-sm text-zinc-300 font-medium">{{ $room->name }}</td>
                  <td class="px-6 py-4 text-sm text-zinc-300">{{ $room->slug }}</td>
                  <td class="px-6 py-4 text-sm">
                    @if($room->creator)
                      <a href="{{ route('profile.public', $room->creator->name) }}" class="text-orange-400 hover:text-orange-300">
                        {{ $room->creator->name }}
                      </a>
                    @else
                      <span class="text-zinc-500">System</span>
                    @endif
                  </td>
                  <td class="px-6 py-4">
                    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium {{ $room->is_private ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-orange-500/20 text-orange-300 border border-orange-500/30' }}">
                      {{ $room->is_private ? 'Private' : 'Public' }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-sm text-zinc-300">
                    {{ number_format($room->messages_count) }}
                  </td>
                  <td class="px-6 py-4 text-right">
                    <div class="flex justify-end items-center gap-2">
                      <a href="{{ route('admin.chat.rooms.messages', $room) }}" 
                         class="inline-flex items-center px-3 py-1.5 text-blue-400 hover:text-blue-300 hover:bg-blue-500/10 rounded-lg transition-all duration-200"
                         title="View Messages">
                        <i class="fas fa-comments"></i>
                      </a>
                      <a href="{{ route('admin.chat.rooms.edit', $room) }}" 
                         class="inline-flex items-center px-3 py-1.5 text-amber-400 hover:text-amber-300 hover:bg-amber-500/10 rounded-lg transition-all duration-200"
                         title="Edit Room">
                        <i class="fas fa-edit"></i>
                      </a>
                      <form action="{{ route('admin.chat.rooms.destroy', $room) }}" method="POST" 
                            class="inline-block" 
                            onsubmit="return confirm('Are you sure you want to delete this chat room? This will also delete all messages in the room.')">
                        @csrf @method('DELETE')
                        <button type="submit" 
                                class="inline-flex items-center px-3 py-1.5 text-red-400 hover:text-red-300 hover:bg-red-500/10 rounded-lg transition-all duration-200"
                                title="Delete Room">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="px-6 py-12 text-center">
                    <div class="flex flex-col items-center">
                      <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fas fa-comments text-zinc-600 text-2xl"></i>
                      </div>
                      <p class="text-zinc-400">No chat rooms found</p>
                    </div>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      
      <!-- Pagination -->
      @if($rooms->hasPages())
        <div class="mt-6">
          {{ $rooms->links() }}
        </div>
      @endif
    </div>
  </div>
</div>
@endsection