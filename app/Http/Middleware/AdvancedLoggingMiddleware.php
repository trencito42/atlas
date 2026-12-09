<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AdvancedLogger;
use Illuminate\Support\Facades\Auth;

class AdvancedLoggingMiddleware
{
    private $logger;

    // Routes that should be logged (important actions only)
    private $importantRoutes = [
        'login', 'logout', 'register', 'password.', 
        'admin.', 'profile.', 'subscriptions.',
        'topics.store', 'posts.store', 'conversations.store',
        'chat.store', 'appeals.', 'payments.'
    ];

    // Skip logging for these routes (performance critical or too frequent)
    private $skipRoutes = [
        'chat.index', 'notifications.', 'api.', 
        'livewire.', 'telescope.', '.css', '.js', '.png', '.jpg', '.ico'
    ];

    public function __construct(AdvancedLogger $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip logging for unauthenticated users completely
        if (!Auth::check()) {
            return $next($request);
        }

        // Skip logging for performance-critical or frequent routes
        $path = $request->path();
        $route = $request->route() ? $request->route()->getName() : null;
        
        if ($this->shouldSkipLogging($path, $route)) {
            return $next($request);
        }

        $startTime = microtime(true);
        
        // Only log important actions
        if ($this->shouldLogRequest($request, $route)) {
            $this->logger->logPageView();
        }

        $response = $next($request);

        // Only log slow requests (>2 seconds) or important actions
        $endTime = microtime(true);
        $duration = ($endTime - $startTime) * 1000;

        if ($duration > 2000 || $this->shouldLogRequest($request, $route)) {
            $this->logger->log('page_load_time', 'Page load completed', [
                'duration_ms' => round($duration, 2),
                'response_code' => $response->getStatusCode(),
                'path' => $path,
                'route' => $route,
                'slow_request' => $duration > 2000
            ]);
        }

        return $response;
    }

    private function shouldSkipLogging($path, $route): bool
    {
        foreach ($this->skipRoutes as $skipPattern) {
            if (str_contains($path, $skipPattern) || ($route && str_contains($route, $skipPattern))) {
                return true;
            }
        }
        return false;
    }

    private function shouldLogRequest($request, $route): bool
    {
        // Log POST, PUT, DELETE requests (actions)
        if (in_array($request->method(), ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            return true;
        }

        // Log important routes
        if ($route) {
            foreach ($this->importantRoutes as $importantPattern) {
                if (str_contains($route, $importantPattern)) {
                    return true;
                }
            }
        }

        return false;
    }
}
