<?php

namespace App\Listeners;

use App\Services\AchievementService;
use Illuminate\Auth\Events\Login;

class CheckAutoAchievementsOnLogin
{
    public function handle(Login $event): void
    {
        try {
            /** @var AchievementService $service */
            $service = app(AchievementService::class);
            $service->checkAutoAchievements($event->user);

            // Record daily login for XP tracking
            $event->user->recordDailyLogin();
        } catch (\Throwable $e) {
            // swallow to avoid impacting login flow
            \Log::warning('CheckAutoAchievementsOnLogin failed', [
                'user_id' => $event->user->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

