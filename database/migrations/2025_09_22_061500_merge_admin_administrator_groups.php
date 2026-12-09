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
        // Find both Admin and Administrator groups
        $adminGroup = Group::where('name', 'Admin')->first();
        $administratorGroup = Group::where('name', 'Administrator')->first();
        
        if ($adminGroup && $administratorGroup) {
            // Merge users from Admin group to Administrator group
            $adminUsers = $adminGroup->users;
            foreach ($adminUsers as $user) {
                // Add user to Administrator group if not already there
                $administratorGroup->users()->syncWithoutDetaching([$user->id]);
                // Remove from Admin group
                $adminGroup->users()->detach($user->id);
            }
            
            // Delete the Admin group
            $adminGroup->delete();
            
            echo "Merged Admin group into Administrator group\n";
        } elseif ($adminGroup && !$administratorGroup) {
            // Rename Admin to Administrator
            $adminGroup->update(['name' => 'Administrator']);
            echo "Renamed Admin group to Administrator\n";
        }
        
        // Ensure Administrator group has proper permissions
        $administratorGroup = Group::where('name', 'Administrator')->first();
        if ($administratorGroup) {
            $administratorGroup->update([
                'permissions' => array_merge(
                    config('permissions.forum'),
                    config('permissions.general'),
                    config('permissions.chat'),
                    config('permissions.status'),
                    config('permissions.user_management'),
                    ['access_category_*', 'moderate_category_*']
                ),
                'priority' => 100,
                'color' => '#ef4444',
                'description' => 'Full system administrators'
            ]);
            echo "Updated Administrator group permissions\n";
        }
    }

    public function down(): void
    {
        // This migration is not reversible as it involves data merging
        // If needed, manually recreate the Admin group
    }
};
