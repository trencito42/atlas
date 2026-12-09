<?php

namespace App\Notifications;

use App\Models\StatusUpdate;
use App\Models\StatusUpdateReply;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StatusUpdateReplied extends Notification
{
    use Queueable;

    public function __construct(public StatusUpdate $status, public StatusUpdateReply $reply)
    {
        //
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $sender = $this->reply->user;
        return [
            'type' => 'status_replied',
            'status_id' => $this->status->id,
            'reply_id' => $this->reply->id,
            'by_user_id' => $sender->id,
            'by_user_name' => $sender->name,
            'url' => route('profile.public', $this->status->user->name) . '#status-' . $this->status->id,
            'message' => $sender->name . ' replied to your status update',
        ];
    }
}

