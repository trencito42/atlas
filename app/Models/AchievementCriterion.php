<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AchievementCriterion extends Model
{
    use HasFactory;

    protected $table = 'achievement_criteria';

    protected $fillable = [
        'achievement_id',
        'type',
        'operation',
        'value',
        'description',
        'is_active',
        'required_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'required_count' => 'integer',
    ];

    /**
     * Get the achievement this criterion belongs to
     */
    public function achievement(): BelongsTo
    {
        return $this->belongsTo(Achievement::class);
    }
    
    /**
     * Get a human-readable description of this criterion
     */
    public function getReadableDescription(): string
    {
        // If a custom description was provided, use that
        if (!empty($this->description)) {
            return $this->description;
        }
        
        // Otherwise generate one based on the type, operation and value
        $operationText = $this->getOperationText();
        $valueText = $this->formatValue();
        
        switch ($this->type) {
            case 'post_count':
                return "User has {$operationText} {$valueText} posts";
            case 'topic_count':
                return "User has {$operationText} {$valueText} topics";
            case 'reply_count':
                return "User has {$operationText} {$valueText} replies";
            case 'registration_days':
                return "User has been registered for {$operationText} {$valueText} days";
            case 'xp_points':
                return "User has {$operationText} {$valueText} XP points";
            case 'consecutive_days':
                return "User has logged in for {$operationText} {$valueText} consecutive days";
            case 'likes_received':
                return "User has received {$operationText} {$valueText} likes";
            case 'likes_given':
                return "User has given {$operationText} {$valueText} likes";
            case 'best_answers':
                return "User has {$operationText} {$valueText} best answers";
            case 'server_added':
                return "User has added {$operationText} {$valueText} servers";
            case 'profile_complete':
                return "User has completed their profile";
            case 'forum_visit_count':
                return "User has visited the forum {$operationText} {$valueText} times";
            case 'chat_message_count':
                return "User has sent {$operationText} {$valueText} chat messages";
            case 'achievement_count':
                return "User has {$operationText} {$valueText} achievements";
            case 'group_member':
                return "User is a member of the {$this->value} group";
            default:
                return "{$this->type}: {$operationText} {$valueText}";
        }
    }
    
    /**
     * Get human-readable text for the operation
     */
    protected function getOperationText(): string
    {
        switch ($this->operation) {
            case 'equals':
                return 'exactly';
            case 'greater_than':
                return 'more than';
            case 'less_than':
                return 'less than';
            case 'greater_than_or_equal':
                return 'at least';
            case 'less_than_or_equal':
                return 'at most';
            default:
                return $this->operation;
        }
    }
    
    /**
     * Format the value based on the criterion type
     */
    protected function formatValue(): string
    {
        // Handle special types
        if ($this->type === 'group_member') {
            // Try to get the group name
            $group = Group::where('id', $this->value)->first();
            return $group ? $group->name : $this->value;
        }
        
        // Just return the value as is for now
        return $this->value;
    }
}