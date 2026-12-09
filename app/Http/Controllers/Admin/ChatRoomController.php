<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatRoom;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ChatRoomController extends Controller
{
    public function index()
    {
        Gate::authorize('moderate-chat');
        
        $rooms = ChatRoom::withCount('messages')
            ->with('creator')
            ->orderBy('name')
            ->paginate(20);
            
        return view('admin.chat.rooms.index', compact('rooms'));
    }
    
    public function create()
    {
        Gate::authorize('moderate-chat');
        
        return view('admin.chat.rooms.create');
    }
    
    public function store(Request $request)
    {
        Gate::authorize('moderate-chat');
        
        $validated = $request->validate([
            'name' => 'required|string|max:64',
            'slug' => 'required|string|max:64|unique:chat_rooms,slug',
            'is_private' => 'sometimes|boolean',
            'permissions' => 'nullable|array',
        ]);
        
        $room = new ChatRoom();
        $room->name = $validated['name'];
        $room->slug = $validated['slug'];
        $room->is_private = $request->has('is_private');
        $room->created_by = Auth::id();
        $room->permissions = $validated['permissions'] ?? [];
        $room->save();
        
        return redirect()->route('admin.chat.rooms.index')
            ->with('status', "Chat room '{$room->name}' created successfully.");
    }
    
    public function edit(ChatRoom $room)
    {
        Gate::authorize('moderate-chat');
        
        return view('admin.chat.rooms.edit', compact('room'));
    }
    
    public function update(Request $request, ChatRoom $room)
    {
        Gate::authorize('moderate-chat');
        
        $validated = $request->validate([
            'name' => 'required|string|max:64',
            'slug' => 'required|string|max:64|unique:chat_rooms,slug,' . $room->id,
            'is_private' => 'sometimes|boolean',
            'permissions' => 'nullable|array',
        ]);
        
        $room->name = $validated['name'];
        $room->slug = $validated['slug'];
        $room->is_private = $request->has('is_private');
        $room->permissions = $validated['permissions'] ?? [];
        $room->save();
        
        return redirect()->route('admin.chat.rooms.index')
            ->with('status', "Chat room '{$room->name}' updated successfully.");
    }
    
    public function destroy(ChatRoom $room)
    {
        Gate::authorize('moderate-chat');
        
        // Delete messages in this room or reassign them
        ChatMessage::where('chat_room_id', $room->id)->delete();
        
        $name = $room->name;
        $room->delete();
        
        return redirect()->route('admin.chat.rooms.index')
            ->with('status', "Chat room '{$name}' deleted successfully.");
    }
    
    public function messages(ChatRoom $room)
    {
        Gate::authorize('moderate-chat');
        
        $messages = ChatMessage::where('chat_room_id', $room->id)
            ->with('user')
            ->latest()
            ->paginate(50);
            
        return view('admin.chat.rooms.messages', compact('room', 'messages'));
    }
    
    public function clearMessages(ChatRoom $room)
    {
        Gate::authorize('moderate-chat');
        
        ChatMessage::where('chat_room_id', $room->id)->delete();
        
        return redirect()->route('admin.chat.rooms.messages', $room)
            ->with('status', "All messages in room '{$room->name}' have been cleared.");
    }
    
    public function deleteMessage(ChatMessage $message)
    {
        Gate::authorize('moderate-chat');
        
        // Delete child messages too
        ChatMessage::where('parent_id', $message->id)->delete();
        
        $message->delete();
        
        return redirect()->back()
            ->with('status', "Message deleted successfully.");
    }
    
    public function addModerator(Request $request, ChatRoom $room)
    {
        Gate::authorize('moderate-chat');
        
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);
        
        $user = User::findOrFail($validated['user_id']);
        
        $permissions = $room->permissions ?? [];
        $permissions['moderators'] = $permissions['moderators'] ?? [];
        
        if (!in_array($user->id, $permissions['moderators'])) {
            $permissions['moderators'][] = $user->id;
            $room->permissions = $permissions;
            $room->save();
        }
        
        return redirect()->route('admin.chat.rooms.edit', $room)
            ->with('status', "{$user->name} added as moderator to this room.");
    }
    
    public function removeModerator(Request $request, ChatRoom $room, User $user)
    {
        Gate::authorize('moderate-chat');
        
        $permissions = $room->permissions ?? [];
        $permissions['moderators'] = $permissions['moderators'] ?? [];
        
        if (($key = array_search($user->id, $permissions['moderators'])) !== false) {
            unset($permissions['moderators'][$key]);
            $permissions['moderators'] = array_values($permissions['moderators']); // reindex array
            $room->permissions = $permissions;
            $room->save();
        }
        
        return redirect()->route('admin.chat.rooms.edit', $room)
            ->with('status', "{$user->name} removed as moderator from this room.");
    }
}