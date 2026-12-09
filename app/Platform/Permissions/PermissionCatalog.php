<?php

namespace App\Platform\Permissions;

use App\Models\Forum;

/**
 * The permissions an administrator can grant, grouped for the editor.
 * Source: config/permissions.php (each list except the "hierarchy" priorities).
 */
class PermissionCatalog
{
    private const SECTION_LABELS = [
        'forum' => 'Forum',
        'category' => 'Forum categories',
        'moderation' => 'Moderation',
        'user_features' => 'Members',
        'profile' => 'Profile',
        'chat' => 'Chat and private messages',
        'status' => 'Status updates',
        'social' => 'Following',
        'servers' => 'Game servers',
        'content' => 'Media and content',
        'marketplace' => 'Marketplace',
        'admin' => 'Admin CP',
        'cosmetic' => 'Cosmetics',
    ];

    private const LABELS = [
        'access_category_*' => 'See every forum category',
        'moderate_category_*' => 'Moderate every forum category',
        'access_admin_panel' => 'Enter the Admin CP',
        'pm_max_participants' => 'Raise the private message participant limit',
        'bypass_site_ban' => 'Bypass site bans',
        'bypass_min_content_length' => 'Bypass minimum post length',
        'bypass_language_filter' => 'Bypass the language filter',
    ];

    /**
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public function sections(bool $withForums = true): array
    {
        $sections = [];
        $seen = [];
        foreach ((array) config('permissions', []) as $key => $list) {
            if ($key === 'hierarchy' || ! is_array($list) || ! array_is_list($list)) {
                continue;
            }
            $permissions = [];
            foreach ($list as $permission) {
                if (! is_string($permission) || isset($seen[$permission])) {
                    continue;
                }
                $seen[$permission] = true;
                $permissions[$permission] = $this->label($permission);
            }
            if ($key === 'category' && $withForums) {
                foreach (Forum::orderBy('name')->get(['id', 'name']) as $forum) {
                    $permissions['access_category_'.$forum->id] = 'See “'.$forum->name.'”';
                    $permissions['moderate_category_'.$forum->id] = 'Moderate “'.$forum->name.'”';
                }
            }
            if ($permissions !== []) {
                $sections[$key] = ['label' => self::SECTION_LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key)), 'permissions' => $permissions];
            }
        }

        return $sections;
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys(array_merge(...array_values(array_map(fn ($s) => $s['permissions'], $this->sections()))) ?: []);
    }

    public function label(string $permission): string
    {
        if (isset(self::LABELS[$permission])) {
            return self::LABELS[$permission];
        }
        $text = str_replace('_', ' ', (string) preg_replace('/^can_/', '', $permission));

        return ucfirst($text);
    }
}
