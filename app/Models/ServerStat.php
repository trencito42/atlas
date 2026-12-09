<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerStat extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'server_id', 'players', 'max_players', 'map', 'is_online', 'queried_at',
    ];

    protected $casts = [
        'queried_at' => 'datetime',
        'is_online' => 'boolean',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
