<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusUpdateLike extends Model
{
    use HasFactory;

    protected $fillable = ['status_update_id', 'user_id'];

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusUpdate::class, 'status_update_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
