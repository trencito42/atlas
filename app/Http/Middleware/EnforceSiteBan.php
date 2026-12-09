<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnforceSiteBan
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        
        // Only check bans for authenticated users
        if (!$user || !$user->is_site_banned) {
            return $next($request);
        }

        // Allow GET requests to browse and allow appeals routes  
        $method = strtoupper($request->getMethod());
        $path = $request->path();
        $isAppeals = str_starts_with($path, 'appeals');
        $isAdmin = str_starts_with($path, 'admin');
        
        // Prevent redirect loops by avoiding redirects from banned page
        $isBannedRoute = $request->routeIs('banned');
        
        if (in_array($method, ['POST','PUT','PATCH','DELETE']) && !$isAppeals && !$isAdmin && !$isBannedRoute) {
            return redirect()->route('appeals.create')
                ->with('error', 'Your account is banned. You may submit an appeal.');
        }

        return $next($request);
    }
}

