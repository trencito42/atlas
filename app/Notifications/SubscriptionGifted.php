<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\SubscriptionPlan;
use App\Models\User;

class SubscriptionGifted extends Notification
{
    use Queueable;

    public $plan;
    public $subscriptionType;
    public $durationDays;
    public $giftedBy;
    public $message;

    /**
     * Create a new notification instance.
     */
    public function __construct(SubscriptionPlan $plan, string $subscriptionType, int $durationDays, User $giftedBy, ?string $message = null)
    {
        $this->plan = $plan;
        $this->subscriptionType = $subscriptionType;
        $this->durationDays = $durationDays;
        $this->giftedBy = $giftedBy;
        $this->message = $message;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('🎁 You\'ve received a subscription gift!')
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('Great news! You\'ve received a subscription gift from ' . $this->giftedBy->name . '!')
            ->line('**Subscription Plan:** ' . $this->plan->name)
            ->line('**Duration:** ' . $this->durationDays . ' days');

        if ($this->subscriptionType === 'extended') {
            $mail->line('Your existing subscription has been extended by ' . $this->durationDays . ' days!');
        } else {
            $mail->line('You now have access to all premium features for ' . $this->durationDays . ' days!');
        }

        if ($this->message) {
            $mail->line('**Personal Message:** "' . $this->message . '"');
        }

        $mail->action('View My Subscriptions', route('subscriptions.my'))
            ->line('Thank you for being part of our community!');

        return $mail;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'subscription_gifted',
            'plan_name' => $this->plan->name,
            'subscription_type' => $this->subscriptionType,
            'duration_days' => $this->durationDays,
            'gifted_by' => $this->giftedBy->name,
            'gifted_by_id' => $this->giftedBy->id,
            'message' => $this->message,
            'title' => '🎁 Subscription Gift Received!',
            'content' => ($this->subscriptionType === 'extended' ? 'Extended' : 'Received') . ' ' . $this->plan->name . ' for ' . $this->durationDays . ' days from ' . $this->giftedBy->name,
        ];
    }
}