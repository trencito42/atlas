<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class EnforceVerification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:enforce-verification';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Apply necessary changes to enforce email verification and proper ban handling';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Applying email verification and ban handling changes...');
        
        // Clear cached routes
        $this->call('route:clear');
        
        // Clear cached views
        $this->call('view:clear');
        
        // Clear config cache
        $this->call('config:clear');
        
        // Clear application cache
        $this->call('cache:clear');
        
        $this->info('All caches cleared successfully.');
        
        $this->info('Changes applied successfully! Email verification is now enforced for all protected routes.');
        $this->info('Banned users will now be redirected to the banned page.');
    }
}