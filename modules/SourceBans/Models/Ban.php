<?php

namespace Modules\SourceBans\Models;

class Ban extends BaseModel
{
    protected string $baseTable = 'bans';

    protected $fillable = [];

    // Useful accessors
    public function getIsPermanentAttribute(): bool
    {
        // SB++: length 0 => permanent; or ends 0
        $length = (int) ($this->attributes['length'] ?? 0);
        $ends = (int) ($this->attributes['ends'] ?? 0);

        return $length === 0 || $ends === 0;
    }

    public function getIsRemovedAttribute(): bool
    {
        return (int) ($this->attributes['RemoveType'] ?? 0) !== 0;
    }
}
