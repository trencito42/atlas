<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cosmetic extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'name', 'slug', 'rarity', 'image_path', 'data', 'is_active', 'price',
    ];

    protected $casts = [
        'data' => 'array',
        'is_active' => 'boolean',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cosmetic_user')
            ->withPivot(['is_equipped'])
            ->withTimestamps();
    }
}
