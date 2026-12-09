<?php

namespace App\Console\Commands\Platform;

use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRepository;
use Illuminate\Console\Command;

class ModuleListCommand extends Command
{
    protected $signature = 'module:list';

    protected $description = 'List discovered modules and their lifecycle state';

    public function handle(ModuleManager $manager, ModuleRepository $repository): int
    {
        $rows = array_map(fn ($row) => [
            $row['manifest']->id,
            $row['manifest']->name,
            $row['manifest']->version,
            $row['manifest']->edition,
            $row['state']->value,
            implode(', ', array_keys($row['manifest']->dependencies)) ?: '-',
        ], $manager->overview());

        $this->table(['Id', 'Name', 'Version', 'Edition', 'State', 'Depends on'], $rows);

        foreach ($repository->errors() as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }
}
