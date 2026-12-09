<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConversationParticipantAdded extends Notification
{
    use Queueable;

    /**
     * The conversation the user was added to
     *
     * @var \App\Models\Conversation
     */
    protected $conversation;

    /**
     * The user who added the recipient
     *
     * @var \App\Models\User
     */
    protected $adder;

    /**
     * Create a new notification instance.
     *
     * @param \App\Models\Conversation $conversation
     * @param \App\Models\User $adder
     */
    public function __construct(Conversation $conversation, User $adder)
    {
        $this->conversation = $conversation;
        $this->adder = $adder;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Check if user wants PM participant notifications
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
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'conversation_participant_added',
            'conversation_id' => $this->conversation->id,
            'subject' => $this->conversation->subject,
            'adder' => [
                'id' => $this->adder->id,
                'name' => $this->adder->name,
                'avatar_url' => $this->adder->avatar_url,
            ],
            'url' => route('conversations.show', $this->conversation),
            'message' => $this->adder->name . ' added you to a conversation: ' . $this->conversation->subject,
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
        // Return the notification data as an object
        return json_decode(json_encode($this->toArray($this->conversation->creator)));
    }
}