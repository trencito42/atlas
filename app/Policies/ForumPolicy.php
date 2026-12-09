<?php

namespace App\Policies;

use App\Models\Forum;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class ForumPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(?User $user, Forum $forum): bool
    {
        // Guests: allow public viewing; Authenticated users must have explicit access
        if (!$user) {
            return true;
        }
        return Gate::forUser($user)->allows('access-forum', $forum);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(?User $user): bool
    {
        return $user && $user->hasRole(['Admin', 'Moderator']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(?User $user, Forum $forum): bool
    {
        return $user && $user->hasRole(['Admin', 'Moderator']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(?User $user, Forum $forum): bool
    {
        return $user && $user->hasRole('Admin');
    }

    /**
     * Check if user can moderate this forum (pin/lock topics, delete posts)
     */
    public function moderate(?User $user, Forum $forum): bool
    {
        return $user && Gate::forUser($user)->allows('moderate-forum', $forum);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Forum $forum): bool
    {
        return $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Forum $forum): bool
    {
        return $user->hasRole('Admin');
    }
}
