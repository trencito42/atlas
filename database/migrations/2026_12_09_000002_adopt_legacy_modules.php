<?php

use App\Platform\Modules\ModuleRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Upgrade path for databases created by the monolithic (pre-module) code.
 *
 * Features that became modules keep working after the upgrade: if their
 * schema is already present, the module is recorded as enabled. Fresh
 * installs have no such schema, so nothing is recorded and every optional
 * module starts as "discovered".
 */
return new class extends Migration
{
    /** module id => [version, schema probe] */
    private array $legacy = [
        'gaming.sourcebans' => ['1.0.0', ['servers', 'sb_db_host']],
    ];

    public function up(): void
    {
        foreach ($this->legacy as $id => [$version, [$table, $column]]) {
            if (DB::table('platform_modules')->where('module_id', $id)->exists()) {
                continue;
            }
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table('platform_modules')->insert([
                'module_id' => $id,
                'version' => $version,
                'state' => 'enabled',
                'installed_at' => now(),
                'enabled_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        app(ModuleRegistry::class)->forget();
    }

    public function down(): void
    {
        // Lifecycle records are kept; use `php artisan module` to change them.
    }
};
