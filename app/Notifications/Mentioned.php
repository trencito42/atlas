<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class Mentioned extends Notification
{
    use Queueable;

    public function __construct(public string $contextType, public array $context)
    {
        // context example:
        // topic: ['topic_id'=>..,'topic_title'=>..,'url'=>..,'by_user_id'=>..,'by_user_name'=>..]
        // status: ['status_id'=>..,'url'=>..,'by_user_id'=>..,'by_user_name'=>..]
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $base = [
            'type' => 'mentioned',
            'context' => $this->contextType,
        ];
        $message = $this->context['by_user_name'] . ' mentioned you';
        if ($this->contextType === 'topic' && isset($this->context['topic_title'])) {
            $message .= ' in topic: ' . $this->context['topic_title'];
        } elseif ($this->contextType === 'status') {
            $message .= ' in a status update';
        } elseif ($this->contextType === 'conversation') {
            $message .= ' in a private conversation';
        } elseif ($this->contextType === 'chat') {
            $message .= ' in chat';
        }
        return array_merge($base, $this->context, [
            'message' => $message,
            'url' => $this->context['url'] ?? route('notifications.index'),
        ]);
    }
    
    /**
     * Get the model associated with the notification.
     * Required by BroadcastNotification listener
     *
     * @return mixed
     */
    public function getModel()
    {
        // For mentions, we don't have a direct model object
        // Return the context data as an object
        return (object) $this->context;
    }
}

