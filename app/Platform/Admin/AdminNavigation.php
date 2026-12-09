<?php

namespace App\Platform\Admin;

use App\Models\User;
use App\Platform\Extensions\ExtensionRegistry;
use App\Platform\Modules\ModuleRegistry;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * The Admin CP navigation tree.
 *
 * Items are shown only when (1) their route exists, (2) the module they belong
 * to is enabled, and (3) the current user passes the same role middleware the
 * route itself enforces. The menu therefore mirrors backend authorization; it is
 * never the authorization itself.
 *
 * Modules add items with ExtensionRegistry::nav('admin', [..., 'section' => 'gaming']).
 */
class AdminNavigation
{
    /** @var array<string, array{label: string, icon: string}> */
    public const SECTIONS = [
        'overview' => ['label' => 'Overview', 'icon' => 'space_dashboard'],
        'community' => ['label' => 'Community', 'icon' => 'forum'],
        'appearance' => ['label' => 'Appearance', 'icon' => 'palette'],
        'extensions' => ['label' => 'Extensions', 'icon' => 'extension'],
        'gaming' => ['label' => 'Gaming', 'icon' => 'sports_esports'],
        'engagement' => ['label' => 'Engagement', 'icon' => 'emoji_events'],
        'finance' => ['label' => 'Finance', 'icon' => 'payments'],
        'system' => ['label' => 'System', 'icon' => 'settings'],
    ];

    /** Core items. `active` is a route-name pattern used to highlight the item. */
    private const ITEMS = [
        ['section' => 'overview', 'label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard', 'active' => 'admin.dashboard'],
        ['section' => 'overview', 'label' => 'System health', 'route' => 'admin.health', 'icon' => 'monitor_heart', 'keywords' => 'status diagnostics php database cache queue'],
        ['section' => 'overview', 'label' => 'Audit log', 'route' => 'admin.system.logs', 'icon' => 'history', 'keywords' => 'activity logs'],
        ['section' => 'overview', 'label' => 'Notifications', 'route' => 'admin.notifications.index', 'icon' => 'campaign', 'active' => 'admin.notifications.*', 'keywords' => 'announce broadcast'],

        ['section' => 'community', 'label' => 'Forums', 'route' => 'admin.forums.index', 'icon' => 'account_tree', 'active' => 'admin.forums.*', 'keywords' => 'categories boards'],
        ['section' => 'community', 'label' => 'Topics', 'route' => 'admin.topics', 'icon' => 'format_list_bulleted'],
        ['section' => 'community', 'label' => 'Posts', 'route' => 'admin.posts', 'icon' => 'reply'],
        ['section' => 'community', 'label' => 'Members', 'route' => 'admin.users.index', 'icon' => 'group', 'active' => 'admin.users.*', 'keywords' => 'users accounts ban'],
        ['section' => 'community', 'label' => 'Groups', 'route' => 'admin.groups.index', 'icon' => 'badge', 'active' => 'admin.groups.*', 'keywords' => 'roles permissions'],
        ['section' => 'community', 'label' => 'Permissions', 'route' => 'admin.permissions', 'icon' => 'admin_panel_settings', 'keywords' => 'roles access rights inheritance why can'],
        ['section' => 'community', 'label' => 'Appeals', 'route' => 'appeals.admin.index', 'icon' => 'gavel', 'active' => 'appeals.admin.*', 'keywords' => 'moderation unban'],
        ['section' => 'community', 'label' => 'Attachments', 'route' => 'admin.attachments.index', 'icon' => 'attach_file', 'active' => 'admin.attachments.*', 'keywords' => 'uploads files'],
        ['section' => 'community', 'label' => 'Chat rooms', 'route' => 'admin.chat.rooms.index', 'icon' => 'chat', 'active' => 'admin.chat.*'],

        ['section' => 'appearance', 'label' => 'Branding', 'route' => 'admin.appearance.branding', 'icon' => 'storefront', 'keywords' => 'logo favicon name identity'],
        ['section' => 'appearance', 'label' => 'Themes', 'route' => 'admin.appearance.themes', 'icon' => 'style', 'active' => 'admin.appearance.themes*', 'keywords' => 'design colors'],
        ['section' => 'appearance', 'label' => 'Sidebar widgets', 'route' => 'admin.sidebar.index', 'icon' => 'view_column', 'active' => 'admin.sidebar.*'],

        ['section' => 'extensions', 'label' => 'Modules', 'route' => 'admin.modules.index', 'icon' => 'extension', 'active' => 'admin.modules.*', 'keywords' => 'plugins features enable disable'],

        ['section' => 'gaming', 'label' => 'Game servers', 'route' => 'admin.servers.index', 'icon' => 'dns', 'active' => 'admin.servers.*', 'keywords' => 'rcon console'],

        ['section' => 'engagement', 'label' => 'Levels & XP', 'route' => 'admin.levels.index', 'icon' => 'trending_up', 'active' => 'admin.levels.*'],
        ['section' => 'engagement', 'label' => 'Achievements', 'route' => 'admin.achievements.index', 'icon' => 'emoji_events', 'active' => 'admin.achievements.*'],
        ['section' => 'engagement', 'label' => 'Badges', 'route' => 'admin.badges.index', 'icon' => 'workspace_premium', 'active' => 'admin.badges.*'],
        ['section' => 'engagement', 'label' => 'Cosmetics', 'route' => 'admin.cosmetics.index', 'icon' => 'auto_awesome', 'active' => 'admin.cosmetics.*'],

        ['section' => 'finance', 'label' => 'Subscription plans', 'route' => 'admin.subscriptions.index', 'icon' => 'diamond', 'active' => 'admin.subscriptions.index'],
        ['section' => 'finance', 'label' => 'Memberships', 'route' => 'admin.subscriptions.active', 'icon' => 'card_membership'],
        ['section' => 'finance', 'label' => 'Transactions', 'route' => 'admin.subscriptions.transactions', 'icon' => 'receipt_long'],

        ['section' => 'system', 'label' => 'General settings', 'route' => 'admin.settings', 'icon' => 'tune', 'keywords' => 'banned words member titles'],
        ['section' => 'system', 'label' => 'Advanced settings', 'route' => 'admin.system.settings', 'icon' => 'settings_applications'],
        ['section' => 'system', 'label' => 'License', 'route' => 'admin.license', 'icon' => 'verified', 'keywords' => 'licence key activation'],
        ['section' => 'system', 'label' => 'Updates', 'route' => 'admin.updates', 'icon' => 'system_update', 'keywords' => 'upgrade version'],
        ['section' => 'system', 'label' => 'Maintenance mode', 'route' => 'admin.maintenance', 'icon' => 'construction'],
        ['section' => 'system', 'label' => 'Mail log', 'route' => 'admin.mail-logs.index', 'icon' => 'mail', 'active' => 'admin.mail-logs.*'],
        ['section' => 'system', 'label' => 'URL shortener', 'route' => 'admin.url-shortener.index', 'icon' => 'link', 'active' => 'admin.url-shortener.*'],
    ];

