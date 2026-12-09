<?php

namespace App\Platform\Modules;

enum ModuleState: string
{
    /** Present on disk, never installed. Not stored; derived. */
    case Discovered = 'discovered';
    /** Migrations ran, code not loaded. */
    case Installed = 'installed';
    /** Code loaded on every request. */
    case Enabled = 'enabled';
    /** Code not loaded; data and schema kept. */
    case Disabled = 'disabled';
    /** Removed from the platform; data kept unless purged. */
    case Uninstalled = 'uninstalled';
    /** Last lifecycle action failed; see last_error. */
    case Failed = 'failed';
}
