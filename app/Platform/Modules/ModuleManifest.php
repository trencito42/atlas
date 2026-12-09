<?php

namespace App\Platform\Modules;

/**
 * Immutable, validated view of a module's module.json.
 *
 * {
 *   "id": "gaming.sourcebans",            // lowercase, dot-separated
 *   "name": "SourceBans++",
 *   "version": "1.0.0",                   // semver
 *   "description": "...",
 *   "edition": "free" | "pro",
 *   "requires": { "platform": "^0.1" },   // composer-style constraint
 *   "dependencies": { "gaming.servers": "^1.0" },
 *   "providers": ["Modules\\SourceBans\\SourceBansServiceProvider"],
 *   "data": { "tables": ["unban_appeals"], "columns": { "servers": ["sb_sid"] } }
 * }
 */
final class ModuleManifest
{
    public const ID_PATTERN = '/^[a-z][a-z0-9]*(\.[a-z][a-z0-9_]*)*$/';

    private function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $version,
        public readonly string $description,
        public readonly string $edition,
        public readonly string $platformConstraint,
        /** @var array<string,string> */
        public readonly array $dependencies,
        /** @var list<class-string> */
        public readonly array $providers,
        /** @var list<string> */
        public readonly array $ownedTables,
        /** @var array<string,list<string>> */
        public readonly array $ownedColumns,
        public readonly string $path,
    ) {
    }

    public static function fromFile(string $file): self
    {
        $raw = json_decode((string) @file_get_contents($file), true);
        if (! is_array($raw)) {
            throw new ModuleException("Invalid JSON in {$file}");
        }

        return self::fromArray($raw, dirname($file));
    }

    public static function fromArray(array $raw, string $path): self
    {
        $id = (string) ($raw['id'] ?? '');
        if (! preg_match(self::ID_PATTERN, $id)) {
            throw new ModuleException("Module manifest in {$path} has an invalid id '{$id}'.");
        }

        $version = (string) ($raw['version'] ?? '');
        if (! preg_match('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', $version)) {
            throw new ModuleException("Module {$id} has an invalid version '{$version}'.");
        }

        $edition = (string) ($raw['edition'] ?? 'free');
        if (! in_array($edition, ['free', 'pro'], true)) {
            throw new ModuleException("Module {$id} has an invalid edition '{$edition}'.");
        }

        $dependencies = [];
        foreach ((array) ($raw['dependencies'] ?? []) as $depId => $constraint) {
            if (! is_string($depId) || ! preg_match(self::ID_PATTERN, $depId) || ! is_string($constraint)) {
                throw new ModuleException("Module {$id} declares an invalid dependency.");
            }
            $dependencies[$depId] = $constraint;
        }

        $providers = array_values(array_filter((array) ($raw['providers'] ?? []), 'is_string'));

        $columns = [];
        foreach ((array) ($raw['data']['columns'] ?? []) as $table => $cols) {
            $columns[(string) $table] = array_values(array_filter((array) $cols, 'is_string'));
        }

        return new self(
            id: $id,
            name: (string) ($raw['name'] ?? $id),
            version: $version,
            description: (string) ($raw['description'] ?? ''),
            edition: $edition,
            platformConstraint: (string) ($raw['requires']['platform'] ?? '*'),
            dependencies: $dependencies,
            providers: $providers,
            ownedTables: array_values(array_filter((array) ($raw['data']['tables'] ?? []), 'is_string')),
            ownedColumns: $columns,
            path: $path,
        );
    }

    public function migrationsPath(): string
    {
        return $this->path . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
    }

    public function hasMigrations(): bool
    {
        return is_dir($this->migrationsPath()) && glob($this->migrationsPath() . '/*.php') !== [];
    }
}
