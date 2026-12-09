<?php

namespace Database\Seeders;

use App\Models\ChatRoom;
use App\Models\User;
use Illuminate\Database\Seeder;

class DefaultChatRoomSeeder extends Seeder
{
    public function run(): void
    {
        // Get the first admin user to create the room
        $admin = User::whereHas('groups', function ($query) {
            $query->where('name', 'Administrator');
        })->first();

        if (! $admin) {
            // If no admin, get first user
            $admin = User::first();
        }

        if (! $admin) {
            $this->command->info('No users found. Cannot create default chat room.');

            return;
        }

        // Check if a main room already exists
        if (ChatRoom::where('slug', 'main')->exists()) {
            $this->command->info('Main chat room already exists.');

            return;
        }

        // Create the main chat room
        ChatRoom::create([
            'name' => 'Main Chat',
            'slug' => 'main',
            'is_private' => false,
            'created_by' => $admin->id,
            'permissions' => null, // Public room - no special permissions required
        ]);

        $this->command->info('Default chat room created successfully.');
    }
}
