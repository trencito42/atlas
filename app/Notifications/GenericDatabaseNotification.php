<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class GenericDatabaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
        // Add a type if not provided
        if (!isset($this->data['type'])) {
            $this->data['type'] = 'notification';
        }
    }

    public function via(object $notifiable): array
    {
        // Check if user wants real-time notifications
        $channels = ['database'];
        
        // Add broadcast channel if user has real-time notifications enabled
        if ($notifiable->preferences && 
            isset($notifiable->preferences['notifications']) && 
            isset($notifiable->preferences['notifications']['real_time']) && 
            $notifiable->preferences['notifications']['real_time']) {
            $channels[] = 'broadcast';
        }
        
        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->data;
    }
    
    public function toArray(object $notifiable): array
    {
        return $this->data;
    }
    
    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable)
    {
        return [
            'id' => $this->id,
            'read_at' => null,
            'data' => $this->data,
        ];
    }
}
