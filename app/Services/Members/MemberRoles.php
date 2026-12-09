<?php

namespace App\Services\Members;

use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Site roles (Admin, Moderator, Member) and the primary group that follows them.
 *
 * Shared by the single-role endpoints, the Admin toggle and the member editor.
 * The member's groups are replaced by the one group that matches their highest
 * role, as the legacy AdminController did.
 */
class MemberRoles
{
    public const ROLES = ['Admin', 'Moderator', 'Member'];

    /** Highest role first => the group it maps to. */
    private const GROUP_FOR_ROLE = [
        'Admin' => 'Administrator',
        'Moderator' => 'Moderator',
        'Member' => 'Member',
    ];

    /** Whether applying $roles to $user would take the Admin role away from the acting admin. */
    public function wouldDemoteSelf(User $user, User $actor, array $roles): bool
    {
        return $user->id === $actor->id && ! in_array('Admin', $roles, true);
    }

    /** @return bool false when the member already had the role (the primary group is still re-synced) */
    public function assign(User $user, string $role): bool
    {
        $changed = ! $user->hasRole($role);
        DB::transaction(function () use ($user, $role, $changed) {
            if ($changed) {
                $user->assignRole($role);
            }
            $this->syncPrimaryGroup($user);
        });
        $this->flush();

        return $changed;
    }

    /** @return bool false when the member did not have the role (the primary group is still re-synced) */
    public function remove(User $user, string $role): bool
    {
        $changed = $user->hasRole($role);
        DB::transaction(function () use ($user, $role, $changed) {
            if ($changed) {
                $user->removeRole($role);
            }
            $this->syncPrimaryGroup($user);
        });
        $this->flush();

        return $changed;
    }

    /** @param  list<string>  $roles */
    public function sync(User $user, array $roles): void
    {
        DB::transaction(function () use ($user, $roles) {
            $user->syncRoles($roles);
            $this->syncPrimaryGroup($user, allowEmpty: true);
        });
        $this->flush();
    }

    /**
     * Put the member in the group of their highest role. A member left without
     * any role gets the Member role and group back, unless $allowEmpty (the
     * editor may save a member with no roles, as before).
     */
    private function syncPrimaryGroup(User $user, bool $allowEmpty = false): void
    {
        $roles = $user->unsetRelation('roles')->getRoleNames();
        $highest = collect(self::ROLES)->first(fn (string $role) => $roles->contains($role));

        if ($highest === null) {
            if ($allowEmpty) {
                return;
            }
            $highest = 'Member';
            $user->assignRole('Member');
        }

        $group = Group::where('name', self::GROUP_FOR_ROLE[$highest])->first();
        if ($group) {
            $user->groups()->sync([$group->id]);
        }
    }

    /** Spatie's cache, so gates and @role see the change on the next request. */
    private function flush(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
