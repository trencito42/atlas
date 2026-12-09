<?php

namespace App\Notifications;

use App\Models\UnbanAppeal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppealStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    protected $appeal;

    /**
     * Create a new notification instance.
     */
    public function __construct(UnbanAppeal $appeal)
    {
        $this->appeal = $appeal;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $status = ucfirst($this->appeal->status);
        $mailMessage = (new MailMessage)
            ->subject("Ban Appeal #{$this->appeal->id} {$status}")
            ->greeting("Hello {$notifiable->name},");

        if ($this->appeal->status === 'approved') {
            $mailMessage->line('Your ban appeal has been approved!')
                ->line('You are now unbanned and can fully access the site again.');
        } else {
            $mailMessage->line('Your ban appeal has been denied.')
                ->line('You can submit another appeal with additional information if needed.');
        }

        return $mailMessage
            ->action('View Appeal', url(route('appeals.index')))
            ->line('Thank you for being part of our community.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $status = $this->appeal->status === 'approved' ? 'approved 👍' : 'denied 👎';
        
        return [
            'title' => "Ban Appeal Status Updated",
            'message' => "Your appeal #{$this->appeal->id} has been {$status}",
            'appeal_id' => $this->appeal->id,
            'status' => $this->appeal->status,
            'link' => route('appeals.index')
        ];
    }
}