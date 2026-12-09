<?php

namespace App\Listeners;

use App\Events\NotificationReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Queue\InteractsWithQueue;

class BroadcastNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(NotificationSent $event): void
    {
        if ($event->channel === 'database' && isset($event->notifiable) && method_exists($event->notifiable, 'getKey')) {
            // Get the most recent notification for this user
            $notification = $event->notifiable->notifications()->latest()->first();
            
            if ($notification) {
                event(new NotificationReceived($notification, $event->notifiable));
            }
        }
    }
}