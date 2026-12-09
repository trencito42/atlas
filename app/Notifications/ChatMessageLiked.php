<?php

namespace App\Notifications;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class ChatMessageLiked extends Notification
{
    use Queueable;

    /**
     * The chat message that was liked
     *
     * @var \App\Models\ChatMessage
     */
    protected $message;

    /**
     * The user who liked the message
     *
     * @var \App\Models\User
     */
    protected $liker;

    /**
     * Create a new notification instance.
     * 
     * @param \App\Models\ChatMessage $message
     * @param \App\Models\User $liker
     */
    public function __construct(ChatMessage $message, User $liker)
    {
        $this->message = $message;
        $this->liker = $liker;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Check if user wants chat like notifications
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

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->line('The introduction to the notification.')
                    ->action('Notification Action', url('/'))
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        // Get a truncated version of the message content
        $messageContent = Str::limit($this->message->content, 50);
        
        return [
            'type' => 'chat_message_liked',
            'message_id' => $this->message->id,
            'message_content' => $messageContent,
            'room' => $this->message->room ? $this->message->room->slug : null,
            'liker' => [
                'id' => $this->liker->id,
                'name' => $this->liker->name,
                'avatar_url' => $this->liker->avatar_url,
            ],
            'url' => route('forums.index') . '#chat' . ($this->message->room ? '?room=' . $this->message->room->slug : '')
        ];
    }
    
    /**
     * Get the broadcastable representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toBroadcast($notifiable)
    {
        return [
            'id' => $this->id,
            'read_at' => null,
            'data' => $this->toArray($notifiable),
        ];
    }
    
    /**
     * Get the stored model for this notification
     * Required by BroadcastNotification listener
     *
     * @return mixed
     */
    public function getModel()
    {
        // Return the actual message model
        return $this->message;
    }
}
