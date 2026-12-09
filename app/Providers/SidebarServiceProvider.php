<?php

namespace App\Providers;

use App\Services\SidebarManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class SidebarServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(SidebarManager::class, function ($app) {
            return new SidebarManager();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Add a sidebar directive to Blade for easy inclusion
        Blade::directive('sidebar', function () {
            return "<?php echo view('components.sidebar')->render(); ?>";
        });
        
        // Share the SidebarManager with all views
        $this->app->booted(function () {
            view()->share('sidebarManager', app(SidebarManager::class));
        });
    }
}