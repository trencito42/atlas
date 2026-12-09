<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** History of platform updates (Admin → System → Updates). */
class PlatformUpdate extends Model
{
    protected $fillable = [
        'from_version', 'to_version', 'type', 'security', 'automatic', 'status', 'started_by',
        'backup_path', 'database_backup', 'log', 'error', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'security' => 'boolean',
        'automatic' => 'boolean',
        'database_backup' => 'boolean',
        'log' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function note(string $message): void
    {
        $log = $this->log ?? [];
        $log[] = ['at' => now()->toIso8601String(), 'message' => $message];
        $this->log = $log;
        $this->save();
    }
}
