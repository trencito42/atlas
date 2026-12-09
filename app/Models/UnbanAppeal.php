<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnbanAppeal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'steam_id', 'sb_bid', 'reason', 'message', 'appeal_type', 'server_id', 'status', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Server::class);
    }
}
