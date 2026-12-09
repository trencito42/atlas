<?php

namespace App\Providers;

use App\Events\UserActivityEvent;
use App\Listeners\BroadcastNotification;
use App\Listeners\CheckAutoAchievements;
use App\Listeners\CheckAutoAchievementsOnLogin;
use App\Listeners\LogSentMessage;
use App\Listeners\SyncGroupsFromRolesOnLogin;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\Events\NotificationSent;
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

        Login::class => [
            SyncGroupsFromRolesOnLogin::class,
            CheckAutoAchievementsOnLogin::class,
        ],

        SocialiteWasCalled::class => [
            'SocialiteProviders\\Steam\\SteamExtendSocialite@handle',
        ],

        UserActivityEvent::class => [
            CheckAutoAchievements::class,
        ],

        MessageSent::class => [
            LogSentMessage::class,
        ],

        NotificationSent::class => [
            BroadcastNotification::class,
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
