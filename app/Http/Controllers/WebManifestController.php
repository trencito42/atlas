<?php

namespace App\Http\Controllers;

use App\Platform\Settings\CommunitySettings;
use Illuminate\Http\JsonResponse;

/** The PWA manifest, filled in with the community's own name and description. */
class WebManifestController extends Controller
{
    public function __invoke(CommunitySettings $community): JsonResponse
    {
        $manifest = json_decode((string) file_get_contents(resource_path('pwa/manifest.json')), true) ?: [];

        $name = $community->name();
        $manifest['name'] = $name;
        $manifest['short_name'] = mb_substr($name, 0, 12);
        $manifest['description'] = $community->tagline() ?: $name;

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
