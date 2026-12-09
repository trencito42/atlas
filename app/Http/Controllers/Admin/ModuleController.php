<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Platform\Modules\ModuleException;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRepository;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/**
 * Admin → Modules: turn optional features on and off.
 *
 * Purging module data is deliberately not offered here; it is a CLI-only
 * operation (`php artisan module uninstall <id> --purge`) that asks for
 * confirmation and should follow a backup.
 */
class ModuleController extends Controller
{
    public function __construct(private readonly ModuleManager $modules)
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    public function index(ModuleRepository $repository)
    {
        return view('admin.modules.index', [
            'modules' => $this->modules->overview(),
            'manifestErrors' => $repository->errors(),
            'manager' => $this->modules,
        ]);
    }

    public function update(Request $request, string $module)
    {
        $action = $request->validate(['action' => 'required|in:enable,disable,uninstall'])['action'];

        try {
            match ($action) {
                'enable' => $this->modules->enable($module),
                'disable' => $this->modules->disable($module),
                'uninstall' => $this->modules->uninstall($module),
            };
        } catch (ModuleException $e) {
            return back()->withErrors(['module' => $e->getMessage()]);
        }

        AuditLogger::logAdmin('module.' . $action, 'module', null, ['module' => $module], $request);

        $verb = ['enable' => 'enabled', 'disable' => 'disabled', 'uninstall' => 'uninstalled (data kept)'][$action];

        return redirect()->route('admin.modules.index')->with('success', "{$module} {$verb}.");
    }
}
