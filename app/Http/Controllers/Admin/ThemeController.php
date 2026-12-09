<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Platform\Themes\ThemeManager;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/** Admin → Appearance → Themes: list, preview and activate community themes. */
class ThemeController extends Controller
{
    public function index(ThemeManager $themes)
    {
        return view('admin.appearance.themes', [
            'themes' => $themes->all(),
            'activeId' => $themes->activeId(),
            'fallingBack' => $themes->isFallingBack(),
            'previewing' => session(ThemeManager::PREVIEW_SESSION_KEY),
            'platformVersion' => ThemeManager::platformVersion(),
        ]);
    }

    public function activate(Request $request, ThemeManager $themes, string $theme)
    {
        try {
            $activated = $themes->activate($theme);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $request->session()->forget(ThemeManager::PREVIEW_SESSION_KEY);
        AuditLogger::logAdmin('theme.activated', 'settings', null, ['theme' => $activated->id, 'version' => $activated->version], $request);

        return redirect()->route('admin.appearance.themes')->with('success', "{$activated->name} is now the community theme.");
    }

    public function preview(Request $request, ThemeManager $themes, string $theme)
    {
        $found = $themes->find($theme);
        if (! $found || ! $found->isUsable()) {
            return back()->with('error', 'This theme cannot be previewed until its problems are fixed.');
        }

        $request->session()->put(ThemeManager::PREVIEW_SESSION_KEY, $found->id);

        return redirect('/');
    }

    public function stopPreview(Request $request)
    {
        $request->session()->forget(ThemeManager::PREVIEW_SESSION_KEY);

        return redirect()->route('admin.appearance.themes');
    }
}
