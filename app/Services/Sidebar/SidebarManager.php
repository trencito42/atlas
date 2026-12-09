<?php

namespace App\Services\Sidebar;

use Illuminate\Support\Collection;

class SidebarManager
{
    /**
     * Collection of registered widgets
     *
     * @var Collection
     */
    protected $widgets;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->widgets = collect();
    }

    /**
     * Register a new widget
     *
     * @param string $id Unique widget identifier
     * @param array $config Widget configuration
     * @return void
     */
    public function registerWidget(string $id, array $config): void
    {
        // Ensure required configuration elements are present
        $widget = array_merge([
            'title' => '',
            'component' => '',
            'position' => 'right',
            'order' => 0,
            'visible' => true,
            'routes' => ['*'],
            'excludeRoutes' => [],
            'data' => []
        ], $config);

        // Add widget ID to the configuration
        $widget['id'] = $id;

        // Store the widget
        $this->widgets->put($id, $widget);
    }

    /**
     * Get all registered widgets
     *
     * @return Collection
     */
    public function getWidgets(): Collection
    {
        return $this->widgets;
    }

    /**
     * Get widgets for the current route
     *
     * @param string $currentRoute
     * @return Collection
     */
    public function getWidgetsForRoute(string $currentRoute): Collection
    {
        return $this->widgets->filter(function ($widget) use ($currentRoute) {
            // Skip widgets marked as not visible
            if (!$widget['visible']) {
                return false;
            }

            // First check if the current route is explicitly excluded
            if (in_array($currentRoute, $widget['excludeRoutes'])) {
                return false;
            }

            // Then check if the widget should be shown on this route
            $routeMatches = in_array('*', $widget['routes']) || 
                            in_array($currentRoute, $widget['routes']) ||
                            $this->matchesRoutePattern($currentRoute, $widget['routes']);

            return $routeMatches;
        })
        ->sortBy('order');
    }

    /**
     * Check if the current route matches any patterns in the routes array
     *
     * @param string $currentRoute
     * @param array $routes
     * @return bool
     */
    protected function matchesRoutePattern(string $currentRoute, array $routes): bool
    {
        foreach ($routes as $route) {
            if ($route === '*') {
                return true;
            }

            // Check for wildcard patterns like "admin.*"
            if (str_contains($route, '*')) {
                $pattern = str_replace('*', '', $route);
                if (str_starts_with($currentRoute, $pattern)) {
                    return true;
                }
            }
        }

        return false;
    }
}