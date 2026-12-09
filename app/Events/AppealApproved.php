<?php

namespace App\Events;

use App\Models\UnbanAppeal;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Domain event: a moderator approved an unban appeal. Core lifts site bans
 * itself; modules (e.g. gaming.sourcebans) lift the bans they manage.
 */
class AppealApproved
{
    use Dispatchable;

    public function __construct(
        public readonly UnbanAppeal $appeal,
        public readonly ?User $reviewer,
    ) {
    }
}
