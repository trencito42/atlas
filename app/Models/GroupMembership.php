<?php

namespace App\Models;

use App\Platform\Permissions\PermissionResolver;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * group_user pivot. Joining or leaving a group changes a member's permissions,
 * so every change invalidates the cached permissions.
 */
class GroupMembership extends Pivot
{
    protected $table = 'group_user';

    protected static function booted(): void
    {
        static::created(fn () => PermissionResolver::flush());
        static::deleted(fn () => PermissionResolver::flush());
    }
}
