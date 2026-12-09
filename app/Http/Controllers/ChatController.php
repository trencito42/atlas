<?php
namespace App\Http\Controllers; 
use App\Services\AuditLogger;

use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use App\Notifications\Mentioned;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-chat');
        $roomSlug = $request->query('room');
        $room = null;
        
        // Get accessible rooms for the user
        $accessibleRooms = $this->getAccessibleRooms();
        $accessibleRoomIds = $accessibleRooms->pluck('id')->toArray();
        
        $query = ChatMessage::with(['user.groups','room'])
                ->whereNull('parent_id'); // For backwards compatibility

        if ($roomSlug) {
            $room = ChatRoom::where('slug', $roomSlug)->first();
            if (!$room) {
                return response()->json(['error' => 'Room not found'], 404);
            }
            
            if (!$this->canAccessRoom($room)) {
                return response()->json(['error' => 'Access denied to this room'], 403);
            }
            
            $query->where('chat_room_id', $room->id);
        } else {
            // If no specific room requested, show messages from accessible rooms OR messages without room (legacy)
            if (!empty($accessibleRoomIds)) {
                $query->where(function($q) use ($accessibleRoomIds) {
                    $q->whereIn('chat_room_id', $accessibleRoomIds)
                      ->orWhereNull('chat_room_id'); // Include legacy messages without room
                });
            } else {
                // If user has no access to any rooms, only show messages without room (legacy)
                $query->whereNull('chat_room_id');
            }
        }

        $messages = $query->latest()->limit(100)->get()->reverse()->values();

        $payload = [
            'room' => $room ? [ 'id'=>$room->id, 'name'=>$room->name, 'slug'=>$room->slug ] : null,
            'rooms' => $accessibleRooms->map(fn($r) => [ 'id'=>$r->id,'name'=>$r->name,'slug'=>$r->slug,'is_private'=>$r->is_private ])->toArray(),
            'messages' => $messages->map(function($m) use ($accessibleRoomIds) {
                // Skip messages from rooms the user doesn't have access to
                if ($m->chat_room_id && !in_array($m->chat_room_id, $accessibleRoomIds)) {
                    return null;
                }
                
                return [
                    'id' => $m->id,
                    'content' => $m->content,
                    'room' => $m->room?->slug,
                    'created_at' => $m->created_at?->toIso8601String(),
                    'created_human' => $m->created_at?->diffForHumans(),
                    'likes_count' => $m->likes_count,
                    'is_liked_by_me' => $m->is_liked_by_me,
                    'user' => [
                        'id' => $m->user?->id,
                        'name' => $m->user?->name,
                        'avatar_url' => $m->user?->avatar_url,
                        'group_color' => $m->user?->group_color,
                        'styled_name' => $m->user?->styled_name ?? '<span style="color: #22c55e;">' . e($m->user?->name ?? 'Unknown') . '</span>',
                        'avatar_frame_style' => $m->user?->avatar_frame_style,
                    ],
                ];
            })->filter()->values(), // Filter out null entries (messages from inaccessible rooms) and re-index
        ];
        return response()->json($payload);
    }

    /**
     * Rooms the current visitor may read (GET /chat/rooms).
     */
    public function rooms()
    {
        Gate::authorize('view-chat');

        return response()->json([
            'rooms' => $this->getAccessibleRooms()
                ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'slug' => $r->slug, 'is_private' => (bool) $r->is_private])
                ->values(),
        ]);
    }

    /**
     * Create a public room from the chat widget (POST /chat/rooms).
     */
    public function createRoom(Request $request)
    {
        Gate::authorize('create-chat-room');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'slug' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/'],
        ]);

        $slug = Str::slug($data['slug'] ?? $data['name']) ?: Str::random(8);
        if (ChatRoom::where('slug', $slug)->exists()) {
            return response()->json(['error' => 'A room with this name already exists.'], 422);
        }

        $room = ChatRoom::create([
            'name' => $data['name'],
            'slug' => $slug,
            'is_private' => false,
            'created_by' => $request->user()->id,
        ]);

        AuditLogger::log('chat_room.created', 'chat_room', $room->id, ['slug' => $room->slug], $request);

        return response()->json(['id' => $room->id, 'name' => $room->name, 'slug' => $room->slug], 201);
    }

    public function store(Request $request)
    {
        Gate::authorize('send-chat');

        $validated = $request->validate([
            'content' => ['required','string','max:500'],
            'room' => ['nullable','string','max:64'],
        ]);
        
        $room = null;
        if (!empty($validated['room'])) {
            $room = ChatRoom::where('slug', $validated['room'])->first();
            if (!$room) {
                return response()->json(['error' => 'Chat room not found'], 404);
            }
            
            if (!$this->canAccessRoom($room)) {
                return response()->json(['error' => 'You don\'t have access to this room'], 403);
            }
        }
        
        // Create the message
        $message = new ChatMessage([
            'content' => $validated['content'],
        ]);
        
        $message->user()->associate(Auth::user());
        
        if ($room) {
            $message->room()->associate($room);
        }
        
        $message->save();
        
        // Check for mentions
        $this->processMessageMentions($message);
        
        return response()->json($message, 201);
    }
    
    public function destroy(ChatMessage $message)
    {
        // Allow deleting own messages or with moderation permission
        if ($message->user_id == Auth::id() || Gate::allows('moderate-chat')) {
            
            // Delete the message
            $message->delete();
            
            // Log the action (if not own message)
            if ($message->user_id != Auth::id() && app()->bound('audit-logger')) {
                app()->make('audit-logger')->log(
                    action: 'chat.message.deleted',
                    description: "Deleted chat message ID {$message->id}",
                    target_id: $message->id,
                    target_type: 'chat_message',
                    target_name: "Chat message by {$message->user->name}",
                    properties: [
                        'content' => $message->content,
                        'user' => $message->user->name,
                        'room' => $message->room?->name,
                    ],
                    user_id: Auth::id(),
                    user_name: Auth::user()->name,
                );
            }
            
            return response()->json(['message' => 'Message deleted']);
        }
        
        return response()->json(['error' => 'Unauthorized to delete this message'], 403);
    }
    
    public function prune(Request $request)
    {
        Gate::authorize('moderate-chat');
        
        $roomSlug = $request->query('room');
        
        if ($roomSlug) {
            $room = ChatRoom::where('slug', $roomSlug)->first();
            if (!$room) {
                return response()->json(['error' => 'Chat room not found'], 404);
            }
            
            ChatMessage::where('chat_room_id', $room->id)->delete();
            
            // Log the action
            if (app()->bound('audit-logger')) {
                app()->make('audit-logger')->log(
                    action: 'chat.room.pruned',
                    description: "Pruned all messages from chat room '{$room->name}'",
                    target_id: $room->id,
                    target_type: 'chat_room',
                    target_name: $room->name,
                    user_id: Auth::id(),
                    user_name: Auth::user()->name,
                );
            }
        } else {
            // Prune all messages
            ChatMessage::truncate();
            
            // Log the action
            if (app()->bound('audit-logger')) {
                app()->make('audit-logger')->log(
                    action: 'chat.messages.pruned',
                    description: "Pruned all chat messages",
                    target_type: 'chat',
                    user_id: Auth::id(),
                    user_name: Auth::user()->name,
                );
            }
        }
        
        return response()->json(['message' => 'Chat pruned']);
    }
    
    /**
     * Process any mentions in a message and notify users
     */
    protected function processMessageMentions(ChatMessage $message)
    {
        $content = $message->content;
        
        // Look for @username mentions
        preg_match_all('/@(\w+)/', $content, $matches);
        
        if (!empty($matches[1])) {
            $usernames = array_unique($matches[1]);
            
            foreach ($usernames as $username) {
                // Find the user by username
                $user = \App\Models\User::where('name', $username)->first();
                
                if ($user && $user->id !== Auth::id()) {
                    // Create proper notification context for chat mentions pointing to forums page
                    $user->notify(new \App\Notifications\Mentioned('chat', [
                        'by_user_id' => Auth::id(),
                        'by_user_name' => Auth::user()->name,
                        'message_id' => $message->id,
                        'content' => Str::limit($message->content, 100),
                        'url' => route('forums.index') . '#chat'
                    ]));
                }
            }
        }
    }
    
    /**
     * Get rooms the user can access
     */
    protected function getAccessibleRooms()
    {
        $user = Auth::user();
        
        // Get all rooms
        $rooms = ChatRoom::all();
        
        // Filter to rooms the user can access
        return $rooms->filter(function($room) use ($user) {
            return $this->canAccessRoom($room, $user);
        });
    }
    
    /**
     * Check if a user can access a specific room
     */
    protected function canAccessRoom(ChatRoom $room, $user = null)
    {
        $user = $user ?? Auth::user();
        
        // Public rooms are accessible to anyone
        if (!$room->is_private) {
            return true;
        }
        
        // Check room access permissions by manually checking the permissions array
        if ($user && $room->permissions) {
            // If user is creator, they always have access
            if ($room->created_by === $user->id) {
                return true;
            }
            
            // Check user groups
            $userGroups = $user->groups->pluck('id')->toArray();
            foreach ($room->permissions as $permission) {
                if (isset($permission['type']) && isset($permission['id'])) {
                    if ($permission['type'] === 'user' && $permission['id'] == $user->id) {
                        return true;
                    }
                    if ($permission['type'] === 'group' && in_array($permission['id'], $userGroups)) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }
    
    /**
     * Toggle like status for a chat message
     *
     * @param ChatMessage $message
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleLike(ChatMessage $message)
    {
        // Check if user can view chat (minimum permission for liking)
        Gate::authorize('view-chat');
        
        // Check if user has permission to like chat messages
        if (!Auth::user()->hasGroupPermission('can_like_chat_messages')) {
            return response()->json(['error' => 'You do not have permission to like chat messages'], 403);
        }
        
        // Check if message is user's own and if they can like their own messages
        if ($message->user_id == Auth::id() && !Auth::user()->hasGroupPermission('can_like_own_chat_messages')) {
            return response()->json(['error' => 'You cannot like your own messages'], 403);
        }
        
        // Handle like toggle
        $isLiked = $message->toggleLike();
        
        // If the message was liked, create a notification for the message author
        if ($isLiked && $message->user_id != Auth::id()) {
            $message->user->notify(new \App\Notifications\ChatMessageLiked($message, Auth::user()));
        }
        
        return response()->json([
            'id' => $message->id,
            'likes_count' => $message->fresh()->likes_count,
            'is_liked' => $isLiked,
        ]);
    }
    
    /**
     * Get the list of users who liked a chat message
     *
     * @param ChatMessage $message
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLikes(ChatMessage $message)
    {
        // Check if user can view chat
        Gate::authorize('view-chat');
        
        // Get likes with users
        $likes = $message->likes()->with('user')->get();
        
        // Format the response
        $users = $likes->map(function ($like) {
            return [
                'id' => $like->user->id,
                'name' => $like->user->name,
                'avatar' => $like->user->avatar_url,
                'group_color' => $like->user->group_color,
                'styled_name' => $like->user->styled_name ?? '<span style="color: #22c55e;">' . e($like->user->name) . '</span>',
                'url' => route('profile.public', $like->user->name)
            ];
        });
        
        return response()->json([
            'message_id' => $message->id,
            'likes_count' => $users->count(),
            'users' => $users
        ]);
    }
}
