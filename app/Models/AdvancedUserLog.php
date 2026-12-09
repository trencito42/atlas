<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancedUserLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'ip_address',
        'user_agent',
        'action_type',
        'action_description',
        'url',
        'http_method',
        'post_data',
        'get_data',
        'referrer',
        'browser_info',
        'screen_resolution',
        'is_mobile',
        'country',
        'city',
        'devtools_detected',
        'time_on_page',
        'form_data',
        'click_data',
        'additional_data',
    ];

    protected $casts = [
        'browser_info' => 'array',
        'form_data' => 'array',
        'click_data' => 'array',
        'additional_data' => 'array',
        'is_mobile' => 'boolean',
        'devtools_detected' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes pentru filtrare
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByAction($query, $action)
    {
        return $query->where('action_type', $action);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    public function scopeByIP($query, $ip)
    {
        return $query->where('ip_address', $ip);
    }

    public function scopeDevToolsDetected($query)
    {
        return $query->where('devtools_detected', true);
    }

    public function scopeRecent($query, $hours = 24)
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }
}
