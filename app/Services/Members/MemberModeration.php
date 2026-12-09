<?php

namespace App\Services\Members;

use App\Models\Group;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Site bans and verification, shared by single and bulk admin actions. */
class MemberModeration
{
    public function ban(User $user, User $actor, ?string $reason = null, ?Carbon $until = null): void
    {
        DB::transaction(function () use ($user, $actor, $reason, $until) {
            $user->site_banned_at = now();
            $user->site_banned_until = $until;
            $user->site_ban_reason = $reason;
            $user->site_banned_by = $actor->id;
            $user->save();

            $banned = Group::where('name', 'Banned')->first();
            if ($banned && ! $user->groups()->whereKey($banned->id)->exists()) {
                $user->groups()->attach($banned->id);
            }
        });
    }

    public function unban(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->site_banned_at = null;
            $user->site_banned_until = null;
            $user->site_ban_reason = null;
            $user->site_banned_by = null;
            $user->save();

            $banned = Group::where('name', 'Banned')->first();
            if ($banned) {
                $user->groups()->detach($banned->id);
            }
        });
    }

    public function setVerified(User $user, bool $verified): void
    {
        $user->email_verified_at = $verified ? ($user->email_verified_at ?? now()) : null;
        $user->save();
    }

    /** Administrators and the acting admin are never affected by bulk bans. */
    public function canBan(User $user, User $actor): bool
    {
        return $user->id !== $actor->id && ! $user->hasRole('Admin');
    }
}