    public function __construct(
        private readonly Router $router,
        private readonly ExtensionRegistry $extensions,
        private readonly ModuleRegistry $modules,
    ) {}

    /**
     * @return array<string, array{label: string, icon: string, items: list<array<string, mixed>>}>
     */
    public function tree(?User $user): array
    {
        $tree = [];
        foreach (self::SECTIONS as $key => $section) {
            $tree[$key] = $section + ['items' => []];
        }

        $items = array_merge(self::ITEMS, array_map(
            fn (array $item) => $item + ['section' => 'extensions'],
            $this->extensions->navItems('admin'),
        ));

        foreach ($items as $item) {
            if (! $this->visible($item, $user)) {
                continue;
            }
            $section = isset($tree[$item['section']]) ? $item['section'] : 'extensions';
            $item['url'] = route($item['route']);
            $item['active'] ??= $item['route'];
            $tree[$section]['items'][] = $item;
        }

        return array_filter($tree, fn (array $s) => $s['items'] !== []);
    }

    /** Flat list for the global search. */
    /** Where the "Admin CP" link should take this user: the dashboard for admins, else the first area they may use. */
    public function homeUrl(?User $user): ?string
    {
        foreach ($this->tree($user) as $section) {
            foreach ($section['items'] as $item) {
                return $item['url'];
            }
        }

        return null;
    }

    public function searchIndex(?User $user): array
    {
        $out = [];
        foreach ($this->tree($user) as $section) {
            foreach ($section['items'] as $item) {
                $out[] = [
                    'label' => $item['label'],
                    'section' => $section['label'],
                    'url' => $item['url'],
                    'icon' => $item['icon'] ?? 'chevron_right',
                    'keywords' => $item['keywords'] ?? '',
                ];
            }
        }

        return $out;
    }

    /** Breadcrumb trail for the current route: [section, item]. */
    public function breadcrumbs(?User $user, ?string $routeName): array
    {
        if (! $routeName) {
            return [];
        }
        foreach ($this->tree($user) as $section) {
            foreach ($section['items'] as $item) {
                if (request()->routeIs($item['active'])) {
                    return [['label' => $section['label']], ['label' => $item['label'], 'url' => $item['url']]];
                }
            }
        }

        return [];
    }

    private function visible(array $item, ?User $user): bool
    {
        if (empty($item['route']) || ! $this->router->has($item['route'])) {
            return false;
        }
        if (! empty($item['module']) && ! $this->modules->isEnabled($item['module'])) {
            return false;
        }
        if (! $user) {
            return false;
        }

        $route = $this->router->getRoutes()->getByName($item['route']);

        return $route instanceof Route ? $this->userPassesRoleMiddleware($route, $user) : false;
    }

    private function userPassesRoleMiddleware(Route $route, User $user): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }
            if (str_starts_with($middleware, 'role:')) {
                $roles = explode('|', substr($middleware, 5));
                if (! $user->hasAnyRole($roles)) {
                    return false;
                }
            }
            if ($middleware === 'admin.access' && ! AdminCapabilities::allows($user, $route->getName())) {
                return false;
            }
        }

        return true;
    }
}
