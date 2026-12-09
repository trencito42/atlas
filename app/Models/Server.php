<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Server extends Model
{
    use HasFactory;

    protected $fillable = [
        'name','ip','port','game_type','description','image',
        // Per-server SourceBans++ DB credentials
        'sb_db_host','sb_db_port','sb_db_database','sb_db_username','sb_db_password','sb_db_prefix','sb_sid',
        // Per-server CS 1.6 UltimateStats DB credentials
        'cs16_db_host','cs16_db_port','cs16_db_database','cs16_db_username','cs16_db_password',
        'cs16_tbl_stats','cs16_tbl_weapons','cs16_tbl_maps',
        // RCON fields
        'rcon_password','rcon_port','rcon_enabled','last_rcon_check','rcon_status',
    ];

    protected $hidden = [
        'sb_db_password',
        'cs16_db_password',
        'rcon_password',
    ];

    protected $casts = [
        'sb_db_port' => 'integer',
        'cs16_db_port' => 'integer',
        'rcon_port' => 'integer',
        'rcon_enabled' => 'boolean',
        'last_rcon_check' => 'datetime',
        // Encrypt at rest (Laravel 10+ encrypted cast)
        'sb_db_password' => 'encrypted',
        'cs16_db_password' => 'encrypted',
    ];

    public function stats(): HasMany
    {
        return $this->hasMany(ServerStat::class);
    }

    public function latestStat(): HasOne
    {
        return $this->hasOne(ServerStat::class)->latestOfMany('queried_at');
    }

    public function forums(): HasMany
    {
        return $this->hasMany(Forum::class);
    }
    
    public function presence(): HasMany
    {
        return $this->hasMany(ServerPresence::class);
    }
    
    public function onlinePlayers(): HasMany
    {
        return $this->hasMany(ServerPresence::class)->where('is_online', true);
    }
    
    /**
     * Get most played maps for this server based on ping history.
     * 
     * @param int $limit Number of maps to return
     * @return array Array of maps with names and counts
     */
    public function getMostPlayedMaps(int $limit = 4): array
    {
        $maps = $this->stats()
            ->whereNotNull('map')
            ->where('map', '!=', '')
            ->select('map', \DB::raw('COUNT(*) as count'))
            ->groupBy('map')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();
            
        $result = [];
        
        foreach ($maps as $map) {
            // Get a simplified map name for image
            $imageCode = $this->simplifyMapName($map->map);
            
            $result[] = [
                'name' => $map->map,
                'rounds' => $map->count * 10, // Approximation: each ping record represents ~10 rounds
                'image' => $imageCode
            ];
        }
        
        return $result;
    }
    
    /**
     * Simplify map name for image reference
     */
    private function simplifyMapName(string $mapName): string
    {
        // Remove prefixes like de_, cs_, etc.
        $simplified = preg_replace('/^(de|cs|as|he|ka|fy|awp|aim|am|gg|scoutzknivez|35hp|1hp|ar)_/', '', strtolower($mapName));
        
        // Common CS map names
        $commonMaps = [
            'dust2' => 'dust2',
            'dust' => 'dust',
            'inferno' => 'inferno',
            'inferno2se' => 'inferno',
            'nuke' => 'nuke',
            'train' => 'train',
            'cbble' => 'cbble',
            'italy' => 'italy',
            'office' => 'office',
            'cache' => 'cache',
            'mirage' => 'mirage',
            'aztec' => 'aztec',
            'vertigo' => 'vertigo',
            'assault' => 'assault',
            'militia' => 'militia',
            'shoots' => 'generic',
            'deagle_complex' => 'generic'
        ];
        
        return $commonMaps[$simplified] ?? 'generic';
    }
}
