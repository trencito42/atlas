<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Log an action performed by a user
     */
    public static function log(string $action, ?string $targetType = null, ?int $targetId = null, ?array $details = null, ?Request $request = null): void
    {
        $userId = Auth::id();

        // If no request provided, try to get it from the container
        if (! $request) {
            $request = app(Request::class);
        }

        AuditLog::create([
            'actor_id' => $userId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'new_values' => $details,
            'ip_address' => $request ? $request->ip() : null,
            'user_agent' => $request ? substr((string) $request->header('User-Agent'), 0, 512) : null,
        ]);
    }

    /**
     * Log user authentication events
     */
    public static function logAuth(string $action, ?Request $request = null): void
    {
        $userId = Auth::id();

        self::log("auth.{$action}", 'user', $userId, [
            'method' => $request ? $request->method() : 'unknown',
            'url' => $request ? $request->fullUrl() : null,
        ], $request);
    }

    /**
     * Log forum/topic related actions
     */
    public static function logForum(string $action, string $type, int $id, ?array $details = null, ?Request $request = null): void
    {
        self::log("forum.{$action}", $type, $id, $details, $request);
    }

    /**
     * Log profile/user related actions
     */
    public static function logProfile(string $action, ?int $userId = null, ?array $details = null, ?Request $request = null): void
    {
        $targetUserId = $userId ?: Auth::id();
        self::log("profile.{$action}", 'user', $targetUserId, $details, $request);
    }

    /**
     * Log admin actions
     */
    public static function logAdmin(string $action, ?string $targetType = null, ?int $targetId = null, ?array $details = null, ?Request $request = null): void
    {
        self::log("admin.{$action}", $targetType, $targetId, $details, $request);
    }

    /**
     * Log chat related actions
     */
    public static function logChat(string $action, ?int $messageId = null, ?array $details = null, ?Request $request = null): void
    {
        self::log("chat.{$action}", $messageId ? 'chat_message' : null, $messageId, $details, $request);
    }

    /**
     * Log server related actions
     */
    public static function logServer(string $action, ?int $serverId = null, ?array $details = null, ?Request $request = null): void
    {
        self::log("server.{$action}", $serverId ? 'server' : null, $serverId, $details, $request);
    }

    /**
     * Log status update related actions
     */
    public static function logStatus(string $action, ?int $statusId = null, ?array $details = null, ?Request $request = null): void
    {
        self::log("status.{$action}", $statusId ? 'status_update' : null, $statusId, $details, $request);
    }
}
