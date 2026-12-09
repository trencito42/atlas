<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Database\Seeders\BanBypassPermissionSeeder;

class SeedBanBypassPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permissions:seed-ban-bypass';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the bypass_site_ban permission and assign it to appropriate roles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Seeding ban bypass permissions...');
        
        $seeder = new BanBypassPermissionSeeder();
        $seeder->setCommand($this);
        $seeder->run();
        
        $this->info('Ban bypass permissions have been seeded successfully!');
        
        return Command::SUCCESS;
    }
}