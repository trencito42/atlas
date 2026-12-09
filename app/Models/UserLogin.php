<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLogin extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'login_date', 'ip_address'];

    protected $casts = [
        'login_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get logins for a specific date
     */
    public function scopeOnDate($query, $date)
    {
        return $query->where('login_date', $date);
    }

    /**
     * Scope to get consecutive login days
     */
    public function scopeConsecutiveDays($query, $userId, $startDate, $days)
    {
        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $dates[] = now()->subDays($i)->toDateString();
        }

        return $query->where('user_id', $userId)
                    ->whereIn('login_date', $dates);
    }
}
