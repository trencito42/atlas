<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RecalculateUserXp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:recalculate-xp {--user_id= : Recalculate XP for specific user}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate XP for all users or a specific user based on their activity';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = $this->option('user_id');

        if ($userId) {
            $user = \App\Models\User::find($userId);
            if (!$user) {
                $this->error("User with ID {$userId} not found.");
                return 1;
            }

            $this->info("Recalculating XP for user: {$user->name}");
            $user->recalculateTotalXp();
            $user->assignLevel();
            $this->info("XP recalculated: {$user->total_xp} XP, Level: " . ($user->level ? $user->level->name : 'None'));
        } else {
            $this->info('Recalculating XP for all users...');

            $users = \App\Models\User::all();
            $bar = $this->output->createProgressBar($users->count());
            $bar->start();

            foreach ($users as $user) {
                $user->recalculateTotalXp();
                $user->assignLevel();
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info('XP recalculation completed for all users!');
        }

        return 0;
    }
}
