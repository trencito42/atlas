<?php

namespace App\Notifications;

use App\Models\UserSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionActivated extends Notification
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
            ->subject('Subscription Activated - ' . $this->subscription->plan->name)
            ->greeting('Welcome to Premium!')
            ->line('Your ' . $this->subscription->plan->name . ' subscription is now active!')
            ->line('Subscription Details:')
            ->line('• Plan: ' . $this->subscription->plan->name)
            ->line('• Duration: ' . $this->subscription->plan->formatted_duration)
            ->line('• Expires: ' . $this->subscription->expires_at->format('F j, Y \a\t g:i A'))
            ->when($this->subscription->plan->group_id, function ($mail) {
                return $mail->line('• Group Access: ' . ($this->subscription->plan->group->name ?? 'VIP Group'));
            })
            ->when($this->subscription->plan->badge_id, function ($mail) {
                return $mail->line('• Premium Badge: Unlocked');
            })
            ->when($this->subscription->plan->xp_multiplier > 1, function ($mail) {
                return $mail->line('• XP Boost: ' . $this->subscription->plan->xp_multiplier . 'x multiplier');
            })
            ->line('Thank you for supporting our community!')
            ->action('View My Subscription', route('subscriptions.my'))
            ->line('If you have any questions, please contact our support team.');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'subscription_activated',
            'title' => 'Premium Subscription Activated!',
            'message' => 'Your ' . $this->subscription->plan->name . ' subscription is now active and will expire on ' . $this->subscription->expires_at->format('F j, Y'),
            'subscription_id' => $this->subscription->id,
            'plan_name' => $this->subscription->plan->name,
            'expires_at' => $this->subscription->expires_at->toISOString(),
            'icon' => 'card_membership',
            'color' => $this->subscription->plan->color ?? '#10b981',
            'action_url' => route('subscriptions.my'),
            'action_text' => 'Manage Subscription'
        ];
    }
}