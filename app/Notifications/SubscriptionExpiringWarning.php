<?php

namespace App\Notifications;

use App\Models\UserSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiringWarning extends Notification
{
    use Queueable;

    public UserSubscription $subscription;
    public int $daysRemaining;

    /**
     * Create a new notification instance.
     */
    public function __construct(UserSubscription $subscription, int $daysRemaining)
    {
        $this->subscription = $subscription;
        $this->daysRemaining = $daysRemaining;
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
        $subject = $this->daysRemaining === 1 
            ? 'Your subscription expires tomorrow!' 
            : "Your subscription expires in {$this->daysRemaining} days";

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Subscription Expiring Soon')
            ->line("Your {$this->subscription->plan->name} subscription will expire in {$this->daysRemaining} day" . ($this->daysRemaining > 1 ? 's' : '') . '.')
            ->line('Expiration Date: ' . $this->subscription->expires_at->format('F j, Y \a\t g:i A'))
            ->line('Don\'t lose access to your premium features!')
            ->action('Renew Subscription', route('subscriptions.checkout', $this->subscription->plan->slug))
            ->line('If you have any questions, please contact our support team.');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        $message = $this->daysRemaining === 1 
            ? "Your {$this->subscription->plan->name} subscription expires tomorrow!"
            : "Your {$this->subscription->plan->name} subscription expires in {$this->daysRemaining} days.";

        return [
            'type' => 'subscription_expiring',
            'title' => 'Subscription Expiring Soon',
            'message' => $message,
            'subscription_id' => $this->subscription->id,
            'plan_name' => $this->subscription->plan->name,
            'expires_at' => $this->subscription->expires_at->toISOString(),
            'days_remaining' => $this->daysRemaining,
            'icon' => 'schedule',
            'color' => '#f59e0b', // Amber warning color
            'action_url' => route('subscriptions.checkout', $this->subscription->plan->slug),
            'action_text' => 'Renew Now'
        ];
    }
}