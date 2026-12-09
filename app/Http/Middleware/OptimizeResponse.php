<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OptimizeResponse
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        
        // Only apply optimizations to successful responses
        if ($response->getStatusCode() !== 200) {
            return $response;
        }
        
        // Add caching headers for static content
        if ($this->isStaticContent($request)) {
            $response->headers->set('Cache-Control', 'public, max-age=31536000'); // 1 year
            $response->headers->set('Expires', gmdate('D, d M Y H:i:s T', time() + 31536000));
        } elseif ($this->isCacheableContent($request)) {
            // Cache forum lists, server pages, etc. for 5 minutes
            $response->headers->set('Cache-Control', 'public, max-age=300');
            $response->headers->set('Expires', gmdate('D, d M Y H:i:s T', time() + 300));
        }
        
        // Add performance headers
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        
        // Enable compression if not already handled by server
        if (!$response->headers->has('Content-Encoding') && $this->shouldCompress($request, $response)) {
            $content = $response->getContent();
            if (function_exists('gzencode') && strlen($content) > 1024) {
                $compressed = gzencode($content);
                if ($compressed !== false && strlen($compressed) < strlen($content)) {
                    $response->setContent($compressed);
                    $response->headers->set('Content-Encoding', 'gzip');
                    $response->headers->set('Content-Length', strlen($compressed));
                }
            }
        }
        
        return $response;
    }
    
    /**
     * Check if the request is for static content
     */
    private function isStaticContent(Request $request): bool
    {
        $path = $request->path();
        return preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|woff|woff2|ttf|ico)$/', $path);
    }
    
    /**
     * Check if the content can be cached
     */
    private function isCacheableContent(Request $request): bool
    {
        $path = $request->path();
        
        // Cache forum index, server pages, public profiles
        return preg_match('/^(forums|servers|profile\/.+)$/', $path) && 
               $request->method() === 'GET' && 
               !$request->user(); // Don't cache for authenticated users
    }
    
    /**
     * Check if response should be compressed
     */
    private function shouldCompress(Request $request, Response $response): bool
    {
        $acceptEncoding = $request->headers->get('Accept-Encoding', '');
        $contentType = $response->headers->get('Content-Type', '');
        
        return strpos($acceptEncoding, 'gzip') !== false &&
               (strpos($contentType, 'text/') === 0 || 
                strpos($contentType, 'application/json') === 0 ||
                strpos($contentType, 'application/javascript') === 0);
    }
}