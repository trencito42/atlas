<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Server;

class ServerApiController extends Controller
{
    public function index()
    {
        $servers = Server::with('latestStat')->get()->map(function ($s) {
            return [
                'id' => $s->id,
                'name' => $s->name,
                'ip' => $s->ip,
                'port' => $s->port,
                'game_type' => $s->game_type,
                'description' => $s->description,
                'image' => $s->image ? asset('storage/'.$s->image) : null,
                'latest_stat' => $s->latestStat ? [
                    'players' => $s->latestStat->players,
                    'max_players' => $s->latestStat->max_players,
                    'map' => $s->latestStat->map,
                    'is_online' => $s->latestStat->is_online,
                    'queried_at' => $s->latestStat->queried_at?->toIso8601String(),
                ] : null,
            ];
        });

        return response()->json(['data' => $servers]);
    }
}
