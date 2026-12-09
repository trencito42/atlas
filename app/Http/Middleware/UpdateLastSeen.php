<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records when a member was last active.
 *
 * "Online" means active in the last 5 minutes, so the timestamp is written at most
 * once per THROTTLE_SECONDS instead of on every request (one UPDATE per page view,
 * asset XHR and poll before).
 */
class UpdateLastSeen
{
    public const THROTTLE_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ($user->last_seen === null || $user->last_seen->lt(now()->subSeconds(self::THROTTLE_SECONDS)))) {
            $user->forceFill(['last_seen' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
