<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SidebarManager
{
    protected Collection $widgets;
    
    public function __construct()
    {
        $this->widgets = collect([]);
        $this->registerDefaultWidgets();
    }
    
    /**
     * Register a widget with the sidebar manager
     */
    public function register(string $id, string $title, string $viewName, int $sortOrder = 10, array $permissions = []): self
    {
        $this->widgets->put($id, [
            'id' => $id,
            'title' => $title,
            'view' => $viewName,
            'sort_order' => $sortOrder,
            'permissions' => $permissions,
        ]);
        
        return $this;
    }
    
    /**
     * Deregister a widget by ID
     */
    public function deregister(string $id): self
    {
        $this->widgets->forget($id);
        return $this;
    }
    
    /**
     * Get all registered widgets
     */
    public function all(): Collection
    {
        return $this->widgets->sortBy('sort_order');
    }
    
    /**
     * Get all widgets that the user has permission to see
     */
    public function getForUser($user = null): Collection
    {
        return $this->widgets
            ->filter(function ($widget) use ($user) {
                // If no permissions are required, show to everyone
                if (empty($widget['permissions'])) {
                    return true;
                }
                
                // Check if logged in
                if (!$user) {
                    return false;
                }
                
                // Check if user has any of the required permissions or roles
                foreach ($widget['permissions'] as $permission) {
                    if ($user->hasPermissionTo($permission) || $user->hasRole($permission)) {
                        return true;
                    }
                }
                
                return false;
            })
            ->sortBy('sort_order');
    }
    
    /**
     * Register default widgets
     */
    protected function registerDefaultWidgets(): void
    {
        // Followed Users Online Widget (only for logged-in users)
        $this->register(
            'followed_users_online',
            'Friends Playing Now',
            'widgets.followed_users_online',
            5
        );
        
        // Online Players Widget
        $this->register(
            'online_players',
            'Players Online',
            'widgets.online_players',
            10
        );
        
        // Server Status Widget
        $this->register(
            'server_status',
            'Server Status',
            'widgets.server_status',
            20
        );
        
        // Players on Servers Widget
        $this->register(
            'server_players',
            'Players on Servers',
            'widgets.server_players',
            25
        );
        
        // Recent Topics Widget
        $this->register(
            'recent_topics',
            'Recent Topics',
            'widgets.recent_topics',
            30
        );
    }
    
    /**
     * Get a specific widget by ID
     */
    public function get(string $id)
    {
        return $this->widgets->get($id);
    }
}