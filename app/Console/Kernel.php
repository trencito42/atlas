<?php

namespace App\Console;

use App\Jobs\PingServersJob;
use App\Platform\Health\HealthChecker;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Cache;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Heartbeat for Admin → System health (proves cron runs schedule:run).
        $schedule->call(fn () => Cache::forever(HealthChecker::SCHEDULER_HEARTBEAT, time()))
            ->name('platform-heartbeat')->everyMinute();

        // Applies security/patch releases only if the admin enabled automatic updates.
        $schedule->command('platform:update --auto')->dailyAt('04:17')->withoutOverlapping()->onOneServer();

        // Ping servers every minute; direct call avoids queue worker requirement
        $schedule->call([new PingServersJob, 'handle'])
            ->name('ping-servers')
            ->everyMinute()
            ->withoutOverlapping();

        // Detect players on servers every 2 minutes
        $schedule->command('servers:detect-players --queue')
            ->name('detect-server-players')
            ->everyTwoMinutes()
            ->withoutOverlapping();

        // Refresh server players cache for forums widget every 5 minutes
        $schedule->command('server:refresh-players-cache')
            ->name('refresh-server-players-cache')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // Generate sitemap daily
        $schedule->command('sitemap:generate')
            ->name('generate-sitemap')
            ->daily()
            ->withoutOverlapping();

        // Check subscription expirations daily
        $schedule->command('subscriptions:check-expirations')
            ->name('check-subscription-expirations')
            ->daily()
            ->withoutOverlapping();

        // Nightly reapply of subscription benefits to catch plan updates
        $schedule->command('subscriptions:reapply-benefits')
            ->name('reapply-subscription-benefits')
            ->dailyAt('03:30')
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
