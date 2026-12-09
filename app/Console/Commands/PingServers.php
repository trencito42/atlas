<?php

namespace App\Console\Commands;

use App\Jobs\PingServersJob;
use Illuminate\Console\Command;

class PingServers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'servers:ping';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ping all game servers and update their status';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting server ping job...');
        
        $job = new PingServersJob();
        $job->handle();
        
        $this->info('Server ping job completed!');
        
        return 0;
    }
}
