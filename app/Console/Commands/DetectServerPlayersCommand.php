<?php

namespace App\Console\Commands;

use App\Jobs\DetectServerPlayers;
use App\Models\Server;
use Illuminate\Console\Command;

class DetectServerPlayersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'servers:detect-players {--server=} {--queue}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Detect players on game servers and match them with user accounts';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $serverId = $this->option('server');
        $useQueue = $this->option('queue');
        
        $query = Server::query();
        
        if ($serverId) {
            $query->where('id', $serverId);
        }
        
        $servers = $query->get();
        $count = $servers->count();
        
        if ($count === 0) {
            $this->error('No servers found');
            return 1;
        }
        
        $this->info("Processing {$count} server(s)...");
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();
        
        foreach ($servers as $server) {
            if ($useQueue) {
                // Dispatch to queue for processing
                DetectServerPlayers::dispatch($server);
            } else {
                // Process synchronously
                (new DetectServerPlayers($server))->handle();
            }
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->newLine();
        $this->info('Server player detection complete!');
        
        return 0;
    }
}
