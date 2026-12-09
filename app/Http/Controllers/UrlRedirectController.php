<?php

namespace App\Http\Controllers;

use App\Models\ShortenedUrl;
use Illuminate\Http\Request;

class UrlRedirectController extends Controller
{
    /**
     * Handle shortened URL redirects
     */
    public function redirect(string $keyword)
    {
        $shortenedUrl = ShortenedUrl::where('short_keyword', $keyword)
            ->where('is_active', true)
            ->first();

        if (!$shortenedUrl) {
            abort(404, 'Shortened URL not found or inactive');
        }

        // Check if URL is expired
        if (!$shortenedUrl->isActive()) {
            abort(404, 'Shortened URL has expired');
        }

        // Record the click
        $shortenedUrl->recordClick();

        // Redirect to the original URL
        return redirect($shortenedUrl->original_url, 301);
    }
}
