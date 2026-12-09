<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformUpdate;
use App\Platform\Updates\Release;
use App\Platform\Updates\ReleaseFeed;
use App\Platform\Updates\UpdateException;
use App\Platform\Updates\UpdatePolicy;
use App\Platform\Updates\Updater;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → System → Updates. */
class UpdatesController extends Controller
{
    public function index(ReleaseFeed $feed, UpdatePolicy $policy)
    {
        $installed = (string) config('product.platform.version');
        $releases = [];
        $feedError = null;
        if ($feed->configured()) {
            try {
                foreach ($feed->releases() as $release) {
                    if ($release->isNewerThan($installed)) {
                        $releases[] = ['release' => $release, 'decision' => $policy->evaluate($release, $installed)];
                    }
                }
            } catch (UpdateException $e) {
                $feedError = $e->getMessage();
            }
        }

        return view('admin.system.updates', [
            'installed' => $installed,
            'configured' => $feed->configured(),
            'feedError' => $feedError,
            'releases' => $releases,
            'mode' => $policy->autoApplyMode(),
            'history' => PlatformUpdate::with('starter')->latest('id')->limit(20)->get(),
        ]);
    }

    public function policy(Request $request, UpdatePolicy $policy)
    {
        $data = $request->validate(['mode' => ['required', Rule::in(UpdatePolicy::MODES)]]);
        $policy->setAutoApplyMode($data['mode']);
        AuditLogger::logAdmin('updates.policy_changed', 'settings', null, ['mode' => $data['mode']], $request);

        return back()->with('success', 'Automatic update policy saved.');
    }

    public function apply(Request $request, ReleaseFeed $feed, Updater $updater, string $version)
    {
        $data = $request->validate([
            'confirm_major' => ['nullable', 'string', 'max:32'],
            'database_backup_confirmed' => ['sometimes', 'boolean'],
        ]);
        $release = collect($feed->releases())->first(fn (Release $r) => $r->version === $version);
        abort_unless($release, 404);

        AuditLogger::logAdmin('updates.started', 'system', null, ['version' => $version], $request);
        try {
            $record = $updater->apply($release, [
                'approved' => true,
                'confirm_major' => $data['confirm_major'] ?? null,
                'database_backup_confirmed' => $request->boolean('database_backup_confirmed'),
                'actor_id' => $request->user()->id,
            ]);
        } catch (UpdateException $e) {
            return redirect()->route('admin.updates')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.updates')->with('success', "Updated to {$record->to_version}.");
    }

    public function restore(Request $request, Updater $updater, PlatformUpdate $update)
    {
        try {
            $updater->restore($update);
        } catch (UpdateException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLogger::logAdmin('updates.restored', 'system', null, ['update_id' => $update->id], $request);

        return back()->with('success', 'Previous files restored. The database was not changed.');
    }
}
