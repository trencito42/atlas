<?php

namespace App\Http\Middleware;

use App\Platform\Modules\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;

/**
 * Route guard: `->middleware('module:gaming.sourcebans')`.
 *
 * Module routes are only registered while the module is enabled; this guard
 * also covers cached routes and requests racing a disable.
 */
class EnsureModuleEnabled
{
    public function __construct(private readonly ModuleRegistry $modules)
    {
    }

    public function handle(Request $request, Closure $next, string $moduleId)
    {
        abort_unless($this->modules->isEnabled($moduleId), 404);

        return $next($request);
    }
}
