<?php

namespace App\Services\Members;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Profile, personal-permission and account changes made from the Admin CP member editor. */
class MemberAccounts
{
    public function __construct(private readonly MemberRoles $roles) {}

    /**
     * Save the member editor form (validated by UpdateMemberRequest).
     * The caller must refuse self-demotion first: nothing here is saved partially.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->name = $data['name'];
            $user->email = $data['email'];
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->member_title = $data['member_title'] ?? null;
            $user->total_xp = $data['total_xp'] ?? 0;
            $user->user_permissions = self::normalisePermissions($data['user_permissions'] ?? []);
            $user->save();

            $this->roles->sync($user, array_values($data['roles'] ?? []));

            // Manual XP: pick the matching level without recalculating XP.
            $user->assignLevelFromManualXp();
        });
    }

    /** @param  array<mixed>  $permissions */
    public function setPersonalPermissions(User $user, array $permissions): void
    {
        // The User model flushes PermissionResolver when user_permissions changes.
        $user->user_permissions = self::normalisePermissions($permissions);
        $user->save();
    }

    /**
     * Your own account and administrators' accounts cannot be deleted from the Admin CP.
     * The legacy `SuperAdmin` exception is kept for installs that created that role by hand;
     * no seeder creates it.
     */
    public function deletionRefusal(User $user, User $actor): ?string
    {
        if ($user->id === $actor->id) {
            return 'You cannot delete your own account.';
        }
        if ($user->hasRole('Admin') && ! $actor->hasRole('SuperAdmin')) {
            return 'You cannot delete another admin account.';
        }

        return null;
    }

    /**
     * Unique, non-empty permission names, in the order given.
     *
     * @param  array<mixed>  $permissions
     * @return list<string>
     */
    public static function normalisePermissions(array $permissions): array
    {
        return array_values(array_unique(array_filter($permissions, fn ($p) => is_string($p) && $p !== '')));
    }
}
