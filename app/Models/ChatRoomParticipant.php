<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatRoomParticipant extends Model
{
    use HasFactory;
    
    protected $fillable = ['chat_room_id', 'user_id', 'is_owner', 'joined_at', 'last_read_at'];
    
    protected $casts = [
        'is_owner' => 'boolean',
        'joined_at' => 'datetime',
        'last_read_at' => 'datetime',
    ];
    
    /**
     * Get the chat room this participant belongs to
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(ChatRoom::class, 'chat_room_id');
    }
    
    /**
     * Get the user who is a participant
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
