<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Forum extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'type', 'description','parent_id','server_id','icon','icon_type','sort_order'];
    
    /**
     * Forum types
     */
    const TYPE_CATEGORY = 'category';
    const TYPE_FORUM = 'forum';
    const TYPE_SUBFORUM = 'subforum';

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Forum::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Forum::class, 'parent_id');
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    public function posts(): HasManyThrough
    {
        return $this->hasManyThrough(Post::class, Topic::class);
    }

    /**
     * Get the total count of topics including those in subforums (cached and optimized)
     */
    public function getAllTopicsCount(): int
    {
        return Cache::remember("forum_topics_count_{$this->id}", 600, function() {
            // Get all child forum IDs in one query to avoid N+1
            $forumIds = $this->getAllChildForumIds();
            $forumIds[] = $this->id;
            
            return Topic::whereIn('forum_id', $forumIds)->count();
        });
    }

    /**
     * Get the total count of posts including those in subforums (cached and optimized)
     */
    public function getAllPostsCount(): int
    {
        return Cache::remember("forum_posts_count_{$this->id}", 600, function() {
            // Get all child forum IDs in one query to avoid N+1
            $forumIds = $this->getAllChildForumIds();
            $forumIds[] = $this->id;
            
            return \DB::table('posts')
                ->join('topics', 'posts.topic_id', '=', 'topics.id')
                ->whereIn('topics.forum_id', $forumIds)
                ->count();
        });
    }
    
    /**
     * Get all child forum IDs efficiently
     */
    private function getAllChildForumIds(): array
    {
        return Cache::remember("forum_children_ids_{$this->id}", 1800, function() {
            $ids = [];
            $this->collectChildIds($this, $ids);
            return $ids;
        });
    }
    
    /**
     * Recursively collect child forum IDs
     */
    private function collectChildIds($forum, &$ids)
    {
        foreach ($forum->children as $child) {
            $ids[] = $child->id;
            $this->collectChildIds($child, $ids);
        }
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function latestTopic(): HasOne
    {
        // Latest topic by updated_at (last activity)
        return $this->hasOne(Topic::class)->latestOfMany('updated_at');
    }

    /**
     * Get the latest topic from this forum or any of its subforums
     */
    public function getLatestTopicFromAllForums()
    {
        // Get latest topic from this forum
        $latestTopic = $this->latestTopic;
        $latestUpdated = $latestTopic ? $latestTopic->updated_at : null;

        // Check all child forums recursively
        foreach ($this->children as $child) {
            $childLatest = $child->getLatestTopicFromAllForums();
            if ($childLatest && (!$latestUpdated || $childLatest->updated_at > $latestUpdated)) {
                $latestTopic = $childLatest;
                $latestUpdated = $childLatest->updated_at;
            }
        }

        return $latestTopic;
    }

    /**
     * Get the HTML for the forum icon based on its type
     */
    public function getIconHtml(string $additionalClasses = '', string $size = 'text-base'): string
    {
        if (!$this->icon) {
            return '';
        }

        $classes = trim($additionalClasses . ' ' . $size);

        if ($this->icon_type === 'fontawesome') {
            return "<i class=\"{$this->icon} {$classes}\"></i>";
        } else {
            // Default to material icons
            return "<span class=\"material-icons {$classes}\">{$this->icon}</span>";
        }
    }

    /**
     * Get a default icon based on forum type if no icon is set
     */
    public function getDefaultIconHtml(string $additionalClasses = '', string $size = 'text-base'): string
    {
        if ($this->icon) {
            return $this->getIconHtml($additionalClasses, $size);
        }

        $classes = trim($additionalClasses . ' ' . $size);
        
        // Determine default icon based on forum type
        if ($this->server_id) {
            return "<span class=\"material-icons {$classes}\">dns</span>";
        } elseif ($this->isCategory()) {
            return "<span class=\"material-icons {$classes}\">folder</span>";
        } elseif ($this->isForum()) {
            return "<span class=\"material-icons {$classes}\">forum</span>";
        } else {
            return "<span class=\"material-icons {$classes}\">chat</span>";
        }
    }
    
    /**
     * Check if this is a category
     */
    public function isCategory(): bool
    {
        return $this->type === self::TYPE_CATEGORY || 
               ($this->parent_id === null && $this->server_id === null);
    }
    
    /**
     * Check if this is a forum
     */
    public function isForum(): bool
    {
        return $this->type === self::TYPE_FORUM;
    }
    
    /**
     * Check if this is a subforum
     */
    public function isSubforum(): bool
    {
        return $this->type === self::TYPE_SUBFORUM;
    }
    
    /**
     * Check if this is a server forum
     */
    public function isServerForum(): bool
    {
        return $this->server_id !== null;
    }
}
