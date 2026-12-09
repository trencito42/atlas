<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'content', 'chat_room_id', 'parent_id'];
    
    protected $appends = ['likes_count', 'is_liked_by_me'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ChatRoom::class, 'chat_room_id');
    }
    
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'parent_id');
    }
    
    public function children()
    {
        return $this->hasMany(ChatMessage::class, 'parent_id')->latest();
    }
    
    /**
     * Get the likes for this message
     */
    public function likes(): HasMany
    {
        return $this->hasMany(ChatMessageLike::class);
    }
    
    /**
     * Get the total likes count
     */
    public function getLikesCountAttribute(): int
    {
        return $this->likes()->count();
    }
    
    /**
     * Check if the current user has liked this message
     */
    public function getIsLikedByMeAttribute(): bool
    {
        if (!Auth::check()) {
            return false;
        }
        
        return $this->likes()->where('user_id', Auth::id())->exists();
    }
    
    /**
     * Toggle like status for the current user
     * 
     * @return bool True if message is now liked, false if unliked
     */
    public function toggleLike(): bool
    {
        if (!Auth::check()) {
            return false;
        }
        
        $userId = Auth::id();
        
        $existingLike = $this->likes()->where('user_id', $userId)->first();
        
        if ($existingLike) {
            $existingLike->delete();
            return false;
        } else {
            $this->likes()->create(['user_id' => $userId]);
            return true;
        }
    }
}

