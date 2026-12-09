<?php

namespace App\Console\Commands;

use App\Models\Group;
use App\Models\User;
use Illuminate\Console\Command;

class SyncGroupsFromRoles extends Command
{
    protected $signature = 'groups:sync-from-roles {--dry-run}';

    protected $description = 'Attach groups to users based on their existing Spatie roles';

    public function handle(): int
    {
        $map = [
            'Admin' => 'Admin',
            'Moderator' => 'Moderator',
            'Member' => 'Member',
        ];

        $bar = $this->output->createProgressBar(User::count());
        $bar->start();

        User::chunk(200, function ($users) use ($map, $bar) {
            foreach ($users as $user) {
                foreach ($map as $roleName => $groupName) {
                    if (method_exists($user, 'hasRole') && $user->hasRole($roleName)) {
                        $group = Group::where('name', $groupName)->first();
                        if ($group) {
                            if (! $this->option('dry-run')) {
                                $user->groups()->syncWithoutDetaching([$group->id]);
                            }
                            $this->line("Synced {$user->name} to {$groupName}");
                        }
                    }
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info('Sync complete.');

        return self::SUCCESS;
    }
}
