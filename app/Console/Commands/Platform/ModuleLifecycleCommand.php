<?php

namespace App\Console\Commands\Platform;

use App\Platform\Modules\ModuleException;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Modules\ModuleRepository;
use Illuminate\Console\Command;

class ModuleLifecycleCommand extends Command
{
    protected $signature = 'module
        {action : install | enable | disable | uninstall | refresh}
        {id? : Module id, e.g. gaming.sourcebans}
        {--purge : With uninstall: also DROP the tables/columns the module owns}
        {--force : Do not ask for confirmation}';

    protected $description = 'Change a module\'s lifecycle state, or rebuild the module cache (refresh)';

    public function handle(ModuleManager $manager, ModuleRegistry $registry, ModuleRepository $repository): int
    {
        $action = $this->argument('action');
        $id = (string) $this->argument('id');

        if ($action === 'refresh') {
            $registry->rebuild();
            $this->info('Module cache rebuilt: ' . $registry->cacheFile());
            return self::SUCCESS;
        }

        if ($id === '') {
            $this->error('A module id is required.');
            return self::INVALID;
        }

        try {
            switch ($action) {
                case 'install':
                    $manager->install($id);
                    break;
                case 'enable':
                    $manager->enable($id);
                    break;
                case 'disable':
                    $manager->disable($id);
                    break;
                case 'uninstall':
                    $purge = (bool) $this->option('purge');
                    if ($purge) {
                        $m = $repository->get($id);
                        $this->warn('PURGE permanently deletes this data (make a backup first):');
                        foreach ($m->ownedTables as $t) {
                            $this->line("  - table {$t}");
                        }
                        foreach ($m->ownedColumns as $t => $cols) {
                            $this->line("  - columns {$t}." . implode(", {$t}.", $cols));
                        }
                        if (! $this->option('force') && ! $this->confirm('Delete this data permanently?', false)) {
                            $this->info('Cancelled. Nothing was changed.');
                            return self::FAILURE;
                        }
                    }
                    $manager->uninstall($id, $purge);
                    break;
                default:
                    $this->error("Unknown action '{$action}'.");
                    return self::INVALID;
            }
        } catch (ModuleException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("{$id}: " . $manager->state($id)->value);

        return self::SUCCESS;
    }
}
