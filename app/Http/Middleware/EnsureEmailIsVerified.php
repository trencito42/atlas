<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use App\Providers\RouteServiceProvider;

class EnsureEmailIsVerified
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // If no user is logged in or user has verified their email, proceed
        if (! $request->user() ||
            !($request->user() instanceof MustVerifyEmail) ||
            $request->user()->hasVerifiedEmail()) {
            return $next($request);
        }
            
        // At this point, we have a logged-in user who hasn't verified their email
        
        // Exclude verification routes to avoid infinite redirect
        if ($request->routeIs('verification.*') || 
            str_contains($request->path(), 'verify-email') || 
            str_contains($request->path(), 'verification') ||
            $request->routeIs('logout') || 
            $request->routeIs('banned') || 
            $request->routeIs('appeals.*')) {
            return $next($request);
        }
        
        // Check if user is banned, if so redirect to banned page instead
        if ($request->user() && $request->user()->is_site_banned) {
            return redirect()->route('banned');
        }
            
        // Store the current URL to return to after verification
        if (!$request->is('/') && !$request->routeIs('home')) {
            session()->put('url.intended', $request->url());
        }
            
        // Flash a message to explain why they're being redirected
        session()->flash('warning', 'You need to verify your email address before accessing this page. Please check your inbox for a verification link.');
        
        // Redirect to email verification notice
        return Redirect::route('verification.notice');
    }
}