<?php

namespace App\Notifications;

use App\Models\Achievement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AchievementEarned extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The achievement that was earned
     */
    protected Achievement $achievement;

    /**
     * Create a new notification instance.
     */
    public function __construct(Achievement $achievement)
    {
        $this->achievement = $achievement;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'achievement_earned',
            'achievement_id' => $this->achievement->id,
            'name' => $this->achievement->name,
            'description' => $this->achievement->description,
            'icon' => $this->achievement->icon,
            'points' => $this->achievement->points,
            'url' => route('profile.edit', ['#achievements']),
            'message' => 'Achievement unlocked: ' . $this->achievement->name
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable)
    {
        return [
            'id' => $this->id,
            'read_at' => null,
            'data' => $this->toArray($notifiable),
        ];
    }
}