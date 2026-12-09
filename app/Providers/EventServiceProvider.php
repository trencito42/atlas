<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use SocialiteProviders\Manager\SocialiteWasCalled;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        \Illuminate\Auth\Events\Login::class => [
            \App\Listeners\CheckSourcebansOnLogin::class,
            \App\Listeners\SyncGroupsFromRolesOnLogin::class,
            \App\Listeners\CheckAutoAchievementsOnLogin::class,
        ],

        SocialiteWasCalled::class => [
            'SocialiteProviders\\Steam\\SteamExtendSocialite@handle',
        ],

        \App\Events\UserActivityEvent::class => [
            \App\Listeners\CheckAutoAchievements::class,
        ],
        
        \Illuminate\Mail\Events\MessageSent::class => [
            \App\Listeners\LogSentMessage::class,
        ],
        \Illuminate\Mail\Events\MessageFailed::class => [
            \App\Listeners\LogFailedMessage::class,
        ],
        
        \Illuminate\Notifications\Events\NotificationSent::class => [
            \App\Listeners\BroadcastNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
