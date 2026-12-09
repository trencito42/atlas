@extends('admin.layouts.app')

@section('title', 'Chat Room Messages - Admin Panel - ' . config('product.community.name'))

@section('content')
  
  
<div class="min-h-screen bg-zinc-950">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white mb-2">Messages in {{ $room->name }}</h1>
        <div class="flex items-center gap-2 text-sm text-zinc-400">
          <a href="{{ route('admin.dashboard') }}" class="hover:text-orange-400 transition-colors">Admin Panel</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <a href="{{ route('admin.chat.rooms.index') }}" class="hover:text-orange-400 transition-colors">Chat Rooms</a>
          <i class="fas fa-chevron-right text-xs"></i>
          <span class="text-white">Messages: {{ $room->name }}</span>
        </div>
      </div>
      <div class="flex items-center gap-3">
        <form action="{{ route('admin.chat.rooms.clearMessages', $room) }}" method="POST" 
              onsubmit="return confirm('Are you sure you want to delete ALL messages in this room? This cannot be undone.')">
          @csrf @method('DELETE')
          <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-xl font-medium transition-all duration-200">
            <i class="fas fa-trash-alt mr-2"></i>Clear All Messages
          </button>
        </form>
        <a href="{{ route('admin.chat.rooms.index') }}" 
           class="inline-flex items-center px-4 py-2 bg-zinc-800 hover:bg-zinc-700 text-white rounded-xl font-medium transition-all duration-200 border border-zinc-700">
          <i class="fas fa-arrow-left mr-2"></i>Back to Rooms
        </a>
      </div>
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

    <!-- Messages -->
    <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-8">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-white">Messages</h2>
        <div class="flex items-center gap-2 px-3 py-1.5 bg-zinc-800/50 border border-zinc-700 rounded-lg">
          <i class="fas fa-message text-orange-400"></i>
          <span class="text-orange-400 font-medium">{{ $messages->total() }} Messages</span>
        </div>
      </div>

      <div class="space-y-4">
        @forelse($messages as $message)
          <div class="group bg-zinc-800/30 border border-zinc-700 rounded-xl p-4">
            <div class="flex items-start gap-3">
              <!-- User Avatar -->
              <div class="flex-shrink-0">
                <img src="{{ $message->user->avatar_url }}" alt="{{ $message->user->name }}" 
                     class="w-10 h-10 rounded-lg border border-zinc-600">
              </div>
              
              <!-- Message Content -->
              <div class="flex-1">
                <div class="flex items-center justify-between mb-2">
                  <div>
                    <a href="{{ route('profile.public', $message->user->name) }}" 
                       class="font-medium hover:underline">
                      {!! $message->user->styled_name !!}
                    </a>
                    <span class="text-xs text-zinc-500 ml-2">{{ $message->created_at->format('M j, Y g:i A') }}</span>
                  </div>
                  
                  <!-- Admin Actions -->
                  <form action="{{ route('admin.chat.rooms.deleteMessage', $message) }}" method="POST" 
                        class="opacity-0 group-hover:opacity-100 transition-opacity"
                        onsubmit="return confirm('Are you sure you want to delete this message?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-400 hover:text-red-300 p-1">
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  </form>
                </div>
                
                <!-- Message Text -->
                <div class="text-zinc-300 whitespace-pre-wrap">{{ $message->content }}</div>
                
                <!-- If message has children/replies -->
                @if($message->children && $message->children->count() > 0)
                  <div class="mt-4 pl-6 border-l-2 border-zinc-700 space-y-3">
                    @foreach($message->children as $reply)
                      <div class="group bg-zinc-800/50 border border-zinc-700 rounded-lg p-3">
                        <div class="flex items-start gap-3">
                          <!-- Reply User Avatar -->
                          <div class="flex-shrink-0">
                            <img src="{{ $reply->user->avatar_url }}" alt="{{ $reply->user->name }}" 
                                 class="w-8 h-8 rounded-lg border border-zinc-600">
                          </div>
                          
                          <!-- Reply Content -->
                          <div class="flex-1">
                            <div class="flex items-center justify-between mb-1">
                              <div>
                                <a href="{{ route('profile.public', $reply->user->name) }}" 
                                   class="font-medium hover:underline">
                                  {!! $reply->user->styled_name !!}
                                </a>
                                <span class="text-xs text-zinc-500 ml-2">{{ $reply->created_at->format('M j, Y g:i A') }}</span>
                              </div>
                              
                              <!-- Reply Admin Actions -->
                              <form action="{{ route('admin.chat.rooms.deleteMessage', $reply) }}" method="POST" 
                                    class="opacity-0 group-hover:opacity-100 transition-opacity"
                                    onsubmit="return confirm('Are you sure you want to delete this reply?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-400 hover:text-red-300 p-1">
                                  <i class="fas fa-trash-alt"></i>
                                </button>
                              </form>
                            </div>
                            
                            <!-- Reply Text -->
                            <div class="text-zinc-300 whitespace-pre-wrap">{{ $reply->content }}</div>
                          </div>
                        </div>
                      </div>
                    @endforeach
                  </div>
                @endif
              </div>
            </div>
          </div>
        @empty
          <div class="text-center py-12">
            <div class="w-16 h-16 bg-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-4">
              <i class="fas fa-comments text-zinc-600 text-2xl"></i>
            </div>
            <p class="text-zinc-400">No messages in this room yet</p>
          </div>
        @endforelse
      </div>
      
      <!-- Pagination -->
      @if($messages->hasPages())
        <div class="mt-6">
          {{ $messages->links() }}
        </div>
      @endif
    </div>
  </div>
</div>
@endsection