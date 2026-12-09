<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class SidebarWidget extends Model
{
    use HasFactory;

    protected $fillable = [
        'location', // e.g., 'forums', 'global'
        'type',     // 'selected_topics' | 'latest_topics' | 'latest_posts' | 'custom_html'
        'title',
        'position',
        'settings',
        'is_active',
    ];

    protected $casts = [
        'settings' => 'array',
        'position' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeForLocation(Builder $q, string $location): Builder
    {
        return $q->where('location', $location);
    }
}

