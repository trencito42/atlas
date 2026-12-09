<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\Level::create([
            'name' => 'Newcomer',
            'min_xp' => 0,
            'max_xp' => 20,
            'color' => '#6b7280',
            'icon' => 'person',
            'sort_order' => 1,
            'is_default' => true,
        ]);

        \App\Models\Level::create([
            'name' => 'Member',
            'min_xp' => 25,
            'max_xp' => 120,
            'color' => '#3b82f6',
            'icon' => 'group',
            'sort_order' => 2,
        ]);

        \App\Models\Level::create([
            'name' => 'Regular',
            'min_xp' => 125,
            'max_xp' => 495,
            'color' => '#10b981',
            'icon' => 'star',
            'sort_order' => 3,
        ]);

        \App\Models\Level::create([
            'name' => 'Veteran',
            'min_xp' => 500,
            'max_xp' => 2495,
            'color' => '#f59e0b',
            'icon' => 'military_tech',
            'sort_order' => 4,
        ]);

        \App\Models\Level::create([
            'name' => 'Expert',
            'min_xp' => 2500,
            'max_xp' => 4995,
            'color' => '#ef4444',
            'icon' => 'local_fire_department',
            'sort_order' => 5,
        ]);

        \App\Models\Level::create([
            'name' => 'Legend',
            'min_xp' => 5000,
            'max_xp' => null,
            'color' => '#8b5cf6',
            'icon' => 'diamond',
            'sort_order' => 6,
        ]);
    }
}
