<?php

namespace App\Platform\Modules;

/**
 * Decides whether this installation may enable a module.
 *
 * The licensing phase replaces the default binding with an implementation
 * backed by an offline-verified signed licence. Until then every module is
 * allowed (open development build).
 */
interface Entitlements
{
    /** Null when allowed, otherwise a human-readable reason. */
    public function denialReason(ModuleManifest $manifest): ?string;
}
