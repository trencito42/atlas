<?php

namespace App\Platform\Modules;

use Composer\Semver\Semver;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Module lifecycle: install → enable ⇄ disable → uninstall [→ purge].
 *
 * Rules:
 *  - Disabling never touches data or schema.
 *  - Uninstalling keeps data unless purge is explicitly requested.
 *  - Purge only drops tables/columns the module declares in module.json.
 *  - A module cannot be enabled before its dependencies, nor disabled while
 *    an enabled module depends on it.
 */
class ModuleManager
{
    public function __construct(
        private readonly ModuleRepository $repository,
        private readonly ModuleRegistry $registry,
        private readonly Entitlements $entitlements,
    ) {
    }

    /**
     * Every discovered module with its stored state.
     *
     * @return list<array{manifest:ModuleManifest,state:ModuleState,record:?PlatformModule}>
     */
    public function overview(): array
    {
        $records = $this->records();
        $rows = [];

        foreach ($this->repository->all() as $id => $manifest) {
            $record = $records[$id] ?? null;
            $rows[] = [
                'manifest' => $manifest,
                'state' => $record?->state ?? ModuleState::Discovered,
                'record' => $record,
            ];
        }

        return $rows;
    }

    public function state(string $id): ModuleState
    {
        return $this->records()[$id]->state ?? ModuleState::Discovered;
    }

    public function install(string $id): PlatformModule
    {
        $manifest = $this->repository->get($id);
        $current = $this->state($id);

        if (in_array($current, [ModuleState::Installed, ModuleState::Enabled, ModuleState::Disabled], true)) {
            return $this->records()[$id];
        }

        $this->assertPlatformCompatible($manifest);

        try {
            $this->runMigrations($manifest);
        } catch (\Throwable $e) {
            $this->markFailed($manifest, $e);
            throw new ModuleException("Installing {$id} failed: " . $e->getMessage(), 0, $e);
        }

        $record = PlatformModule::updateOrCreate(['module_id' => $id], [
            'version' => $manifest->version,
            'state' => ModuleState::Installed,
            'last_error' => null,
            'installed_at' => now(),
        ]);

        $this->registry->rebuild();
        Log::info('Module installed', ['module' => $id, 'version' => $manifest->version]);

        return $record;
    }

    public function enable(string $id): PlatformModule
    {
        $manifest = $this->repository->get($id);

        if ($this->state($id) === ModuleState::Enabled) {
            return $this->records()[$id];
        }

        $this->assertPlatformCompatible($manifest);

        if ($reason = $this->entitlements->denialReason($manifest)) {
            throw new ModuleException("{$id} cannot be enabled: {$reason}");
        }

        foreach ($manifest->dependencies as $depId => $constraint) {
            $dep = $this->repository->find($depId);
            if (! $dep) {
                throw new ModuleException("{$id} requires {$depId}, which is not available.");
            }
            if ($this->state($depId) !== ModuleState::Enabled) {
                throw new ModuleException("{$id} requires {$depId} to be enabled first.");
            }
            if (! Semver::satisfies($dep->version, $constraint)) {
                throw new ModuleException("{$id} requires {$depId} {$constraint}; installed version is {$dep->version}.");
            }
        }

        // Enabling implies installing (runs pending module migrations).
        if (in_array($this->state($id), [ModuleState::Discovered, ModuleState::Uninstalled, ModuleState::Failed], true)) {
            $this->install($id);
        } else {
            $this->runMigrations($manifest); // pick up migrations added by an update
        }

        $record = PlatformModule::updateOrCreate(['module_id' => $id], [
            'version' => $manifest->version,
            'state' => ModuleState::Enabled,
            'last_error' => null,
            'enabled_at' => now(),
        ]);

        $this->registry->rebuild();
        Log::info('Module enabled', ['module' => $id]);

        return $record;
    }

