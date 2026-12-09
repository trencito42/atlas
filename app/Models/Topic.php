<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Topic extends Model
{
    use HasFactory;

    protected $fillable = [
        'forum_id','user_id','title','slug','is_sticky','is_locked','is_important','views','last_post_at','best_post_id'
    ];

    protected $casts = [
        'is_sticky' => 'boolean',
        'is_locked' => 'boolean',
        'is_important' => 'boolean',
        'last_post_at' => 'datetime',
    ];

    public function forum(): BelongsTo
    {
        return $this->belongsTo(Forum::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all attachments for this topic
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

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function bestPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'best_post_id');
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'topic_follows')->withTimestamps();
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($topic) {
            if (empty($topic->slug)) {
                $topic->slug = static::generateUniqueSlug($topic->title);
            }
        });
        
        static::updating(function ($topic) {
            if ($topic->isDirty('title')) {
                $topic->slug = static::generateUniqueSlug($topic->title, $topic->id);
            }
        });
    }
    
    public static function generateUniqueSlug($title, $excludeId = null)
    {
        $slug = \Illuminate\Support\Str::slug($title);
        $originalSlug = $slug;
        $counter = 1;
        
        while (static::where('slug', $slug)->when($excludeId, function($q) use ($excludeId) {
            return $q->where('id', '!=', $excludeId);
        })->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }

    public function latestPost(): HasOne
    {
        return $this->hasOne(Post::class)->latestOfMany();
    }
}
