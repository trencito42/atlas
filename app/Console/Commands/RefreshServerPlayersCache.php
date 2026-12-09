<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class RefreshServerPlayersCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'server:refresh-players-cache {--clear : Clear the cache instead of refreshing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh the server players cache to improve forums page performance';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('clear')) {
            $this->clearCache();
            return;
        }
        
        $this->info('Refreshing server players cache...');
        
        try {
            // Call the API endpoint to populate cache
            $response = Http::timeout(30)->get(url('/api/server-players'));
            
            if ($response->successful()) {
                $data = $response->json();
                $totalPlayers = $data['total_players'] ?? 0;
                $totalServers = count($data['servers'] ?? []);
                
                $this->info("✅ Cache refreshed successfully!");
                $this->line("   - {$totalServers} servers processed");
                $this->line("   - {$totalPlayers} total players online");
                $this->line("   - Cache valid for 10 minutes");
            } else {
                $this->error("❌ Failed to refresh cache: HTTP {$response->status()}");
                return 1;
            }
        } catch (\Exception $e) {
            $this->error("❌ Failed to refresh cache: {$e->getMessage()}");
            return 1;
        }
        
        return 0;
    }
    
    private function clearCache()
    {
        $this->info('Clearing server players cache...');
        
        // Clear all related cache keys
        $cacheKeys = [
            'api_server_players_*',
            'server_players_backup_*',
            'forums_server_players_*'
        ];
        
        foreach ($cacheKeys as $pattern) {
            // Laravel doesn't support wildcard deletion, so we'll clear common variants
            $variants = [
                str_replace('*', md5('default'), $pattern),
                str_replace('*', md5('6_0'), $pattern),
                str_replace('*', md5('12_0'), $pattern),
            ];
            
            foreach ($variants as $key) {
                Cache::forget($key);
            }
        }
        
        // Also clear the main cache
        Cache::forget('api_server_players_' . md5(serialize([6, 0])));
        
        $this->info('✅ Cache cleared successfully!');
    }
}
