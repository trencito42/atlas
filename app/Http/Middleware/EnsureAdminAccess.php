<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Allow if user is Spatie 'Admin' role OR has admin panel permission via groups
        if ($user->hasRole('Admin') || $user->hasGroupPermission('access_admin_panel')) {
            return $next($request);
        }

        throw new HttpException(403, 'Admin access required.');
    }
}

