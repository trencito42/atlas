<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Route;

class ShortenedUrl extends Model
{
    use HasFactory;

    protected $fillable = [
        'original_url',
        'short_keyword',
        'created_by',
        'title',
        'description',
        'clicks',
        'is_active',
        'expires_at'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'clicks' => 'integer'
    ];

    /**
     * Get the user who created this shortened URL
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if the URL is still active
     */
    public function isActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Check if a keyword conflicts with existing routes
     */
    public static function conflictsWithRoute(string $keyword): bool
    {
        $routes = Route::getRoutes();
        
        foreach ($routes as $route) {
            $uri = $route->uri();
            
            // Check if the keyword would conflict with any existing route
            if ($uri === $keyword || str_starts_with($uri, $keyword . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate a unique short keyword
     */
    public static function generateUniqueKeyword(string $preferred = null): string
    {
        if ($preferred) {
            // Clean the preferred keyword
            $preferred = strtolower(preg_replace('/[^a-zA-Z0-9-_]/', '', $preferred));
            
            if (!static::conflictsWithRoute($preferred) && !static::where('short_keyword', $preferred)->exists()) {
                return $preferred;
            }
        }

        // Generate random keyword if preferred is not available
        do {
            $keyword = 'l' . strtolower(substr(md5(uniqid()), 0, 7));
        } while (static::conflictsWithRoute($keyword) || static::where('short_keyword', $keyword)->exists());

        return $keyword;
    }

    /**
     * Increment click count
     */
    public function recordClick(): void
    {
        $this->increment('clicks');
    }

    /**
     * Get the shortened URL
     */
    public function getShortenedUrlAttribute(): string
    {
        return url($this->short_keyword);
    }
}
