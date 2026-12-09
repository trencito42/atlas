<?php

namespace App\Http\Middleware;

use App\Platform\Admin\AdminCapabilities;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Admin CP gate. Administrators pass; other staff need `access_admin_panel` and
 * the permission AdminCapabilities maps to this route (unlisted routes are Admin-only).
 */
class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        if (AdminCapabilities::allows($user, $request->route()?->getName())) {
            return $next($request);
        }

        throw new HttpException(403, AdminCapabilities::canEnter($user)
            ? 'This part of the Admin CP needs a permission your group does not have.'
            : 'Admin access required.');
    }
}
