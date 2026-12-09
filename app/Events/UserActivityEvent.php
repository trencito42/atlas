<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserActivityEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;

    public string $activityType;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, string $activityType)
    {
        $this->user = $user;
        $this->activityType = $activityType;
    }
}
