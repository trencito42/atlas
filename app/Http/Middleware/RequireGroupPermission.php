<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RequireGroupPermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->hasGroupPermission($permission)) {
            return $next($request);
        }

        // Backward compatibility: allow Spatie permission if defined
        if (method_exists($user, 'can') && $user->can($permission)) {
            return $next($request);
        }

        throw new HttpException(403, 'You do not have permission to access this resource.');
    }
}
