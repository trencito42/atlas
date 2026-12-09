<?php

namespace App\Platform\Modules;

use Illuminate\Database\Eloquent\Model;

/**
 * Persistent lifecycle state of one module (table platform_modules).
 *
 * @property string $module_id
 * @property string $version
 * @property ModuleState $state
 */
class PlatformModule extends Model
{
    protected $table = 'platform_modules';

    protected $fillable = [
        'module_id', 'version', 'state', 'last_error',
        'installed_at', 'enabled_at', 'disabled_at',
    ];

    protected $casts = [
        'state' => ModuleState::class,
        'installed_at' => 'datetime',
        'enabled_at' => 'datetime',
        'disabled_at' => 'datetime',
    ];
}
