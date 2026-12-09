<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GlobalBanCheck
{
    /**
     * Global middleware to ensure banned users are redirected appropriately
     * This handles all authentication-related ban redirection
     */
    public function handle(Request $request, Closure $next)
    {
        // Only check for logged in users - skip all processing for guests
        if (!Auth::check()) {
            return $next($request);
        }
        
        $user = Auth::user();
        
        // Only process if user is actually banned
        if (!$user->is_site_banned) {
            return $next($request);
        }

        // Allow access only to appeals routes and logout
        $path = $request->path();
        $allowedPaths = [
            'appeals',
            'appeals/create', 
            'appeals/store',
            'appeals/show',
            'logout',
            'banned',
            'email/verification-notification',
            'verify-email'
        ];
        
        // Check for roles or permissions that can bypass ban restrictions
        if ($user->hasRole(['Admin', 'Moderator']) || 
            $user->hasPermissionTo('bypass_site_ban')) {
            return $next($request);
        }
        
        // Check if the path is allowed using exact or prefix matching
        $isAllowedPath = false;
        
        // Direct match for simple paths
        if (in_array($path, $allowedPaths)) {
            $isAllowedPath = true;
        } else {
            // Check for path prefixes
            foreach ($allowedPaths as $allowedPath) {
                if (str_starts_with($path, $allowedPath . '/')) {
                    $isAllowedPath = true;
                    break;
                }
            }
        }
        
        // Also allow any route that has 'verification' in it to prevent redirect loops
        if (str_contains($path, 'verification')) {
            $isAllowedPath = true;
        }
        
        // If path is not allowed, redirect to banned page
        if (!$isAllowedPath) {
            // Avoid redirect loops by checking if we're already on the banned page
            if ($request->routeIs('banned')) {
                return $next($request);
            }
            
            return redirect()->route('banned');
        }

        return $next($request);
    }
}