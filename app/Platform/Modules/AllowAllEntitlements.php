<?php

namespace App\Platform\Modules;

/**
 * Development default: no licence checks. Replaced in the licensing phase.
 */
class AllowAllEntitlements implements Entitlements
{
    public function denialReason(ModuleManifest $manifest): ?string
    {
        return null;
    }
}
