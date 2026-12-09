<?php

namespace Modules\SourceBans\Models;

use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    protected $connection = 'sourcebans';
    public $timestamps = false;

    // Child classes should set this to the table name without prefix, e.g., 'bans'
    protected string $baseTable;

    public function getTable()
    {
        $prefix = config('database.connections.sourcebans.prefix', 'sb_');
        return $prefix . $this->baseTable;
    }
}

