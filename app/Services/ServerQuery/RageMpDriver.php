<?php

namespace App\Services\ServerQuery;

class RageMpDriver implements GameQueryDriver
{
    public function query(string $host, int $port): array
    {
        // RageMP servers usually expose JSON at /info or require master list query; stubbed for now.
        return [ 'is_online' => false, 'players' => null, 'max_players' => null, 'map' => null ];
    }
}
