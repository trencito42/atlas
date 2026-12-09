<?php

namespace App\Listeners;

use App\Models\Group;
use App\Models\User;
use Illuminate\Auth\Events\Login;

class SyncGroupsFromRolesOnLogin
{
    public function handle(Login $event): void
    {
        /** @var User $user */
        $user = $event->user;
        if (! $user) {
            return;
        }

        $map = [
            'Admin' => 'Administrator',
            'Moderator' => 'Moderator',
            'Member' => 'Member',
        ];

        foreach ($map as $roleName => $groupName) {
            $group = Group::where('name', $groupName)->first();
            if (! $group) {
                continue;
            }

            if (method_exists($user, 'hasRole') && $user->hasRole($roleName)) {
                // Ensure membership exists if role present
                $user->groups()->syncWithoutDetaching([$group->id]);
            } else {
                // Ensure membership removed if role not present
                $user->groups()->detach($group->id);
            }
        }

        // Keep only the best (highest-priority) group attached
        if (method_exists($user, 'enforceSingleHighestGroup')) {
            $user->enforceSingleHighestGroup();
        }
    }
}
