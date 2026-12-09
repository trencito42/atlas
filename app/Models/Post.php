<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasFactory;

    protected $fillable = ['topic_id','user_id','content','edited_at','is_best_answer'];

    public function likes(): HasMany
    {
        return $this->hasMany(PostLike::class);
    }

    protected $casts = [
        'edited_at' => 'datetime',
        'is_best_answer' => 'boolean',
    ];

    public function scopeBest($query)
    {
        return $query->where('is_best_answer', true);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all attachments for this post
     */
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Get approved attachments only
     */
    public function approvedAttachments()
    {
        return $this->attachments()->approved();
    }

    /**
     * Get the URL to this post (redirects to correct page with anchor)
     */
    public function getUrlAttribute(): string
    {
        return route('posts.show', $this);
    }

    /**
     * Get the direct topic URL with anchor (for when you know the post is on current page)
     */
    public function getTopicAnchorUrlAttribute(): string
    {
        return route('topics.show', $this->topic) . '#post-' . $this->id;
    }
}
