<?php

namespace App\Console\Commands;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Console\Command;

class RemoveUserBadge extends Command
{
    protected $signature = 'user:badge-remove {username} {badge}';

    protected $description = 'Remove a specific badge from a user by username and badge name/slug';

    public function handle(): int
    {
        $username = (string) $this->argument('username');
        $badgeArg = (string) $this->argument('badge');

        // Case-insensitive match on username
        $user = User::whereRaw('LOWER(name) = ?', [mb_strtolower($username)])->first();
        if (! $user) {
            $this->error("User '{$username}' not found");

            return 1;
        }

        // Try badge by name (case-insensitive) or slug
        $badge = Badge::whereRaw('LOWER(name) = ?', [mb_strtolower($badgeArg)])
            ->orWhereRaw('LOWER(slug) = ?', [mb_strtolower($badgeArg)])
            ->first();
        if (! $badge) {
            $this->error("Badge '{$badgeArg}' not found");

            return 2;
        }

        // If the user doesn't currently have it, report and exit gracefully
        $hasBadge = $user->badges()->where('badges.id', $badge->id)->exists();
        if (! $hasBadge) {
            $this->info("User '{$user->name}' does not have badge '{$badge->name}'. Nothing to remove.");

            return 0;
        }

        $user->badges()->detach($badge->id);
        $this->info("Removed badge '{$badge->name}' from user '{$user->name}'.");

        return 0;
    }
}
