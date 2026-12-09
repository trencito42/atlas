<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusUpdateReplyLike extends Model
{
    use HasFactory;
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'status_update_reply_id',
        'user_id',
    ];
    
    /**
     * Get the reply that was liked.
     */
    public function reply()
    {
        return $this->belongsTo(StatusUpdateReply::class, 'status_update_reply_id');
    }
    
    /**
     * Get the user who liked the reply.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
