<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TopicReplied extends Notification
{
    use Queueable;

    public function __construct(public Post $post)
    {
        //
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $topic = $this->post->topic;
        $user = $this->post->user;
        return [
            'type' => 'topic_replied',
            'topic_id' => $topic->id,
            'topic_title' => $topic->title,
            'post_id' => $this->post->id,
            'by_user_id' => $user->id,
            'by_user_name' => $user->name,
            'url' => route('topics.show', $topic) . '#post-' . $this->post->id,
            'message' => $user->name . ' replied to your topic: ' . $topic->title,
        ];
    }
}

