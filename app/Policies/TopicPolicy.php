<?php

namespace App\Policies;

use App\Models\Forum;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class TopicPolicy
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
    public function view(?User $user, Topic $topic): bool
    {
        // Guests: allow public viewing; Authenticated users must have explicit access to the forum
        if (! $user) {
            return true;
        }

        return Gate::forUser($user)->allows('access-forum', $topic->forum);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(?User $user, ?Forum $forum = null): bool
    {
        if (! $user || ! $forum) {
            return false;
        }

        return Gate::forUser($user)->allows('create-topic', $forum);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(?User $user, Topic $topic): bool
    {
        if (! $user) {
            return false;
        }

        return $user->id === $topic->user_id || Gate::forUser($user)->allows('moderate-forum', $topic->forum);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(?User $user, Topic $topic): bool
    {
        if (! $user) {
            return false;
        }

        return Gate::forUser($user)->allows('moderate-forum', $topic->forum);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Topic $topic): bool
    {
        return $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Topic $topic): bool
    {
        return $user->hasRole('Admin');
    }
}
