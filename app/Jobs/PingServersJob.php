<?php

namespace App\Jobs;

use App\Models\Server;
use App\Models\ServerPresence;
use App\Models\ServerStat;
use App\Models\User;
use App\Services\ServerQuery\QueryManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PingServersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $manager = new QueryManager;
        Server::query()->chunk(50, function ($servers) use ($manager) {
            foreach ($servers as $server) {
                try {
                    $data = $manager->query($server);
                    ServerStat::create([
                        'server_id' => $server->id,
                        'players' => $data['players'],
                        'max_players' => $data['max_players'],
                        'map' => $data['map'],
                        'is_online' => $data['is_online'],
                        'queried_at' => now(),
                    ]);

                    // Update ephemeral caches for who is playing on which server
                    try {
                        $raw = $data['players_list'] ?? [];
                        $items = [];
                        foreach ((array) $raw as $p) {
                            if (is_array($p)) {
                                $name = (string) ($p['name'] ?? $p['Name'] ?? $p['player'] ?? '');
                                if ($name === '') {
                                    continue;
                                }
                                $items[] = ['name' => $name];
                            } else {
                                $name = trim((string) $p);
                                if ($name === '') {
                                    continue;
                                }
                                $items[] = ['name' => $name];
                            }
                        }
                        $names = array_values(array_unique(array_map(fn ($i) => $i['name'], $items)));
                        $userIds = [];
                        if (! empty($names)) {
                            $users = User::query()
                                ->whereIn('steam_username', $names)
                                ->orWhereIn('name', $names)
                                ->get(['id', 'name', 'steam_username'])
                                ->all();
                            $bySteam = [];
                            $byName = [];
                            foreach ($users as $u) {
                                $bySteam[$u->steam_username] = $u;
                                $byName[$u->name] = $u;
                            }
                            foreach ($items as $it) {
                                $u = $bySteam[$it['name']] ?? ($byName[$it['name']] ?? null);
                                if ($u) {
                                    $userIds[] = $u->id;
                                    Cache::put('user:'.$u->id.':playing_on_server', $server->id, 120); // 2 minutes TTL

                                    // Create or update server presence record
                                    $presence = ServerPresence::updateOrCreate(
                                        [
                                            'user_id' => $u->id,
                                            'server_id' => $server->id,
                                            'steam_id' => $u->steam_id,
                                        ],
                                        [
                                            'player_name' => $u->name,
                                            'is_online' => true,
                                            'last_seen_at' => now(),
                                            // Don't reset the notified_followers flag here since the DetectServerPlayers job will handle notifications
                                        ]
                                    );
                                }
                            }
                        }
                        // Clear users that were previously marked on this server but are no longer present
                        $prev = Cache::get('server:'.$server->id.':playing_user_ids', []);
                        $current = array_values(array_unique($userIds));
                        $toClear = array_diff($prev, $current);
                        foreach ($toClear as $uid) {
                            if (Cache::get('user:'.$uid.':playing_on_server') === $server->id) {
                                Cache::forget('user:'.$uid.':playing_on_server');

                                // Mark user as offline in the server presence
                                ServerPresence::where('user_id', $uid)
                                    ->where('server_id', $server->id)
                                    ->update([
                                        'is_online' => false,
                                        'notified_followers' => false,  // Reset the flag so they'll be notified when they rejoin
                                    ]);
                            }
                        }
                        Cache::put('server:'.$server->id.':playing_user_ids', $current, 120); // 2 minutes TTL

                        // Dispatch job to handle notifications for each server
                        // This way we properly notify followers when users join
                        if ($data['is_online'] && count($current) > 0) {
                            DetectServerPlayers::dispatch($server);
                        }
                    } catch (\Throwable $e) {
                        // ignore cache failures
                    }
                } catch (\Throwable $e) {
                    // Ensure one server failure doesn't fail the whole schedule run
                    Log::error('PingServersJob: failed to ping server', [
                        'server_id' => $server->id,
                        'ip' => $server->ip,
                        'port' => $server->port,
                        'game_type' => $server->game_type,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });
    }
}
