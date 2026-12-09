<?php

namespace App\Platform\Licensing;

use App\Platform\Modules\Entitlements;
use App\Platform\Modules\ModuleManifest;

/**
 * Module entitlements backed by the signed licence.
 *
 * - Free/core modules are always allowed.
 * - Licensed modules need a valid licence that lists them (or "*").
 * - This is only consulted when ENABLING a module. Modules that are already
 *   enabled keep running when a licence expires or is removed: expiry never
 *   switches a community's features off.
 */
class LicensedEntitlements implements Entitlements
{
    public const FREE_EDITIONS = ['core', 'free'];

    public function __construct(private readonly LicenceManager $licences) {}

    public function denialReason(ModuleManifest $manifest): ?string
    {
        if (! $this->licences->enforced() || in_array($manifest->edition, self::FREE_EDITIONS, true)) {
            return null;
        }

        $licence = $this->licences->current();
        if (! $licence) {
            return $this->licences->error()
                ? 'The installed licence is not valid: '.$this->licences->error()
                : "{$manifest->name} is a licensed module. Add your licence in Admin → System → License.";
        }
        if (! $licence->coversModule($manifest->id)) {
            return "Your licence does not include {$manifest->name}.";
        }

        return null;
    }
}
