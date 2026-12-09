<?php

namespace App\Notifications;

use App\Models\StatusUpdate;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StatusUpdateLiked extends Notification
{
    use Queueable;

    protected $isReply = false;
    protected $reply = null;

    public function __construct(public StatusUpdate $status, public User $by, bool $isReply = false, $reply = null)
    {
        $this->isReply = $isReply;
        $this->reply = $reply;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $data = [
            'type' => $this->isReply ? 'status_reply_liked' : 'status_liked',
            'status_id' => $this->status->id,
            'by_user_id' => $this->by->id,
            'by_user_name' => $this->by->name,
            'url' => route('profile.public', $this->status->user->name) . '#status-' . $this->status->id,
            'message' => $this->by->name . ' liked your ' . ($this->isReply ? 'reply' : 'status update'),
        ];

        if ($this->isReply && $this->reply) {
            $data['reply_id'] = $this->reply->id;
            $shortContent = \Illuminate\Support\Str::limit(strip_tags($this->reply->content), 50);
            $data['message'] = $this->by->name . ' liked your reply: "' . $shortContent . '"';
        }

        return $data;
    }
    
    /**
     * Get the stored model for this notification
     * Required by BroadcastNotification listener
     *
     * @return mixed
     */
    public function getModel()
    {
        return $this->isReply ? $this->reply : $this->status;
    }
}

