<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'slug', 
        'description', 
        'price', 
        'currency', 
        'duration_days',
        'color', 
        'icon',
        'group_id', 
        'xp_multiplier', 
        'features', 
        'server_benefits',
        'sort_order', 
        'is_active',
        'image_url',
        'badge_id',
        'all_servers_access',
        'server_ids',
        'theme',
        'perks'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_days' => 'integer',
        'xp_multiplier' => 'float',
        'features' => 'array',
        'server_benefits' => 'array',
        'server_ids' => 'array',
        'perks' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'all_servers_access' => 'boolean',
    ];

    /**
     * Get the group associated with this subscription plan
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Get the badge associated with this subscription plan
     */
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    /**
     * Get all active subscriptions for this plan
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class, 'plan_id');
    }

    /**
     * Get active subscriptions for this plan
     */
    public function activeSubscriptions()
    {
        return $this->subscriptions()
            ->where('status', 'active')
            ->where('expires_at', '>', now());
    }

    /**
     * Get formatted price with currency
     */
    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 2) . ' ' . $this->currency;
    }
    
    /**
     * Get formatted duration in months/days
     */
    public function getFormattedDurationAttribute(): string
    {
        if ($this->duration_days % 30 === 0) {
            $months = $this->duration_days / 30;
            return $months === 1 ? '1 month' : $months . ' months';
        }
        
        return $this->duration_days === 1 ? '1 day' : $this->duration_days . ' days';
    }

    /**
     * Scope a query to only include active plans
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to order plans by sort_order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}