<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $notification;
    public $user;

    /**
     * Create a new event instance.
     */
    public function __construct($notification, User $user)
    {
        $this->notification = $notification;
        $this->user = $user;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.'.$this->user->id),
        ];
    }

    /**
     * Get the data to broadcast.
     *
     * @return array
     */
    public function broadcastWith(): array
    {
        // Handle both notification models and plain objects
        $id = isset($this->notification->id) ? $this->notification->id : (isset($this->notification->notification_id) ? $this->notification->notification_id : null);
        $type = isset($this->notification->type) ? class_basename($this->notification->type) : 'Unknown';
        $data = isset($this->notification->data) ? $this->notification->data : [];
        $created_at = isset($this->notification->created_at) ? $this->notification->created_at : now();
        $read_at = isset($this->notification->read_at) ? $this->notification->read_at : null;

        return [
            'id' => $id,
            'type' => $type,
            'data' => $data,
            'created_at' => $created_at,
            'read_at' => $read_at,
        ];
    }
}