<?php

namespace App\Console\Commands;

use App\Models\UserSubscription;
use App\Notifications\SubscriptionExpiringWarning;
use App\Notifications\SubscriptionExpired;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckSubscriptionExpirations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:check-expirations {--dry-run : Show what would be done without sending notifications}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for expiring and expired subscriptions and send notifications';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $now = now();
        
        $this->info('Checking subscription expirations...');
        
        // Check for subscriptions expiring in 7 days
        $expiring7Days = UserSubscription::with(['user', 'plan'])
            ->where('status', 'active')
            ->whereBetween('expires_at', [$now->copy()->addDays(6), $now->copy()->addDays(7)])
            ->get();

        // Check for subscriptions expiring in 3 days  
        $expiring3Days = UserSubscription::with(['user', 'plan'])
            ->where('status', 'active')
            ->whereBetween('expires_at', [$now->copy()->addDays(2), $now->copy()->addDays(3)])
            ->get();

        // Check for subscriptions expiring in 1 day
        $expiring1Day = UserSubscription::with(['user', 'plan'])
            ->where('status', 'active')
            ->whereBetween('expires_at', [$now->copy()->addDay(), $now->copy()->addDays(1)->endOfDay()])
            ->get();

        // Check for expired subscriptions that haven't been marked as expired
        $expired = UserSubscription::with(['user', 'plan'])
            ->where('status', 'active')
            ->where('expires_at', '<=', $now)
            ->get();

        $totalNotifications = 0;

        // Send 7-day warnings
        foreach ($expiring7Days as $subscription) {
            if ($this->shouldSendReminder($subscription, 7)) {
                if ($dryRun) {
                    $this->line("Would send 7-day reminder to {$subscription->user->name} for {$subscription->plan->name}");
                } else {
                    try {
                        $subscription->user->notify(new SubscriptionExpiringWarning($subscription, 7));
                        $this->markReminderSent($subscription, 7);
                        $totalNotifications++;
                    } catch (\Throwable $e) {
                        $this->error("Failed to send 7-day reminder to {$subscription->user->name}: {$e->getMessage()}");
                        Log::error('Failed to send 7-day subscription reminder', [
                            'subscription_id' => $subscription->id,
                            'user_id' => $subscription->user_id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
        }

        // Send 3-day warnings
        foreach ($expiring3Days as $subscription) {
            if ($this->shouldSendReminder($subscription, 3)) {
                if ($dryRun) {
                    $this->line("Would send 3-day reminder to {$subscription->user->name} for {$subscription->plan->name}");
                } else {
                    try {
                        $subscription->user->notify(new SubscriptionExpiringWarning($subscription, 3));
                        $this->markReminderSent($subscription, 3);
                        $totalNotifications++;
                    } catch (\Throwable $e) {
                        $this->error("Failed to send 3-day reminder to {$subscription->user->name}: {$e->getMessage()}");
                        Log::error('Failed to send 3-day subscription reminder', [
                            'subscription_id' => $subscription->id,
                            'user_id' => $subscription->user_id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
        }

        // Send 1-day warnings
        foreach ($expiring1Day as $subscription) {
            if ($this->shouldSendReminder($subscription, 1)) {
                if ($dryRun) {
                    $this->line("Would send 1-day reminder to {$subscription->user->name} for {$subscription->plan->name}");
                } else {
                    try {
                        $subscription->user->notify(new SubscriptionExpiringWarning($subscription, 1));
                        $this->markReminderSent($subscription, 1);
                        $totalNotifications++;
                    } catch (\Throwable $e) {
                        $this->error("Failed to send 1-day reminder to {$subscription->user->name}: {$e->getMessage()}");
                        Log::error('Failed to send 1-day subscription reminder', [
                            'subscription_id' => $subscription->id,
                            'user_id' => $subscription->user_id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
        }

        // Handle expired subscriptions
        foreach ($expired as $subscription) {
            if ($dryRun) {
                $this->line("Would expire subscription for {$subscription->user->name} - {$subscription->plan->name}");
            } else {
                try {
                    // Mark as expired
                    $subscription->update(['status' => 'expired']);
                    
                    $plan = $subscription->plan;
                    $user = $subscription->user;
                    
                    // Remove groups and badges properly (like cancelSubscription does)
                    if ($plan->group_id) {
                        // Only remove the group if user doesn't have other active subscriptions with the same group
                        $otherActiveWithSameGroup = $user->subscriptions()
                            ->whereNot('id', $subscription->id)
                            ->where('status', 'active')
                            ->whereHas('plan', function($query) use ($plan) {
                                $query->where('group_id', $plan->group_id);
                            })
                            ->exists();
                            
                        if (!$otherActiveWithSameGroup) {
                            $user->groups()->detach($plan->group_id);
                        }
                    }
                    
                    if ($plan->badge_id) {
                        // Only remove the badge if user doesn't have other active subscriptions with the same badge
                        $otherActiveWithSameBadge = $user->subscriptions()
                            ->whereNot('id', $subscription->id)
                            ->where('status', 'active')
                            ->whereHas('plan', function($query) use ($plan) {
                                $query->where('badge_id', $plan->badge_id);
                            })
                            ->exists();
                            
                        // Also check if the badge was manually assigned by admin
                        $manuallyAssigned = $user->badges()
                            ->wherePivot('badge_id', $plan->badge_id)
                            ->wherePivot('awarded_by', '!=', null)
                            ->exists();
                            
                        if (!$otherActiveWithSameBadge && !$manuallyAssigned) {
                            $user->badges()->detach($plan->badge_id);
                        }
                    }
                    
                    // Reset XP multiplier if this was the only subscription providing it
                    if ($plan->xp_multiplier && $plan->xp_multiplier > 1) {
                        $hasOtherMultiplierSubscription = $user->subscriptions()
                            ->whereNot('id', $subscription->id)
                            ->where('status', 'active')
                            ->whereHas('plan', function($query) {
                                $query->where('xp_multiplier', '>', 1);
                            })
                            ->exists();
                            
                        if (!$hasOtherMultiplierSubscription) {
                            // Reset XP multiplier to default (1.0)
                            // This would need to be implemented based on your XP system
                        }
                    }
                    
                    // Send expiration notification
                    $user->notify(new SubscriptionExpired($subscription));
                    $totalNotifications++;
                    
                    $this->info("Expired subscription for {$subscription->user->name} - {$subscription->plan->name}");
                } catch (\Throwable $e) {
                    $this->error("Failed to expire subscription for {$subscription->user->name}: {$e->getMessage()}");
                    Log::error('Failed to expire subscription', [
                        'subscription_id' => $subscription->id,
                        'user_id' => $subscription->user_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        if ($dryRun) {
            $this->info("Dry run completed. Would have sent {$totalNotifications} notifications and expired " . count($expired) . " subscriptions.");
        } else {
            $this->info("Completed. Sent {$totalNotifications} notifications and expired " . count($expired) . " subscriptions.");
        }

        // Summary
        $this->table(['Type', 'Count'], [
            ['7-day warnings', count($expiring7Days)],
            ['3-day warnings', count($expiring3Days)],
            ['1-day warnings', count($expiring1Day)],
            ['Expired', count($expired)],
        ]);

        return Command::SUCCESS;
    }

    /**
     * Check if we should send a reminder for this subscription
     */
    private function shouldSendReminder(UserSubscription $subscription, int $days): bool
    {
        // Check if we've already sent this reminder
        $reminderData = $subscription->reminder_data ?? [];
        return !in_array($days, $reminderData);
    }

    /**
     * Mark that we've sent a reminder for this subscription
     */
    private function markReminderSent(UserSubscription $subscription, int $days): void
    {
        $reminderData = $subscription->reminder_data ?? [];
        $reminderData[] = $days;
        $subscription->update(['reminder_data' => array_unique($reminderData)]);
    }
}