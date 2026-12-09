<?php

namespace App\Providers;

use App\Console\Commands\Platform\ModuleLifecycleCommand;
use App\Console\Commands\Platform\ModuleListCommand;
use App\Platform\Extensions\ExtensionRegistry;
use App\Platform\Modules\AllowAllEntitlements;
use App\Platform\Modules\Entitlements;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Modules\ModuleRepository;
use App\Platform\Settings\CommunitySettings;
use App\Platform\Settings\SettingsRepository;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Platform kernel: module discovery, registry, lifecycle and extension points.
 * Registers the service providers of enabled modules.
 */
class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRepository::class, fn () => new ModuleRepository(config('platform.modules_path')));
        $this->app->singleton(ModuleRegistry::class, fn ($app) => new ModuleRegistry(
            config('platform.modules_cache'),
            $app->make(ModuleRepository::class),
        ));
        $this->app->singleton(ExtensionRegistry::class);
        $this->app->bindIf(Entitlements::class, AllowAllEntitlements::class);
        $this->app->singleton(ModuleManager::class);
        $this->app->singleton(SettingsRepository::class);
        $this->app->singleton(CommunitySettings::class);

        // Register providers of enabled modules. Composer's PSR-4 entry
        // ("Modules\\" => "modules/") autoloads their classes.
        foreach ($this->app->make(ModuleRegistry::class)->enabled() as $id => $entry) {
            foreach ($entry['providers'] as $provider) {
                if (class_exists($provider)) {
                    $this->app->register($provider);
                } else {
                    report(new \RuntimeException("Module {$id}: provider {$provider} not found."));
                }
            }
        }
    }

    public function boot(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);

        // Customer identity from the database overrides the config defaults.
        $community = $this->app->make(CommunitySettings::class);
        $community->applyToConfig();
        View::share('community', $community);

        // Keep schemas of installed modules under `php artisan migrate`.
        $this->loadMigrationsFrom($registry->migrationPaths());

        Blade::if('module', fn (string $id) => $registry->isEnabled($id));

        Blade::directive('extensionSlot', function (string $expression) {
            return "<?php echo app(\\App\\Platform\\Extensions\\ExtensionRegistry::class)->renderSlot({$expression}); ?>";
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                ModuleListCommand::class,
                ModuleLifecycleCommand::class,
            ]);
        }
    }
}
