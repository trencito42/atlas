<?php

namespace App\Console\Commands;

use App\Services\Plan\PlanDatabaseService;
use App\Services\Plan\MinecraftPlanService;
use App\Models\Server;
use Illuminate\Console\Command;

class TestPlanIntegration extends Command
{
    protected $signature = 'plan:test {server_id?}';
    
    protected $description = 'Test Plan Player Analytics integration and display sample data';

    public function handle()
    {
        $this->info('🎮 Testing Plan Player Analytics Integration...');
        $this->newLine();

        // Test database connection
        $this->info('📊 Testing Plan Database Connection...');
        $planDb = new PlanDatabaseService();
        
        if (!$planDb->isConnected()) {
            $this->error('❌ Cannot connect to Plan database');
            $this->error('Check database configuration in config/plan.php');
            return 1;
        }
        
        $this->info('✅ Plan database connection successful');
        
        // Check if database has data
        if (!$planDb->hasData()) {
            $this->warn('⚠️  Plan database is empty (no tables found)');
            $this->info('This is expected if Plan plugin is not yet configured on the Minecraft server.');
            $this->newLine();
            $this->info('📋 Next Steps:');
            $this->info('1. Install Plan Player Analytics plugin on your Minecraft server');
            $this->info('2. Configure MySQL connection using the credentials in config/plan.php');
            $this->info('3. Restart the Minecraft server to generate database schema');
            $this->info('4. See PLAN_SETUP_GUIDE.md for detailed instructions');
            return 0;
        }
        
        $this->info('✅ Plan database has data - fetching statistics...');
        $this->newLine();

        // Find Minecraft server to test with
        $serverId = $this->argument('server_id');
        if ($serverId) {
            $server = Server::find($serverId);
            if (!$server) {
                $this->error("Server with ID {$serverId} not found");
                return 1;
            }
        } else {
            $server = Server::where('game_type', 'minecraft')->first();
            if (!$server) {
                $this->warn('No Minecraft servers found - creating test scenario');
                $server = new Server(['id' => 0, 'name' => 'Test Server', 'game_type' => 'minecraft']);
            }
        }

        $this->info("🎯 Testing with server: {$server->name}");
        $this->newLine();

        // Test Plan service
        try {
            $planService = new MinecraftPlanService($server);
            
            // Test analytics
            $analytics = $planService->getServerAnalytics();
            $cards = $planService->getDashboardCards();
            $stats = $planService->getPlayerStats();
            
            $this->info('📈 Server Analytics Overview:');
            $overview = $analytics['overview'] ?? [];
            $this->table(['Metric', 'Value'], [
                ['Total Players', number_format($overview['total_players'] ?? 0)],
                ['Today\'s Players', number_format($overview['unique_players_today'] ?? 0)],
                ['Weekly Players', number_format($overview['unique_players_week'] ?? 0)],
                ['Average Playtime', $overview['average_playtime'] ?? '0s'],
                ['Peak Players', number_format($overview['peak_players'] ?? 0)],
                ['New Players (Week)', number_format($overview['new_players_week'] ?? 0)],
            ]);
            
            $this->newLine();
            $this->info('🏆 Top Players:');
            $topPlayers = $analytics['top_players'] ?? [];
            if (!empty($topPlayers)) {
                $playerData = [];
                foreach (array_slice($topPlayers, 0, 5) as $index => $player) {
                    $playerData[] = [
                        '#' . ($index + 1),
                        $player['name'] ?? 'Unknown',
                        $player['playtime'] ?? '0s',
                        $player['last_seen'] ?? 'Never'
                    ];
                }
                $this->table(['Rank', 'Player', 'Playtime', 'Last Seen'], $playerData);
            } else {
                $this->info('No player data available yet');
            }
            
            $this->newLine();
            $this->info('📊 Dashboard Cards:');
            foreach ($cards as $card) {
                $this->info("  {$card['title']}: {$card['value']}");
            }
            
            $this->newLine();
            $this->info('🎮 Player Statistics:');
            $this->info("  Active Players: {$stats['active_players']}");
            $this->info("  New Players (Week): {$stats['new_players_week']}");
            $this->info("  Retention Rate: {$stats['retention_rate']}");
            
            $this->newLine();
            $this->info('✅ Plan integration test completed successfully!');
            $this->info('🌐 Visit your Minecraft server page to see the analytics dashboard');
            
        } catch (\Exception $e) {
            $this->error('❌ Plan service error: ' . $e->getMessage());
            $this->error('Check logs for more details');
            return 1;
        }
        
        return 0;
    }
}