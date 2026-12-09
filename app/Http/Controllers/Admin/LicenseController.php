<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Platform\Licensing\InvalidLicence;
use App\Platform\Licensing\LicenceManager;
use App\Platform\Modules\ModuleManager;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/** Admin → System → License. */
class LicenseController extends Controller
{
    public function show(LicenceManager $licences, ModuleManager $modules)
    {
        return view('admin.system.license', [
            'status' => $licences->status(),
            'modules' => $modules->overview(),
        ]);
    }

    public function update(Request $request, LicenceManager $licences)
    {
        $data = $request->validate([
            'licence' => ['required_without:licence_file', 'nullable', 'string', 'max:20000'],
            'licence_file' => ['required_without:licence', 'nullable', 'file', 'max:64'],
        ]);
        $document = $request->hasFile('licence_file')
            ? (string) file_get_contents($request->file('licence_file')->getRealPath())
            : (string) $data['licence'];

        try {
            $licence = $licences->install($document);
        } catch (InvalidLicence $e) {
            return back()->withErrors(['licence' => $e->getMessage()]);
        }

        AuditLogger::logAdmin('licence.installed', 'settings', null, ['licence_id' => $licence->id, 'key_id' => $licence->keyId], $request);

        return redirect()->route('admin.license')->with('success', 'Licence verified and saved.');
    }

    public function destroy(Request $request, LicenceManager $licences)
    {
        $licences->remove();
        AuditLogger::logAdmin('licence.removed', 'settings', null, [], $request);

        return redirect()->route('admin.license')->with('success', 'Licence removed. Enabled modules keep running.');
    }
}
