<?php

namespace App\Http\Middleware;

use App\Platform\Installer\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends every request to the web installer until the platform is installed.
 * After installation this is a single file_exists() check.
 */
class RedirectToInstaller
{
    public function __construct(private readonly Installer $installer) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install', 'install/*') || $this->installer->isInstalled()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'The platform is not installed yet.'], 503);
        }

        return redirect('/install');
    }
}
