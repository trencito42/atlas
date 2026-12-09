<?php

namespace App\Services\ServerQuery;

interface GameQueryDriver
{
    /**
     * @return array{is_online:bool, players:int|null, max_players:int|null, map:?string}
     */
    public function query(string $host, int $port): array;
}

class QueryException extends \RuntimeException {}
