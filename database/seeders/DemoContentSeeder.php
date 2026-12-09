<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Forum;
use App\Models\Post;
use App\Models\Server;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts and sample content for local development and automated tests.
 * Refuses to run outside the local/testing environments: production admins
 * are created by the installer with an operator-chosen password.
 */
class DemoContentSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoContentSeeder skipped: only runs in local/testing.');

            return;
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => Hash::make('password'), 'email_verified_at' => now()]
        );
        $admin->assignRole('Admin');
        // Attach Administrator group if present
        if (class_exists(\App\Models\Group::class)) {
            $g = \App\Models\Group::where('name', 'Administrator')->first();
            if ($g) {
                $admin->groups()->syncWithoutDetaching([$g->id]);
            }
        }
        // Ensure level is assigned
        if (! $admin->level_id) {
            $admin->assignLevel();
        }

        $member = User::firstOrCreate(
            ['email' => 'member@example.com'],
            ['name' => 'Member', 'password' => Hash::make('password'), 'email_verified_at' => now()]
        );
        $member->assignRole('Member');
        if (class_exists(\App\Models\Group::class)) {
            $g = \App\Models\Group::where('name', 'Member')->first();
            if ($g) {
                $member->groups()->syncWithoutDetaching([$g->id]);
            }
        }
        // Ensure level is assigned
        if (! $member->level_id) {
            $member->assignLevel();
        }

        $general = Forum::firstOrCreate(['name' => 'General'], ['description' => 'Community discussions']);
        $news = Forum::firstOrCreate(['name' => 'Announcements', 'parent_id' => $general->id], ['description' => 'News and updates']);

        $topic = Topic::firstOrCreate([
            'forum_id' => $news->id,
            'user_id' => $admin->id,
            'title' => 'Welcome to '.config('product.community.name'),
        ], [
            'is_sticky' => true,
            'is_locked' => false,
            'views' => 0,
            'last_post_at' => now(),
        ]);
        Post::firstOrCreate([
            'topic_id' => $topic->id,
            'user_id' => $admin->id,
            'content' => 'This is the first post. Have fun!',
        ]);

        Server::firstOrCreate([
            'name' => 'Demo Minecraft',
            'ip' => 'play.example.com',
            'port' => 25565,
            'game_type' => 'minecraft',
        ], ['description' => 'A friendly MC server']);
    }
}
