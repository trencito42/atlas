<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'name','slug','is_private','created_by','permissions',
        'is_pm','max_participants'
    ];

    protected $casts = [
        'is_private' => 'boolean',
        'is_pm' => 'boolean',
        'permissions' => 'array',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    /**
     * Get all participants in this room
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ChatRoomParticipant::class);
    }
    
    /**
     * Get the owner of this room
     */
    public function owner()
    {
        return $this->participants()->where('is_owner', true)->first()?->user;
    }
    
    /**
     * Add a user as participant to this room
     */
    public function addParticipant(User $user, bool $isOwner = false): ChatRoomParticipant
    {
        $existingParticipant = $this->participants()->where('user_id', $user->id)->first();
        
        if ($existingParticipant) {
            return $existingParticipant;
        }
        
        return $this->participants()->create([
            'user_id' => $user->id,
            'is_owner' => $isOwner,
            'joined_at' => now(),
        ]);
    }
    
    /**
     * Remove a participant from this room
     */
    public function removeParticipant(User $user): bool
    {
        return (bool)$this->participants()->where('user_id', $user->id)->delete();
    }
    
    /**
     * Check if a user is a participant in this room
     */
    public function hasParticipant(User $user): bool
    {
        return $this->participants()->where('user_id', $user->id)->exists();
    }
    
    /**
     * Check if a user is the owner of this room
     */
    public function isOwnedBy(User $user): bool
    {
        return $this->participants()->where('user_id', $user->id)->where('is_owner', true)->exists();
    }
}
