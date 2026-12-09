<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class BanBypassPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create bypass_site_ban permission if it doesn't exist
        $permission = Permission::firstOrCreate(['name' => 'bypass_site_ban']);

        // Assign to Admin role
        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($permission);
        }

        // Assign to Moderator role
        $moderatorRole = Role::where('name', 'Moderator')->first();
        if ($moderatorRole) {
            $moderatorRole->givePermissionTo($permission);
        }

        // Assign to any other roles that should bypass ban (e.g., Community Manager, Support Staff)
        $otherRoles = ['Community Manager', 'Support Staff'];
        foreach ($otherRoles as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permission);
            }
        }

        $this->command->info('Ban bypass permission has been created and assigned to appropriate roles.');
    }
}