    public function disable(string $id): PlatformModule
    {
        $this->repository->get($id);

        if ($this->state($id) !== ModuleState::Enabled) {
            throw new ModuleException("{$id} is not enabled.");
        }

        if ($dependents = $this->dependents($id, [ModuleState::Enabled])) {
            throw new ModuleException("{$id} is required by enabled module(s): " . implode(', ', $dependents) . '. Disable them first.');
        }

        $record = $this->records()[$id];
        $record->update(['state' => ModuleState::Disabled, 'disabled_at' => now()]);

        $this->registry->rebuild();
        Log::info('Module disabled', ['module' => $id]);

        return $record;
    }

    /**
     * Remove a module from the platform. Data is kept unless $purge is true.
     */
    public function uninstall(string $id, bool $purge = false): void
    {
        $manifest = $this->repository->get($id);
        $state = $this->state($id);

        if ($state === ModuleState::Enabled) {
            throw new ModuleException("Disable {$id} before uninstalling it.");
        }

        if ($dependents = $this->dependents($id, [ModuleState::Installed, ModuleState::Enabled, ModuleState::Disabled])) {
            throw new ModuleException("{$id} is still required by: " . implode(', ', $dependents) . '.');
        }

        if ($purge) {
            $this->purgeData($manifest);
        }

        PlatformModule::updateOrCreate(['module_id' => $id], [
            'version' => $manifest->version,
            'state' => ModuleState::Uninstalled,
        ]);

        $this->registry->rebuild();
        Log::warning('Module uninstalled', ['module' => $id, 'purged' => $purge]);
    }

    /** @return list<string> ids of modules (in the given states) that depend on $id */
    public function dependents(string $id, array $states): array
    {
        $result = [];
        foreach ($this->repository->all() as $other) {
            if (isset($other->dependencies[$id]) && in_array($this->state($other->id), $states, true)) {
                $result[] = $other->id;
            }
        }

        return $result;
    }

    private function assertPlatformCompatible(ModuleManifest $manifest): void
    {
        $platform = (string) config('product.platform.version');
        if (! Semver::satisfies($platform, $manifest->platformConstraint)) {
            throw new ModuleException("{$manifest->id} requires platform {$manifest->platformConstraint}; this is {$platform}.");
        }
    }

    private function runMigrations(ModuleManifest $manifest): void
    {
        if (! $manifest->hasMigrations()) {
            return;
        }

        $exit = Artisan::call('migrate', [
            '--path' => $manifest->migrationsPath(),
            '--realpath' => true,
            '--force' => true,
        ]);

        if ($exit !== 0) {
            throw new ModuleException(trim(Artisan::output()) ?: 'migrate exited with code ' . $exit);
        }
    }

    /**
     * Drops only what the module declares it owns, then forgets its
     * migrations so a later install recreates the schema.
     */
    private function purgeData(ModuleManifest $manifest): void
    {
        foreach ($manifest->ownedColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $existing = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
            if ($existing !== []) {
                Schema::table($table, fn ($t) => $t->dropColumn($existing));
            }
        }

        foreach ($manifest->ownedTables as $table) {
            Schema::dropIfExists($table);
        }

        if ($manifest->hasMigrations()) {
            $names = array_map(fn ($f) => basename($f, '.php'), glob($manifest->migrationsPath() . '/*.php'));
            DB::table(config('database.migrations', 'migrations'))->whereIn('migration', $names)->delete();
        }
    }

    private function markFailed(ModuleManifest $manifest, \Throwable $e): void
    {
        try {
            PlatformModule::updateOrCreate(['module_id' => $manifest->id], [
                'version' => $manifest->version,
                'state' => ModuleState::Failed,
                'last_error' => mb_substr($e->getMessage(), 0, 2000),
            ]);
            $this->registry->rebuild();
        } catch (\Throwable) {
            // Keep the original error.
        }
        Log::error('Module lifecycle failure', ['module' => $manifest->id, 'error' => $e->getMessage()]);
    }

    /** @return array<string,PlatformModule> */
    private function records(): array
    {
        return PlatformModule::query()->get()->keyBy('module_id')->all();
    }
}
