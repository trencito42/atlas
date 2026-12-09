<?php

namespace App\Platform\Modules;

use Illuminate\Support\Facades\Schema;

/**
 * Runtime answer to "which modules are active in this request?".
 *
 * Reads a compiled PHP file (bootstrap/cache/modules.php by default), so a
 * normal request performs no database query to resolve modules. The file is
 * rewritten by ModuleManager after every lifecycle change; if it is missing
 * it is rebuilt from the platform_modules table.
 */
class ModuleRegistry
{
    /** @var array<string,array{version:string,state:string,path:string,providers:list<string>,migrations:?string}>|null */
    private ?array $entries = null;

    public function __construct(
        private readonly string $cacheFile,
        private readonly ModuleRepository $repository,
    ) {
    }

    public function isEnabled(string $id): bool
    {
        return ($this->entries()[$id]['state'] ?? null) === ModuleState::Enabled->value;
    }

    /** @return array<string,array> enabled modules keyed by id */
    public function enabled(): array
    {
        return array_filter($this->entries(), fn ($e) => $e['state'] === ModuleState::Enabled->value);
    }

    /**
     * Migration paths of modules whose schema is present (installed, enabled
     * or disabled), so `php artisan migrate` keeps them up to date and
     * rollbacks see them. Uninstalled modules are excluded.
     *
     * @return list<string>
     */
    public function migrationPaths(): array
    {
        $paths = [];
        foreach ($this->entries() as $entry) {
            if (in_array($entry['state'], [ModuleState::Installed->value, ModuleState::Enabled->value, ModuleState::Disabled->value], true)
                && $entry['migrations']) {
                $paths[] = $entry['migrations'];
            }
        }

        return $paths;
    }

    /** @return array<string,array> */
    public function entries(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }

        if (is_file($this->cacheFile)) {
            $data = require $this->cacheFile;
            if (is_array($data) && isset($data['modules']) && is_array($data['modules'])) {
                return $this->entries = $data['modules'];
            }
        }

        return $this->entries = $this->rebuild();
    }

    /**
     * Recompute from the database and write the cache file.
     *
     * @return array<string,array>
     */
    public function rebuild(): array
    {
        $this->repository->flush();
        $entries = [];

        try {
            if (! Schema::hasTable('platform_modules')) {
                return $this->entries = [];
            }
            $rows = PlatformModule::query()->get();
        } catch (\Throwable) {
            // No database yet (e.g. before installation): no modules active.
            return $this->entries = [];
        }

        foreach ($rows as $row) {
            $manifest = $this->repository->find($row->module_id);
            if (! $manifest) {
                continue; // Module folder removed: never load it.
            }
            $entries[$row->module_id] = [
                'version' => $row->version,
                'state' => $row->state->value,
                'path' => $manifest->path,
                'providers' => $manifest->providers,
                'migrations' => $manifest->hasMigrations() ? $manifest->migrationsPath() : null,
            ];
        }

        ksort($entries);
        $this->write($entries);

        return $this->entries = $entries;
    }

    public function forget(): void
    {
        $this->entries = null;
        if (is_file($this->cacheFile)) {
            @unlink($this->cacheFile);
        }
    }

    public function cacheFile(): string
    {
        return $this->cacheFile;
    }

    private function write(array $entries): void
    {
        $dir = dirname($this->cacheFile);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $payload = '<?php return ' . var_export(['generated_at' => date(DATE_ATOM), 'modules' => $entries], true) . ';' . PHP_EOL;
        $tmp = $this->cacheFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, $payload, LOCK_EX);
        @rename($tmp, $this->cacheFile);

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->cacheFile, true);
        }
    }
}
