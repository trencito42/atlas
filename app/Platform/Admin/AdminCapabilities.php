<?php

namespace App\Platform\Admin;

use App\Models\User;

/**
 * Which Admin CP areas staff without the Admin role may use.
 *
 * Users with the Admin role may use everything. Anyone else needs
 * `access_admin_panel` to enter the Admin CP, plus the permission mapped to the
 * route below. Routes that are not listed are for administrators only: a new
 * admin page is never opened to staff by accident.
 *
 * Deliberately Admin-only: system health, branding and themes, licence, updates,
 * modules, cache and scheduler tools, members and roles (Admin\Member*Controller) and
 * everything left in AdminController (forums, settings), because these can change
 * the whole site or grant oneself more access.
 */
final class AdminCapabilities
{
    /**
     * route name pattern (fnmatch) => group permission staff need.
     *
     * Only areas whose controllers do not already require the Admin role are listed.
     * AdminController, the Member*Controllers, attachments, achievements, levels and
     * modules are Admin-only at controller level.
     */
    public const MAP = [
        'admin.groups.*' => 'manage_groups',
        'admin.permissions*' => 'manage_groups',
        'admin.cosmetics.*' => 'manage_cosmetics',
        'admin.badges.*' => 'manage_cosmetics',
        'admin.sidebar.*' => 'manage_settings',
        'admin.notifications.*' => 'manage_settings',

        // These controllers check their own permissions (access_server_console, moderate-chat, …).
        'admin.servers.console' => 'access_admin_panel',
        'admin.servers.execute-command' => 'access_admin_panel',
        'admin.servers.status' => 'access_admin_panel',
        'admin.servers.info' => 'access_admin_panel',
        'admin.servers.restart' => 'access_admin_panel',
        'admin.servers.restart-round' => 'access_admin_panel',
        'admin.servers.pause' => 'access_admin_panel',
        'admin.servers.change-map' => 'access_admin_panel',
        'admin.servers.maps' => 'access_admin_panel',
        'admin.servers.kick-player' => 'access_admin_panel',
        'admin.servers.say' => 'access_admin_panel',
        'admin.servers.test-connection' => 'access_admin_panel',
        'admin.chat.*' => 'access_admin_panel',
    ];

    public static function canEnter(User $user): bool
    {
        return $user->hasRole('Admin') || $user->hasGroupPermission('access_admin_panel');
    }

    /** The permission staff need for a route, or null when it is Admin-only. */
    public static function requiredFor(?string $routeName): ?string
    {
        if ($routeName === null) {
            return null;
        }
        foreach (self::MAP as $pattern => $permission) {
            if (fnmatch($pattern, $routeName)) {
                return $permission;
            }
        }

        return null;
    }

    public static function allows(User $user, ?string $routeName): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }
        if (! $user->hasGroupPermission('access_admin_panel')) {
            return false;
        }
        $permission = self::requiredFor($routeName);

        return $permission !== null && $user->hasGroupPermission($permission);
    }
}
