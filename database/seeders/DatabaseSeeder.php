<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Reference data every installation needs. Creates no user accounts.
 * Demo users and sample content live in DemoContentSeeder (local/testing only).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Admin', 'Moderator', 'Member'] as $role) {
            Role::findOrCreate($role);
        }

        $this->call([
            DefaultGroupsSeeder::class,
            CosmeticsSeeder::class,
            BanBypassPermissionSeeder::class,
            LevelSeeder::class,
            DefaultChatRoomSeeder::class,
        ]);

        // The installer turns demo content off; demo users never exist outside local/testing.
        if (app()->environment(['local', 'testing']) && config('platform.seed_demo_content', true)) {
            $this->call(DemoContentSeeder::class);
        }
    }
}
