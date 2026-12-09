<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessageLike extends Model
{
    use HasFactory;
    
    protected $fillable = ['user_id', 'chat_message_id'];
    
    /**
     * Get the message that this like belongs to
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'chat_message_id');
    }
    
    /**
     * Get the user who created this like
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
