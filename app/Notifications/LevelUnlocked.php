<?php

namespace App\Notifications;

use App\Models\Level;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LevelUnlocked extends Notification
{
    use Queueable;

    public function __construct(public Level $level, public ?Level $previousLevel = null)
    {
        //
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $message = 'Congratulations! You reached ' . $this->level->name . ' level!';

        if ($this->previousLevel) {
            $message = 'Congratulations! You leveled up from ' . $this->previousLevel->name . ' to ' . $this->level->name . '!';
        }

        return [
            'type' => 'level_unlocked',
            'level_id' => $this->level->id,
            'level_name' => $this->level->name,
            'level_color' => $this->level->color,
            'previous_level_id' => $this->previousLevel?->id,
            'previous_level_name' => $this->previousLevel?->name,
            'url' => route('profile.public', $notifiable->name),
            'message' => $message,
        ];
    }
    
    /**
     * Get the model associated with the notification.
     * Required by BroadcastNotification listener
     *
     * @return \App\Models\Level
     */
    public function getModel()
    {
        return $this->level;
    }
}