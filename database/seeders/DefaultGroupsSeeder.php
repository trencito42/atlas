<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DefaultGroupsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'name' => 'Administrator',
                'color' => '#ef4444',
                'priority' => 100,
                'description' => 'Full system administrators',
                // Every permission defined in config/permissions.php (all
                // sections except the hierarchy map), plus category wildcards.
                'permissions' => array_values(array_unique(array_merge(
                    collect(config('permissions', []))
                        ->except('hierarchy')
                        ->filter(fn ($list) => is_array($list) && array_is_list($list))
                        ->flatten()
                        ->filter(fn ($p) => is_string($p))
                        ->all(),
                    ['access_category_*', 'moderate_category_*']
                ))),
            ],
            [
                'name' => 'Moderator',
                'color' => '#6366f1',
                'priority' => 80,
                'description' => 'Forum moderators',
                'permissions' => [
                    'create_topics', 'create_posts', 'edit_posts', 'delete_posts', 'lock_topics', 'move_posts',
                    'send_private_messages', 'upload_avatars', 'upload_covers',
                    'view_chat', 'send_chat', 'moderate_chat',
                    'access_category_*', 'moderate_category_*',
                    'can_mention_users',
                ],
            ],
            [
                'name' => 'Premium',
                'color' => '#f59e0b',
                'priority' => 60,
                'description' => 'Premium members',
                'permissions' => [
                    'create_topics', 'create_posts', 'edit_posts',
                    'send_private_messages', 'upload_avatars', 'upload_covers',
                    'view_chat', 'send_chat',
                    'can_mention_users',
                ],
            ],
            [
                'name' => 'Member',
                'color' => '#22c55e',
                'priority' => 50,
                'description' => 'Default registered users',
                'permissions' => [
                    'create_topics', 'create_posts', 'send_private_messages', 'upload_avatars',
                    'view_chat', 'send_chat',
                    'can_mention_users',
                ],
            ],
            [
                'name' => 'Banned',
                'color' => '#9ca3af',
                'priority' => 10,
                'description' => 'Restricted users',
                'permissions' => [],
            ],
        ];

        foreach ($defaults as $g) {
            Group::updateOrCreate(['name' => $g['name']], [
                'slug' => Str::slug($g['name']),
                'color' => $g['color'],
                'priority' => $g['priority'],
                'description' => $g['description'],
                'permissions' => $g['permissions'],
            ]);
        }
    }
}
