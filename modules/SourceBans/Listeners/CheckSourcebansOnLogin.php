<?php

namespace Modules\SourceBans\Listeners;

use Illuminate\Auth\Events\Login;
use Modules\SourceBans\Services\SourcebansRepository;

class CheckSourcebansOnLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user || empty($user->steam_id)) {
            session()->forget('sourcebans.ban_notice');

            return;
        }

        $repo = app(SourcebansRepository::class);
        // Check bans across all configured per-server SourceBans DBs (and global if present)
        $active = $repo->activeBansForSteam64AcrossAllServers((string) $user->steam_id);
        if (empty($active) && $repo->isConfigured()) {
            // Fallback to global connection if available
            $active = $repo->activeBansForSteam64((string) $user->steam_id);
        }
        if (! empty($active)) {
            // Use the most recent ban
            $ban = $active[0];
            session(['sourcebans.ban_notice' => [
                'reason' => $ban['reason'] ?? 'No reason',
                'created_at' => isset($ban['created']) ? (int) $ban['created'] : null,
                'ends' => isset($ban['ends']) ? (int) $ban['ends'] : 0,
                'length' => isset($ban['length']) ? (int) $ban['length'] : 0,
                'aid' => $ban['aid'] ?? null,
                'sid' => $ban['sid'] ?? null,
                'bid' => $ban['bid'] ?? null,
            ]]);
        } else {
            session()->forget('sourcebans.ban_notice');
        }
    }
}
