<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ConversationMessageReceived extends Notification
{
    use Queueable;

    public function __construct(public Conversation $conversation, public Message $message)
    {
        //
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $sender = $this->message->user;
        return [
            'type' => 'pm_received',
            'conversation_id' => $this->conversation->id,
            'subject' => $this->conversation->subject,
            'message_id' => $this->message->id,
            'by_user_id' => $sender->id,
            'by_user_name' => $sender->name,
            'url' => route('conversations.show', $this->conversation),
            'message' => $sender->name . ' sent you a private message: ' . $this->conversation->subject,
        ];
    }
}

