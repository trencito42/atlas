<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserSubscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;

class ApplyGiftSubscriptionPerks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:apply-gift-perks {--dry-run : Show what would be updated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Apply missing perks (groups, badges, XP multipliers) to existing gifted subscriptions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->info('🔍 DRY RUN MODE - No changes will be made');
        }

        $this->info('🎁 Finding gifted subscriptions...');

        // Find all active subscriptions that were gifts
        $giftedSubscriptions = UserSubscription::where('status', 'active')
            ->where('payment_provider', 'gift')
            ->with(['user', 'plan'])
            ->get();

        if ($giftedSubscriptions->isEmpty()) {
            $this->info('✅ No gifted subscriptions found.');
            return;
        }

        $this->info("📊 Found {$giftedSubscriptions->count()} gifted subscriptions to process");

        $updated = 0;
        
        foreach ($giftedSubscriptions as $subscription) {
            $user = $subscription->user;
            $plan = $subscription->plan;
            
            $this->line("👤 Processing {$user->name} - {$plan->name}");
            
            $changes = [];

            // Check and apply group membership
            if ($plan->group_id) {
                if (!$user->groups->contains($plan->group_id)) {
                    $changes[] = "Add to group ID {$plan->group_id}";
                    if (!$dryRun) {
                        $user->groups()->attach($plan->group_id);
                    }
                }
            }

            // Check and apply badge
            if ($plan->badge_id) {
                if (!$user->badges->contains($plan->badge_id)) {
                    $changes[] = "Add badge ID {$plan->badge_id}";
                    if (!$dryRun) {
                        $user->badges()->syncWithoutDetaching([$plan->badge_id]);
                    }
                }
            }

            // Check and apply XP multiplier
            if ($plan->xp_multiplier && $plan->xp_multiplier > 1) {
                if ($user->individual_xp_multiplier != $plan->xp_multiplier) {
                    $changes[] = "Set XP multiplier to {$plan->xp_multiplier}";
                    if (!$dryRun) {
                        $user->update(['individual_xp_multiplier' => $plan->xp_multiplier]);
                    }
                }
            }

            if (!empty($changes)) {
                $updated++;
                $this->info("   ✅ " . implode(', ', $changes));
            } else {
                $this->line("   ⏭️  Already has all perks");
            }
        }

        if ($dryRun) {
            $this->info("🔍 DRY RUN COMPLETE: {$updated} subscriptions would be updated");
            $this->info("💡 Run without --dry-run to apply changes");
        } else {
            $this->info("✅ COMPLETE: Updated {$updated} gifted subscriptions with missing perks");
        }

        return 0;
    }
}
