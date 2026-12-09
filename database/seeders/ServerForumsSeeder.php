<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Server;
use App\Models\Forum;

class ServerForumsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $servers = Server::all();
        
        if ($servers->isEmpty()) {
            $this->command->info('No servers found. Please create servers first.');
            return;
        }

        foreach ($servers as $server) {
            $this->command->info("Creating forums for server: {$server->name}");
            
            // Check if server already has forums
            $existingForums = Forum::where('server_id', $server->id)->count();
            
            if ($existingForums > 0) {
                $this->command->info("Server {$server->name} already has {$existingForums} forums. Skipping...");
                continue;
            }

            // Get the highest sort order for server forums
            $maxSortOrder = Forum::where('server_id', $server->id)->max('sort_order') ?? 0;

            // Create main server forum category
            $mainForum = Forum::create([
                'name' => $server->name,
                'description' => "Main forum for {$server->name} server",
                'server_id' => $server->id,
                'parent_id' => null,
                'sort_order' => $maxSortOrder + 1,
            ]);

            // Create subforums for the server
            $subforums = [
                [
                    'name' => 'General Discussion',
                    'description' => "General discussion about {$server->name}",
                    'sort_order' => 1,
                ],
                [
                    'name' => 'Announcements',
                    'description' => "Official announcements for {$server->name}",
                    'sort_order' => 2,
                ],
                [
                    'name' => 'Bug Reports',
                    'description' => "Report bugs and issues on {$server->name}",
                    'sort_order' => 3,
                ],
                [
                    'name' => 'Suggestions',
                    'description' => "Suggest improvements for {$server->name}",
                    'sort_order' => 4,
                ],
                [
                    'name' => 'Player Reports',
                    'description' => "Report players on {$server->name}",
                    'sort_order' => 5,
                ],
            ];

            foreach ($subforums as $subforumData) {
                Forum::create([
                    'name' => $subforumData['name'],
                    'description' => $subforumData['description'],
                    'server_id' => $server->id,
                    'parent_id' => $mainForum->id,
                    'sort_order' => $subforumData['sort_order'],
                ]);
            }

            $this->command->info("Created main forum and " . count($subforums) . " subforums for {$server->name}");
        }

        $this->command->info('Server forums seeding completed!');
    }
}