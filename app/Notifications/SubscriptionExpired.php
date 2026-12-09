<?php

namespace App\Notifications;

use App\Models\UserSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpired extends Notification
{
    use Queueable;

    public UserSubscription $subscription;

    /**
     * Create a new notification instance.
     */
    public function __construct(UserSubscription $subscription)
    {
        $this->subscription = $subscription;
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
            ->subject('Subscription Expired - ' . $this->subscription->plan->name)
            ->greeting('Subscription Expired')
            ->line('Your ' . $this->subscription->plan->name . ' subscription has expired.')
            ->line('Expired on: ' . $this->subscription->expires_at->format('F j, Y \a\t g:i A'))
            ->line('You will no longer have access to premium features, but your account remains active.')
            ->line('Want to continue enjoying premium benefits?')
            ->action('Resubscribe Now', route('subscriptions.plans'))
            ->line('Thank you for your past support of our community!');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'subscription_expired',
            'title' => 'Subscription Expired',
            'message' => 'Your ' . $this->subscription->plan->name . ' subscription has expired. Resubscribe to regain access to premium features.',
            'subscription_id' => $this->subscription->id,
            'plan_name' => $this->subscription->plan->name,
            'expired_at' => $this->subscription->expires_at->toISOString(),
            'icon' => 'error_outline',
            'color' => '#ef4444', // Red warning color
            'action_url' => route('subscriptions.plans'),
            'action_text' => 'View Plans'
        ];
    }
}