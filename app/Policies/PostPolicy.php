<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PostPolicy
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
    public function view(?User $user, Post $post): bool
    {
        // Guests: allow public viewing; Authenticated users must have explicit access to the forum
        if (! $user) {
            return true;
        }

        return Gate::forUser($user)->allows('access-forum', $post->topic->forum);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(?User $user, ?Topic $topic = null): bool
    {
        if (! $user || ! $topic) {
            return false;
        }
        // If topic is locked, require moderator or explicit permission
        if ($topic->is_locked && ! ($user->hasGroupPermission('reply_in_locked_topics') || Gate::forUser($user)->allows('moderate-forum', $topic->forum))) {
            return false;
        }

        return Gate::forUser($user)->allows('create-post', $topic);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(?User $user, Post $post): bool
    {
        if (! $user) {
            return false;
        }

        // Post author (within edit window) or moderators/group editors can edit
        $canEdit = $user->id === $post->user_id && $post->created_at->gt(now()->subMinutes(30));
        $isModerator = Gate::forUser($user)->allows('moderate-forum', $post->topic->forum);
        $hasEditPerm = $user->hasGroupPermission('edit_posts');

        return $canEdit || $isModerator || $hasEditPerm;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(?User $user, Post $post): bool
    {
        if (! $user) {
            return false;
        }

        // Moderators or users with delete_posts permission can delete posts
        if (Gate::forUser($user)->allows('moderate-forum', $post->topic->forum) || $user->hasGroupPermission('delete_posts')) {
            return true;
        }

        // Owners with delete_own_posts can delete their own posts
        return $user->id === $post->user_id && $user->hasGroupPermission('delete_own_posts');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Post $post): bool
    {
        return $user->hasRole('Admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Post $post): bool
    {
        return $user->hasRole('Admin');
    }
}
