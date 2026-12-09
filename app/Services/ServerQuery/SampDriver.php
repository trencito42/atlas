<?php

namespace App\Services\ServerQuery;

class SampDriver implements GameQueryDriver
{
    public function query(string $host, int $port): array
    {
        // Minimal SA:MP query (SAMP uses UDP with specific packets). We'll return offline by default to avoid blocking.
        // You can replace this with a dedicated SA:MP query library later.
        return [ 'is_online' => false, 'players' => null, 'max_players' => null, 'map' => null ];
    }
}
