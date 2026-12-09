<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SubscriptionPlan;
use App\Models\Group;

class SubscriptionPlansSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Find the VIP group to associate with premium plans
        $vipGroup = Group::where('name', 'VIP')->first();
        $vipGroupId = $vipGroup->id ?? null;

        // Define the two plans
        $plans = [
            // Forum plan
            [
                'name' => 'Forum Premium',
                'slug' => 'forum-premium',
                'description' => 'Enhance your forum experience with extended privileges and customization options.',
                'price' => 4.99,
                'currency' => 'USD',
                'duration_days' => 30,
                'color' => '#f59e0b',
                'icon' => 'forum',
                'group_id' => $vipGroupId,
                'xp_multiplier' => 1.5,
                'features' => [
                    'Extended profile customization',
                    'Exclusive forum badges',
                    'Premium avatar frames',
                    'Longer status updates (up to 5000 characters)',
                    'Priority support',
                    'Ad-free experience',
                    '1.5x XP multiplier',
                ],
                'server_benefits' => null,
                'sort_order' => 10,
                'is_active' => true
            ],
            
            // All-access plan
            [
                'name' => 'Full Access Bundle',
                'slug' => 'full-access',
                'description' => 'Get premium benefits on both forums and game servers with exclusive perks and priority access.',
                'price' => 9.99,
                'currency' => 'USD',
                'duration_days' => 30,
                'color' => '#8B5CF6',
                'icon' => 'diamond',
                'group_id' => $vipGroupId,
                'xp_multiplier' => 2.0,
                'features' => [
                    'All Forum Premium features',
                    'Exclusive profile cosmetics',
                    'Premium avatar frames',
                    'Extended status updates (up to 10000 characters)',
                    'Custom title colors',
                    'Priority support',
                    'Ad-free experience',
                    '2x XP multiplier'
                ],
                'server_benefits' => [
                    'Reserved server slots',
                    'Access to VIP-only servers',
                    'Custom in-game tags',
                    'Extended gameplay features',
                    'Vote priority for maps and modes',
                    'Extended weapon customization'
                ],
                'sort_order' => 20,
                'is_active' => true
            ]
        ];

        // Create or update plans
        foreach ($plans as $planData) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $planData['slug']],
                $planData
            );
        }
    }
}