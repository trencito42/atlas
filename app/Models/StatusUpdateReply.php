<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusUpdateReply extends Model
{
    use HasFactory;

    protected $fillable = ['status_update_id', 'user_id', 'content', 'parent_id', 'likes_count'];

    protected $appends = ['likes_count', 'is_liked_by_me'];

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusUpdate::class, 'status_update_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(StatusUpdateReply::class, 'parent_id');
    }

    /**
     * Get the likes for this reply
     */
    public function likes(): HasMany
    {
        return $this->hasMany(StatusUpdateReplyLike::class);
    }

    /**
     * Check if the current user has liked this reply
     */
    public function getIsLikedByMeAttribute(): bool
    {
        if (! \Illuminate\Support\Facades\Auth::check()) {
            return false;
        }

        return $this->likes()->where('user_id', \Illuminate\Support\Facades\Auth::id())->exists();
    }

    /**
     * Get the total likes count
     * This accessor will override the likes_count column
     */
    public function getLikesCountAttribute(): int
    {
        return $this->attributes['likes_count'] ?? 0;
    }
}
