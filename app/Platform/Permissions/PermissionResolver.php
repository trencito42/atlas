<?php

namespace App\Platform\Permissions;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Explains where a member's permissions come from.
 *
 * How permissions combine (there are no "deny" rules):
 *  1. Personal permissions granted on the member's account.
 *  2. Permissions of every group the member belongs to.
 *  3. A permission ending in "*" grants every permission that starts with it
 *     (access_category_* grants access_category_12).
 * A member has a permission if any of these grants it. The Admin role is
 * separate: it opens every Admin CP area, but community features still follow
 * the group permissions above.
 */
class PermissionResolver
{
    public const VERSION_KEY = 'permissions.version';

    /** Cache generation used by User::hasGroupPermission(); bumping it invalidates every member's cached permissions. */
    public static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    /**
     * @return list<array{type: string, label: string, via: ?string}> empty when the member does not have it
     */
    public function explain(User $user, string $permission): array
    {
        $sources = [];
        foreach ($this->matches((array) ($user->user_permissions ?? []), $permission) as $via) {
            $sources[] = ['type' => 'personal', 'label' => 'Personal permission', 'via' => $via];
        }
        foreach ($user->groups()->orderByDesc('priority')->get() as $group) {
            foreach ($this->matches((array) ($group->permissions ?? []), $permission) as $via) {
                $sources[] = ['type' => 'group', 'label' => 'Group: '.$group->name, 'via' => $via];
            }
        }

        return $sources;
    }

    /**
     * @param  list<string>  $permissions
     * @return array<string, list<array{type: string, label: string, via: ?string}>>
     */
    public function explainMany(User $user, array $permissions): array
    {
        $result = [];
        foreach ($permissions as $permission) {
            $result[$permission] = $this->explain($user, $permission);
        }

        return $result;
    }

    /** @return list<?string> null for an exact grant, or the wildcard that grants it */
    private function matches(array $granted, string $permission): array
    {
        $found = [];
        foreach ($granted as $g) {
            if (! is_string($g)) {
                continue;
            }
            if ($g === $permission) {
                $found[] = null;
            } elseif ($g !== $permission && str_ends_with($g, '*') && str_starts_with($permission, rtrim($g, '*'))) {
                $found[] = $g;
            }
        }

        return $found;
    }
}
