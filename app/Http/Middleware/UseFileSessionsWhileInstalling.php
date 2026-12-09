<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The installer runs before the sessions table exists, so it keeps its own
 * session in files regardless of SESSION_DRIVER.
 */
class UseFileSessionsWhileInstalling
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['session.driver' => 'file', 'session.cookie' => 'platform_installer']);

        return $next($request);
    }
}
