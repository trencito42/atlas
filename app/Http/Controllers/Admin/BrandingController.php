<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBrandingRequest;
use App\Platform\Settings\CommunitySettings;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;

/** Admin → Appearance → Branding: the community's name, contact and images. */
class BrandingController extends Controller
{
    private const IMAGES = ['logo' => 'community.logo', 'favicon' => 'community.favicon', 'social_image' => 'community.social_image'];

    public function edit(CommunitySettings $community)
    {
        return view('admin.appearance.branding', [
            'values' => $community->all(),
            'community' => $community,
            'locales' => config('platform.locales', ['en' => 'English']),
        ]);
    }

    public function update(UpdateBrandingRequest $request, CommunitySettings $community)
    {
        $data = $request->validated();

        $values = [
            'community.name' => $data['name'],
            'community.tagline' => $data['tagline'] ?? '',
            'community.description' => $data['description'] ?? '',
            'community.support_email' => $data['support_email'] ?? null,
            'community.locale' => $data['locale'],
            'community.show_powered_by' => $request->boolean('show_powered_by'),
        ];

        foreach (self::IMAGES as $field => $key) {
            $current = $community->get($key);
            if ($request->boolean("remove_{$field}") && $current) {
                Storage::disk('public')->delete($current);
                $values[$key] = null;
            }
            if ($request->hasFile($field)) {
                if ($current) {
                    Storage::disk('public')->delete($current);
                }
                $values[$key] = $request->file($field)->store('branding', 'public');
            }
        }

        $community->update($values);

        AuditLogger::logAdmin('branding.updated', 'settings', null, ['fields' => array_keys($values)], $request);

        return redirect()->route('admin.appearance.branding')->with('success', 'Branding saved.');
    }
}
