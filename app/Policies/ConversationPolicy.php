<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * Determine if the user can add a participant to the conversation
     *
     * @param User $user
     * @param Conversation $conversation
     * @return bool
     */
    public function addParticipant(User $user, Conversation $conversation): bool
    {
        // User must be a participant
        if (!$conversation->participants->contains($user)) {
            return false;
        }
        
        // User must have the permission to add participants
        if (!$user->hasGroupPermission('pm_add_participants')) {
            return false;
        }
        
        // Check if the conversation already has reached max participants
        $currentParticipantsCount = $conversation->participants()->count();
        $maxParticipants = $user->getGroupPermissionValue('pm_max_participants', 10);
        
        if ($currentParticipantsCount >= $maxParticipants) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Determine if the user can remove a participant from the conversation
     *
     * @param User $user
     * @param Conversation $conversation
     * @param User $participant
     * @return bool
     */
    public function removeParticipant(User $user, Conversation $conversation, User $participant): bool
    {
        // User must be a participant
        if (!$conversation->participants->contains($user)) {
            return false;
        }
        
        // User can always remove themselves
        if ($user->id === $participant->id) {
            return true;
        }
        
        // Conversation creator or admin can remove anyone
        if ($conversation->created_by === $user->id || $user->hasRole('Admin')) {
            return true;
        }
        
        return false;
    }
}