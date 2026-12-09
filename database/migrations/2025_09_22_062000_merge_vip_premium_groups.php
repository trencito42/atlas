<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Group;
use App\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        // Find both VIP and Premium groups
        $vipGroup = Group::where('name', 'VIP')->first();
        $premiumGroup = Group::where('name', 'Premium')->first();
        
        if ($vipGroup && $premiumGroup) {
            // Merge users from Premium group to VIP group
            $premiumUsers = $premiumGroup->users;
            foreach ($premiumUsers as $user) {
                // Add user to VIP group if not already there
                $vipGroup->users()->syncWithoutDetaching([$user->id]);
                // Remove from Premium group
                $premiumGroup->users()->detach($user->id);
            }
            
            // Delete the Premium group
            $premiumGroup->delete();
            
            echo "Merged Premium group into VIP group\n";
        } elseif ($premiumGroup && !$vipGroup) {
            // Rename Premium to VIP
            $premiumGroup->update(['name' => 'VIP']);
            echo "Renamed Premium group to VIP\n";
        }
        
        // Ensure VIP group has proper settings
        $vipGroup = Group::where('name', 'VIP')->first();
        if ($vipGroup) {
            $vipGroup->update([
                'color' => '#f59e0b',
                'priority' => 60,
                'description' => 'Supporters and VIP members',
                'permissions' => [
                    'create_topics','create_posts','edit_posts',
                    'send_private_messages','upload_avatars','upload_covers',
                    'view_chat','send_chat',
                ]
            ]);
            echo "Updated VIP group settings\n";
        }
    }

    public function down(): void
    {
        // This migration is not reversible as it involves data merging
        // If needed, manually recreate the Premium group
    }
};
