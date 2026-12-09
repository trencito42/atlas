<?php

namespace App\Policies;

use App\Models\UserSubscription;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserSubscriptionPolicy
{
    /**
     * Determine whether the user can view the subscription.
     */
    public function view(User $user, UserSubscription $subscription): bool
    {
        return $user->id === $subscription->user_id || $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can cancel the subscription.
     */
    public function cancel(User $user, UserSubscription $subscription): bool
    {
        return $user->id === $subscription->user_id;
    }

    /**
     * Determine whether the admin can manage all subscriptions.
     */
    public function manageAny(User $user): bool
    {
        return $user->hasRole('Admin');
    }
}