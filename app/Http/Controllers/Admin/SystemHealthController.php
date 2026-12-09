<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Platform\Health\HealthChecker;
use App\Platform\Modules\ModuleManager;

class SystemHealthController extends Controller
{
    public function __invoke(HealthChecker $health, ModuleManager $modules)
    {
        $checks = $health->run();

        return view('admin.system.health', [
            'checks' => $checks,
            'counts' => array_count_values(array_map(fn ($c) => $c->status, $checks)),
            'platform' => config('product.platform'),
            'modules' => $modules->overview(),
        ]);
    }
}
