<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'actor_id',
        'action',
        'target_type',
        'target_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Default attributes to avoid DB insert errors when callers omit fields.
     */
    protected $attributes = [
        'action' => 'unknown',
    ];

    protected static function booted()
    {
        // Support older callers that used different column names (e.g., event/user_id)
        static::creating(function ($model) {
            if (empty($model->action) && isset($model->event)) {
                $model->action = $model->event;
            }
            if (empty($model->actor_id) && isset($model->user_id)) {
                $model->actor_id = $model->user_id;
            }
            // normalize auditable -> target
            if (empty($model->target_type) && isset($model->auditable_type)) {
                $model->target_type = $model->auditable_type;
            }
            if (empty($model->target_id) && isset($model->auditable_id)) {
                $model->target_id = $model->auditable_id;
            }
            // normalize details/new_values
            if (empty($model->new_values) && isset($model->details)) {
                $model->new_values = $model->details;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

