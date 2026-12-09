<?php

namespace App\Console\Commands;

use App\Models\UserSubscription;
use Illuminate\Console\Command;

class ReapplySubscriptionBenefits extends Command
{
    protected $signature = 'subscriptions:reapply-benefits {--user= : Reapply for a single user ID}';

    protected $description = 'Reapply subscription plan benefits (groups, badges, XP multiplier) to users with active subscriptions';

    public function handle(): int
    {
        $query = UserSubscription::with(['user', 'plan'])
            ->where('status', 'active')
            ->where('expires_at', '>', now());

        if ($userId = $this->option('user')) {
            $query->where('user_id', $userId);
        }

        $count = 0;
        $query->chunkById(200, function ($subs) use (&$count) {
            foreach ($subs as $sub) {
                $user = $sub->user;
                $plan = $sub->plan;
                if (! $user || ! $plan) {
                    continue;
                }

                // Groups
                if ($plan->group_id && ! $user->groups()->where('groups.id', $plan->group_id)->exists()) {
                    $user->groups()->attach($plan->group_id);
                }

                // Badges
                if ($plan->badge_id) {
                    $user->badges()->syncWithoutDetaching([$plan->badge_id]);
                }

                // XP multiplier (pick highest across active plans)
                if ($plan->xp_multiplier && $plan->xp_multiplier > 1) {
                    $highest = $user->subscriptions()
                        ->where('status', 'active')
                        ->where('expires_at', '>', now())
                        ->whereHas('plan', function ($q) {
                            $q->where('xp_multiplier', '>', 1);
                        })
                        ->with('plan')
                        ->get()
                        ->max('plan.xp_multiplier');
                    if ($highest) {
                        $user->update(['individual_xp_multiplier' => $highest]);
                    }
                }

                $count++;
            }
        });

        $this->info("Reapplied benefits for {$count} active subscriptions.");

        return Command::SUCCESS;
    }
}
