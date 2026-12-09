<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Achievement;

class SteamAchievementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Achievement::updateOrCreate(
            ['name' => 'Steam Connected'],
            [
                'description' => 'Connected your Steam account to your profile',
                'icon' => 'steam',
                'type' => 'automatic',
                'criteria' => json_encode([
                    'type' => 'steam_linked',
                    'required' => true
                ]),
                'points' => 10,
                'is_active' => true,
            ]
        );
        
        $this->command->info('Steam achievement created!');
    }
}
