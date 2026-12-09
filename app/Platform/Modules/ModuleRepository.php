<?php

namespace App\Platform\Modules;

/**
 * Discovers module manifests on disk: <modules_path>/<Folder>/module.json.
 */
class ModuleRepository
{
    /** @var array<string,ModuleManifest>|null */
    private ?array $manifests = null;

    /** @var list<string> */
    private array $errors = [];

    public function __construct(private readonly string $modulesPath)
    {
    }

    /** @return array<string,ModuleManifest> keyed by module id */
    public function all(): array
    {
        if ($this->manifests !== null) {
            return $this->manifests;
        }

        $this->manifests = [];
        $this->errors = [];

        foreach (glob($this->modulesPath . '/*/module.json') ?: [] as $file) {
            try {
                $manifest = ModuleManifest::fromFile($file);
            } catch (ModuleException $e) {
                $this->errors[] = $e->getMessage();
                continue;
            }

            if (isset($this->manifests[$manifest->id])) {
                $this->errors[] = "Duplicate module id '{$manifest->id}' in {$manifest->path}.";
                continue;
            }

            $this->manifests[$manifest->id] = $manifest;
        }

        ksort($this->manifests);

        return $this->manifests;
    }

    public function find(string $id): ?ModuleManifest
    {
        return $this->all()[$id] ?? null;
    }

    public function get(string $id): ModuleManifest
    {
        return $this->find($id) ?? throw new ModuleException("Module '{$id}' was not found in {$this->modulesPath}.");
    }

    /** @return list<string> manifest problems found during discovery */
    public function errors(): array
    {
        $this->all();

        return $this->errors;
    }

    public function path(): string
    {
        return $this->modulesPath;
    }

    public function flush(): void
    {
        $this->manifests = null;
    }
}
