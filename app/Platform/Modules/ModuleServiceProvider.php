<?php

namespace App\Platform\Modules;

use App\Platform\Extensions\ExtensionRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base class for a module's service provider. Only providers of enabled
 * modules are registered, so everything here runs only while enabled.
 *
 * Conventions inside the module folder:
 *   routes/web.php        loaded with the "web" group + module:<id> guard
 *   routes/api.php        loaded under /api with the "api" group + guard
 *   resources/views       view namespace = $viewNamespace
 *   database/migrations   handled by the platform (not loaded here)
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /** Module id from module.json. */
    protected string $moduleId;

    /** Blade namespace, e.g. "sourcebans" → view('sourcebans::index'). */
    protected string $viewNamespace;

    public function boot(): void
    {
        $base = $this->modulePath();

        if (is_dir($base . '/resources/views')) {
            $this->loadViewsFrom($base . '/resources/views', $this->viewNamespace);
        }

        if (! $this->app->routesAreCached()) {
            if (is_file($base . '/routes/web.php')) {
                Route::middleware(['web', 'module:' . $this->moduleId])->group($base . '/routes/web.php');
            }
            if (is_file($base . '/routes/api.php')) {
                Route::prefix('api')->middleware(['api', 'module:' . $this->moduleId])->group($base . '/routes/api.php');
            }
        }

        $this->bootExtensions($this->app->make(ExtensionRegistry::class));
    }

    /** Register contributions, slots, navigation, listeners. */
    abstract protected function bootExtensions(ExtensionRegistry $extensions): void;

    protected function modulePath(): string
    {
        return dirname((new \ReflectionClass(static::class))->getFileName(), 2);
    }
}
