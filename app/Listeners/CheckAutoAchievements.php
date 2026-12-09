<?php

namespace App\Listeners;

use App\Events\UserActivityEvent;
use App\Services\AchievementService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class CheckAutoAchievements implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct(private AchievementService $achievementService)
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(UserActivityEvent $event): void
    {
        // Check for automatic achievements
        $awarded = $this->achievementService->checkAutoAchievements($event->user);
        
        // Could add notification logic here in the future
        if (!empty($awarded)) {
            // Log or notify about awarded achievements
            foreach ($awarded as $achievement) {
                // Could send notification to user about new achievement
            }
        }
    }
}