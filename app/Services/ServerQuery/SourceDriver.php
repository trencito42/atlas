<?php

namespace App\Services\ServerQuery;

use xPaw\SourceQuery\SourceQuery;

class SourceDriver implements GameQueryDriver
{
    public function query(string $host, int $port): array
    {
        $query = new SourceQuery();
        $attempts = [
            ['engine' => SourceQuery::SOURCE, 'port' => $port],
            ['engine' => SourceQuery::SOURCE, 'port' => $port + 1], // common LinuxGSM query port
            ['engine' => SourceQuery::SOURCE, 'port' => $port + 2], // occasional alt
            ['engine' => SourceQuery::SOURCE, 'port' => 27015],     // default
            ['engine' => SourceQuery::SOURCE, 'port' => 27016],     // default+1
            ['engine' => SourceQuery::GOLDSOURCE, 'port' => $port],
        ];
        $lastError = null;

        foreach ($attempts as $try) {
            try {
                $query->Disconnect();
            } catch (\Throwable $e) { /* ignore */ }
            try {
                $start = microtime(true);
                $query->Connect($host, (int) $try['port'], 7, $try['engine']);
                $info = $query->GetInfo();
                $ping = round((microtime(true) - $start) * 1000); // ms
                $players = [];
                $detailedPlayersAvailable = false;
                
                // Try to get detailed player list
                try { 
                    $players = $query->GetPlayers(); 
                    $detailedPlayersAvailable = true;
                } catch (\Throwable $eP) { 
                    // For GoldSource (CS 1.6) servers, try with longer timeout
                    if ($try['engine'] === SourceQuery::GOLDSOURCE) {
                        try {
                            $query->Disconnect();
                            $query->Connect($host, (int) $try['port'], 15, $try['engine']); // Longer timeout for CS 1.6
                            $players = $query->GetPlayers();
                            $detailedPlayersAvailable = true;
                        } catch (\Throwable $eP2) {
                            /* Still failed - use basic count from info */
                        }
                    }
                }
                $playerEntries = [];
                if (is_array($players) && $detailedPlayersAvailable) {
                    $playerIndex = 0;
                    foreach ($players as $p) {
                        $name = is_array($p) ? ($p['Name'] ?? null) : (is_object($p) ? ($p->Name ?? null) : null);
                        if (!$name) continue;
                        $score = is_array($p) ? ($p['Frags'] ?? $p['Score'] ?? null) : (is_object($p) ? ($p->Frags ?? $p->Score ?? null) : null);
                        $time = is_array($p) ? ($p['Time'] ?? null) : (is_object($p) ? ($p->Time ?? null) : null);
                        $team = is_array($p) ? ($p['Team'] ?? null) : (is_object($p) ? ($p->Team ?? null) : null);
                        
                        // Additional team detection from various possible fields
                        if ($team === null) {
                            $team = is_array($p) ? ($p['team'] ?? $p['TeamID'] ?? $p['side'] ?? null) : (is_object($p) ? ($p->team ?? $p->TeamID ?? $p->side ?? null) : null);
                        }
                        
                        // Try to extract team from player name or other indicators
                        $detectedTeam = null;
                        $originalName = $name; // Keep original name for user matching
                        
                        if ($team !== null) {
                            // Normalize team values to standard format
                            $teamStr = strtolower(trim((string)$team));
                            if (in_array($teamStr, ['ct', 'counter-terrorist', 'counter-terrorists', '2', '3'])) {
                                $detectedTeam = 'CT';
                            } elseif (in_array($teamStr, ['t', 'terrorist', 'terrorists', '1', '2'])) {
                                $detectedTeam = 'T';
                            } elseif (in_array($teamStr, ['spec', 'spectator', 'spectators', '0', 'unassigned'])) {
                                $detectedTeam = 'SPEC';
                            } else {
                                // Try to parse numeric team IDs (common in Source games)
                                if (is_numeric($teamStr)) {
                                    $teamId = (int)$teamStr;
                                    if ($teamId === 0) {
                                        $detectedTeam = 'SPEC';
                                    } elseif ($teamId === 1) {
                                        $detectedTeam = 'SPEC'; // Sometimes spectators are team 1
                                    } elseif ($teamId === 2) {
                                        $detectedTeam = 'T';
                                    } elseif ($teamId === 3) {
                                        $detectedTeam = 'CT';
                                    }
                                }
                            }
                        } elseif (is_string($name)) {
                            // Some servers prefix player names with team indicators - be more specific to avoid false matches
                            if (preg_match('/^\[CT\]\s*(.+)$/i', $name, $matches) || preg_match('/^\[Counter-Terrorist\]\s*(.+)$/i', $name, $matches)) {
                                $detectedTeam = 'CT';
                                $name = trim($matches[1]);
                            } elseif (preg_match('/^\[T\]\s*(.+)$/i', $name, $matches) || preg_match('/^\[Terrorist\]\s*(.+)$/i', $name, $matches)) {
                                $detectedTeam = 'T';
                                $name = trim($matches[1]);
                            } elseif (preg_match('/^\[SPEC\]\s*(.+)$/i', $name, $matches) || preg_match('/^\[Spectator\]\s*(.+)$/i', $name, $matches)) {
                                $detectedTeam = 'SPEC';
                                $name = trim($matches[1]);
                            }
                            // Only modify name if we actually found a team prefix, otherwise keep original
                            if ($detectedTeam === null) {
                                $name = $originalName;
                            }
                        }
                        
                        // For CS2/CS servers, if no team is detected, try to balance teams
                        // This is a fallback for servers that don't provide team info
                        // But only if the player has a score (indicating they're actually playing)
                        $gameInfo = $info['Game'] ?? $info['GameDescription'] ?? '';
                        if ($detectedTeam === null && (
                            stripos($gameInfo, 'counter-strike') !== false || 
                            stripos($gameInfo, 'cs2') !== false ||
                            stripos($gameInfo, 'cs:') !== false
                        )) {
                            // If player has no score or negative score, they might be spectating
                            if ($score === null || $score < 0) {
                                $detectedTeam = 'SPEC';
                            } else {
                                // Alternate between CT and T for better distribution
                                $detectedTeam = ($playerIndex % 2 === 0) ? 'CT' : 'T';
                            }
                        }
                        
                        // Some drivers return Time as seconds; format mm:ss string lazily in view if needed
                        $playerEntries[] = [
                            'name' => (string)$name,
                            'original_name' => (string)$originalName,
                            'score' => is_numeric($score) ? (int)$score : null,
                            'time' => $time,
                            'team' => $detectedTeam,
                        ];
                        
                        $playerIndex++;
                    }
                }
                // Get player count - prefer detailed list count, fallback to server info
                $playerCount = $detailedPlayersAvailable ? count($players) : ($info['Players'] ?? null);
                
                return [
                    'is_online' => true,
                    'players' => $playerCount,
                    'max_players' => $info['MaxPlayers'] ?? null,
                    'map' => $info['Map'] ?? null,
                    'players_list' => $playerEntries,
                    'ping' => $ping,
                    'used_port' => (int) $try['port'],
                    'engine' => ($try['engine'] === SourceQuery::SOURCE ? 'source' : 'goldsource'),
                ];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                continue;
            }
        }

        return [ 'is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'ping' => null, 'error' => $lastError ];
    }
}
