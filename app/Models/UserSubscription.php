<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plan_id',
        'payment_id',
        'payment_provider',
        'status',
        'starts_at',
        'expires_at',
        'amount_paid',
        'currency',
        'auto_renew',
        'cancellation_reason',
        'is_cancelled',
        'cancelled_at',
        'reminder_data'
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'amount_paid' => 'decimal:2',
        'auto_renew' => 'boolean',
        'is_cancelled' => 'boolean',
        'reminder_data' => 'array'
    ];

    /**
     * Get the user that owns the subscription
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the plan for this subscription
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    /**
     * Get all transactions for this subscription
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(SubscriptionTransaction::class, 'subscription_id');
    }

    /**
     * Check if the subscription is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expires_at->isFuture() && !$this->is_cancelled;
    }

    /**
     * Check if the subscription is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->is_cancelled || $this->status === 'cancelled';
    }

    /**
     * Check if the subscription is cancelled but still active (will expire on end date)
     */
    public function isCancelledButActive(): bool
    {
        return $this->is_cancelled && $this->expires_at->isFuture() && $this->status === 'active';
    }

    /**
     * Check if the subscription is expired
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Check if the subscription is about to expire (within 7 days)
     */
    public function isExpiringSoon(): bool
    {
        return $this->isActive() && $this->expires_at->diffInDays(now()) <= 7;
    }

    /**
     * Calculate the days left in subscription
     */
    public function daysLeft(): int
    {
        if ($this->isExpired()) {
            return 0;
        }
        
        return now()->diffInDays($this->expires_at);
    }

    /**
     * Scope a query to only include active subscriptions
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                     ->where('expires_at', '>', now());
    }

    /**
     * Scope a query to only include expired subscriptions
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    /**
     * Scope a query to find subscriptions expiring soon (in next 7 days)
     */
    public function scopeExpiringSoon($query)
    {
        $sevenDaysFromNow = now()->addDays(7);
        return $query->where('status', 'active')
                     ->whereBetween('expires_at', [now(), $sevenDaysFromNow]);
    }
}