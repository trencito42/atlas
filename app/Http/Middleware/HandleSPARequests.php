<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleSPARequests
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        
        // Check if this is an SPA request
        if ($request->header('X-SPA-Request') && $request->ajax()) {
            // If it's a redirect response, let it pass through
            if ($response->isRedirection()) {
                return $response;
            }
            
            // Extract only the content portion from the full HTML response
            $content = $response->getContent();
            
            // Find the app-content div and extract its content
            if (preg_match('/<div id="app-content"[^>]*>(.*?)<\/div>\s*<\/main>/s', $content, $matches)) {
                $extractedContent = '<div id="app-content" class="container mx-auto px-4 sm:px-6 lg:px-8">' . $matches[1] . '</div>';
                $response->setContent($extractedContent);
            }
        }
        
        return $response;
    }
}
