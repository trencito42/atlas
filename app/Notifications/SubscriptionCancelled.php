<?php

namespace App\Notifications;

use App\Models\UserSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionCancelled extends Notification
{
    use Queueable;

    public UserSubscription $subscription;
    public ?string $reason;

    /**
     * Create a new notification instance.
     */
    public function __construct(UserSubscription $subscription, ?string $reason = null)
    {
        $this->subscription = $subscription;
        $this->reason = $reason;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('We\'re sorry to see you go - ' . $this->subscription->plan->name . ' cancelled')
            ->view('emails.subscription-cancelled', [
                'user' => $notifiable,
                'subscription' => $this->subscription,
                'reason' => $this->reason
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $userName = $notifiable->name ?? 'Member';
        
        return [
            'type' => 'subscription_cancelled',
            'title' => 'Subscription Cancelled',
            'message' => "Hey {$userName}, your {$this->subscription->plan->name} subscription has been cancelled. We're sorry to see you go!",
            'subscription_id' => $this->subscription->id,
            'plan_name' => $this->subscription->plan->name,
            'reason' => $this->reason,
            'cancelled_at' => now()->toISOString(),
            'icon' => 'cancel',
            'color' => '#ef4444',
            'action_url' => route('subscriptions.plans'),
            'action_text' => 'View Plans'
        ];
    }
}
