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

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoContentSeeder::class);
        }
    }
}
