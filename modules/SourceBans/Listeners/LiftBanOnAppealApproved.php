<?php

namespace Modules\SourceBans\Listeners;

use App\Events\AppealApproved;
use App\Models\Server;
use Illuminate\Support\Facades\Log;

/**
 * Marks the SourceBans++ ban as removed when its server-ban appeal is approved.
 * Moved from AppealController::unbannFromSourceBans().
 */
class LiftBanOnAppealApproved
{
    public function handle(AppealApproved $event): void
    {
        $appeal = $event->appeal;
        if ($appeal->appeal_type !== 'server' || ! $appeal->server_id || ! $appeal->sb_bid) {
            return;
        }

        $server = Server::find($appeal->server_id);
        if (! $server || ! $server->sb_db_host || ! $server->sb_db_database) {
            return;
        }

        // The prefix is interpolated into the table name; only allow identifiers.
        $prefix = (string) ($server->sb_db_prefix ?: '');
        if (! preg_match('/^[A-Za-z0-9_]*$/', $prefix)) {
            Log::warning('SourceBans unban skipped: invalid table prefix', ['server_id' => $server->id]);

            return;
        }

        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $server->sb_db_host, (int) ($server->sb_db_port ?: 3306), $server->sb_db_database);
            $pdo = new \PDO($dsn, $server->sb_db_username, $server->sb_db_password, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_TIMEOUT => 5,
            ]);

            $reviewer = $event->reviewer?->name ?? 'system';
            $stmt = $pdo->prepare("UPDATE `{$prefix}bans` SET RemoveType = 'U', RemovedOn = UNIX_TIMESTAMP(), ureason = ? WHERE bid = ? AND RemoveType IS NULL");
            $stmt->execute(["Appeal #{$appeal->id} approved by {$reviewer}", (int) $appeal->sb_bid]);
        } catch (\Throwable $e) {
            Log::error('Failed to lift SourceBans ban', ['appeal_id' => $appeal->id, 'error' => $e->getMessage()]);
        }
    }
}
