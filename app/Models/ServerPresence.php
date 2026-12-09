<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerPresence extends Model
{
    use HasFactory;
    
    protected $table = 'server_presence';
    
    protected $fillable = [
        'user_id',
        'server_id',
        'steam_id',
        'player_name',
        'first_seen_at',
        'last_seen_at',
        'is_online',
        'notified_followers',
    ];
    
    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'is_online' => 'boolean',
        'notified_followers' => 'boolean',
    ];
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
