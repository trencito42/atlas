<?php

namespace Database\Seeders;

use App\Models\Cosmetic;
use Illuminate\Database\Seeder;

class CosmeticsSeeder extends Seeder
{
    public function run(): void
    {
        // Avatar Frames
        $frames = [
            [
                'slug' => 'emerald-glow-frame',
                'name' => 'Emerald Glow Frame',
                'rarity' => 'rare',
                'style' => 'ring-2 ring-emerald-400/70 shadow-[0_0_12px_rgba(16,185,129,0.65)] backdrop-blur-sm',
            ],
            [
                'slug' => 'gold-prestige-frame',
                'name' => 'Gold Prestige Frame',
                'rarity' => 'epic',
                'style' => 'ring-2 ring-amber-300 shadow-[0_0_14px_rgba(252,211,77,0.55)] bg-gradient-to-br from-amber-500/20 to-yellow-300/10',
            ],
            [
                'slug' => 'neon-cyan-frame',
                'name' => 'Neon Cyan Frame',
                'rarity' => 'legendary',
                'style' => 'ring-2 ring-cyan-300 shadow-[0_0_18px_rgba(34,211,238,0.75)] animate-pulse',
            ],
            [
                'slug' => 'inferno-frame',
                'name' => 'Inferno Frame',
                'rarity' => 'legendary',
                // Raw CSS example (semicolon triggers inline style)
                'style' => 'background:linear-gradient(140deg,#7f1d1d,#b45309);padding:6px;border-radius:1.5rem;box-shadow:0 0 14px rgba(244,63,94,0.5),0 0 30px rgba(217,119,6,0.35);',
            ],
        ];

        foreach ($frames as $f) {
            Cosmetic::firstOrCreate(
                ['slug' => $f['slug']],
                [
                    'type' => 'avatar_frame',
                    'name' => $f['name'],
                    'rarity' => $f['rarity'],
                    'image_path' => null,
                    'data' => ['style' => $f['style']],
                    'price' => 0,
                ]
            );
        }

        // Profile Backgrounds
        Cosmetic::firstOrCreate(
            ['slug' => 'grid-dark-bg'],
            [
                'type' => 'profile_background',
                'name' => 'Dark Grid Background',
                'rarity' => 'common',
                'image_path' => null,
                'data' => [
                    'class' => 'profile-bg-grid-dark',
                ],
                'price' => 0,
            ]
        );

        Cosmetic::firstOrCreate(
            ['slug' => 'stars-parallax-bg'],
            [
                'type' => 'profile_background',
                'name' => 'Stars Parallax',
                'rarity' => 'rare',
                'image_path' => null,
                'data' => [
                    'class' => 'profile-bg-stars',
                ],
                'price' => 0,
            ]
        );
    }
}
