<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class RconService
{
    private $socket;
    private $host;
    private $port;
    private $password;
    private $timeout;
    private $requestId = 1;

    const SERVERDATA_AUTH = 3;
    const SERVERDATA_EXECCOMMAND = 2;
    const SERVERDATA_AUTH_RESPONSE = 2;
    const SERVERDATA_RESPONSE_VALUE = 0;

    public function __construct($host, $port, $password, $timeout = 5)
    {
        $this->host = $host;
        $this->port = $port;
        $this->password = $password;
        $this->timeout = $timeout;
    }

    /**
     * Connect to the server
     */
    public function connect()
    {
        $this->socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        
        if (!$this->socket) {
            throw new Exception('Failed to create socket: ' . socket_strerror(socket_last_error()));
        }

        socket_set_option($this->socket, SOL_SOCKET, SO_RCVTIMEO, [
            'sec' => $this->timeout,
            'usec' => 0
        ]);

        socket_set_option($this->socket, SOL_SOCKET, SO_SNDTIMEO, [
            'sec' => $this->timeout,
            'usec' => 0
        ]);

        $result = socket_connect($this->socket, $this->host, $this->port);
        
        if (!$result) {
            throw new Exception('Failed to connect: ' . socket_strerror(socket_last_error($this->socket)));
        }

        return $this->authenticate();
    }

    /**
     * Authenticate with the server
     */
    private function authenticate()
    {
        $packet = $this->buildPacket(self::SERVERDATA_AUTH, $this->password);
        $this->sendPacket($packet);

        // Read auth response
        $response = $this->readPacket();
        
        if (!$response || $response['id'] !== $this->requestId - 1) {
            throw new Exception('Authentication failed - Invalid credentials');
        }

        return true;
    }

    /**
     * Execute a command on the server
     */
    public function command($command)
    {
        if (!$this->socket) {
            throw new Exception('Not connected to server');
        }

        $packet = $this->buildPacket(self::SERVERDATA_EXECCOMMAND, $command);
        $this->sendPacket($packet);

        $response = $this->readPacket();
        
        if (!$response) {
            throw new Exception('No response from server');
        }

        return $response['body'];
    }

    /**
     * Get server status
     */
    public function getStatus()
    {
        try {
            $status = $this->command('status');
            return [
                'online' => true,
                'response' => $status,
                'parsed' => $this->parseStatusResponse($status)
            ];
        } catch (Exception $e) {
            return [
                'online' => false,
                'error' => $e->getMessage(),
                'response' => null,
                'parsed' => null
            ];
        }
    }

    /**
     * Get current players
     */
    public function getPlayers()
    {
        try {
            $players = $this->command('users');
            return [
                'success' => true,
                'response' => $players,
                'parsed' => $this->parsePlayersResponse($players)
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'response' => null,
                'parsed' => []
            ];
        }
    }

    /**
     * Restart the server
     */
    public function restart()
    {
        try {
            $this->command('_restart');
            return ['success' => true, 'message' => 'Server restart initiated'];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Change map
     */
    public function changeMap($mapName)
    {
        try {
            $response = $this->command("changelevel {$mapName}");
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Kick a player
     */
    public function kickPlayer($playerId, $reason = 'Kicked by admin')
    {
        try {
            $response = $this->command("kickid {$playerId} \"{$reason}\"");
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Ban a player
     */
    public function banPlayer($playerId, $duration = 0, $reason = 'Banned by admin')
    {
        try {
            $response = $this->command("banid {$duration} {$playerId} kick \"{$reason}\"");
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send a message to all players
     */
    public function sayToAll($message)
    {
        try {
            $response = $this->command("say \"{$message}\"");
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get server console variables
     */
    public function getCvar($cvarName)
    {
        try {
            $response = $this->command($cvarName);
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Set server console variable
     */
    public function setCvar($cvarName, $value)
    {
        try {
            $response = $this->command("{$cvarName} {$value}");
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get server information (more detailed)
     */
    public function getServerInfo()
    {
        try {
            $status = $this->command('status');
            $stats = $this->command('stats');
            
            return [
                'success' => true,
                'status' => $status,
                'stats' => $stats,
                'parsed' => $this->parseStatusResponse($status)
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Pause/unpause the server
     */
    public function pauseServer($pause = true)
    {
        try {
            // For CS2, use mp_pause_match instead of setpause
            if ($pause) {
                $commands = ['mp_pause_match', 'setpause 1', 'pause'];
            } else {
                $commands = ['mp_unpause_match', 'setpause 0', 'unpause'];
            }
            
            $response = '';
            foreach ($commands as $command) {
                try {
                    $response = $this->command($command);
                    if (!empty(trim($response))) {
                        break;
                    }
                } catch (Exception $e) {
                    continue;
                }
            }
            
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Restart the current round
     */
    public function restartRound()
    {
        try {
            $response = $this->command('mp_restartgame 1');
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get list of available maps
     */
    public function getMaps()
    {
        try {
            // Try different commands that might work for CS2
            $commands = ['maps *', 'find . -name "*.bsp"', 'dir maps'];
            $response = '';
            
            foreach ($commands as $command) {
                try {
                    $response = $this->command($command);
                    if (!empty(trim($response))) {
                        break;
                    }
                } catch (Exception $e) {
                    continue;
                }
            }
            
            return ['success' => true, 'response' => $response];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Build RCON packet
     */
    private function buildPacket($type, $body)
    {
        $id = $this->requestId++;
        $packet = pack('VV', $id, $type) . $body . "\x00\x00";
        $packet = pack('V', strlen($packet)) . $packet;
        
        return $packet;
    }

    /**
     * Send packet to server
     */
    private function sendPacket($packet)
    {
        $sent = socket_write($this->socket, $packet, strlen($packet));
        
        if ($sent === false) {
            throw new Exception('Failed to send packet: ' . socket_strerror(socket_last_error($this->socket)));
        }

        return $sent;
    }

    /**
     * Read packet from server
     */
    private function readPacket()
    {
        // Read packet size
        $sizeData = socket_read($this->socket, 4);
        if ($sizeData === false || strlen($sizeData) < 4) {
            return false;
        }

        $size = unpack('V', $sizeData)[1];
        
        // Read packet data
        $packetData = '';
        $bytesRead = 0;
        
        while ($bytesRead < $size) {
            $data = socket_read($this->socket, $size - $bytesRead);
            if ($data === false) {
                return false;
            }
            $packetData .= $data;
            $bytesRead += strlen($data);
        }

        // Unpack packet
        $packet = unpack('Vid/Vtype', $packetData);
        $packet['body'] = substr($packetData, 8, -2);

        return $packet;
    }

    /**
     * Parse status command response
     */
    private function parseStatusResponse($response)
    {
        $lines = explode("\n", $response);
        $parsed = [
            'hostname' => null,
            'version' => null,
            'map' => null,
            'players' => 0,
            'max_players' => 0,
            'bots' => 0,
            'fps' => null,
            'cpu' => null,
            'uptime' => null
        ];

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Try different patterns for different CS2 status formats
            if (preg_match('/hostname[:\s]+(.+)/i', $line, $matches)) {
                $parsed['hostname'] = trim($matches[1]);
            } elseif (preg_match('/version[:\s]+(.+)/i', $line, $matches)) {
                $parsed['version'] = trim($matches[1]);
            } elseif (preg_match('/(?:map|level)[:\s]+(\S+)/i', $line, $matches)) {
                $parsed['map'] = trim($matches[1]);
            } elseif (preg_match('/players[:\s]+(\d+)(?:\s*(?:\/|\()\s*(\d+))?/i', $line, $matches)) {
                $parsed['players'] = (int) $matches[1];
                if (isset($matches[2])) {
                    $parsed['max_players'] = (int) $matches[2];
                }
            } elseif (preg_match('/(?:fps|framerate)[:\s]+([\d.]+)/i', $line, $matches)) {
                $parsed['fps'] = (float) $matches[1];
            } elseif (preg_match('/cpu[:\s]+([\d.]+)/i', $line, $matches)) {
                $parsed['cpu'] = (float) $matches[1];
            } elseif (preg_match('/uptime[:\s]+(.+)/i', $line, $matches)) {
                $parsed['uptime'] = trim($matches[1]);
            }
        }

        // Try to get player count from users command if status didn't work
        if ($parsed['players'] == 0) {
            try {
                $usersResponse = $this->command('users');
                $userLines = explode("\n", $usersResponse);
                $playerCount = 0;
                foreach ($userLines as $line) {
                    if (preg_match('/#\s*\d+/', $line)) {
                        $playerCount++;
                    }
                }
                $parsed['players'] = $playerCount;
            } catch (Exception $e) {
                // Ignore errors for users command
            }
        }

        return $parsed;
    }

    /**
     * Parse players/users command response
     */
    private function parsePlayersResponse($response)
    {
        $lines = explode("\n", $response);
        $players = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Try multiple patterns for different server configurations
            // Pattern 1: Standard format: # userid name uniqueid connected ping loss state rate
            if (preg_match('/#\s*(\d+)\s+"([^"]+)"\s+(\S+)\s+(\S+)\s+(\d+)\s+(\d+)\s+(\S+)\s+(\d+)/', $line, $matches)) {
                $players[] = [
                    'id' => (int) $matches[1],
                    'name' => $matches[2],
                    'steamid' => $matches[3],
                    'connected' => $matches[4],
                    'ping' => (int) $matches[5],
                    'loss' => (int) $matches[6],
                    'state' => $matches[7],
                    'rate' => (int) $matches[8]
                ];
            }
            // Pattern 2: Simplified format: # userid name
            elseif (preg_match('/#\s*(\d+)\s+"([^"]+)"/', $line, $matches)) {
                $players[] = [
                    'id' => (int) $matches[1],
                    'name' => $matches[2],
                    'steamid' => 'N/A',
                    'connected' => 'N/A',
                    'ping' => 0,
                    'loss' => 0,
                    'state' => 'active',
                    'rate' => 0
                ];
            }
            // Pattern 3: CS2 format might be different
            elseif (preg_match('/#\s*(\d+)\s+([^\s]+)\s+"([^"]+)"/', $line, $matches)) {
                $players[] = [
                    'id' => (int) $matches[1],
                    'name' => $matches[3],
                    'steamid' => $matches[2],
                    'connected' => 'N/A',
                    'ping' => 0,
                    'loss' => 0,
                    'state' => 'active',
                    'rate' => 0
                ];
            }
        }

        return $players;
    }

    /**
     * Disconnect from server
     */
    public function disconnect()
    {
        if ($this->socket) {
            socket_close($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Destructor - ensure socket is closed
     */
    public function __destruct()
    {
        $this->disconnect();
    }

    /**
     * Static method to create and test connection
     */
    public static function testConnection($host, $port, $password)
    {
        try {
            $rcon = new self($host, $port, $password, 3);
            $rcon->connect();
            $status = $rcon->getStatus();
            $rcon->disconnect();
            
            return [
                'success' => true,
                'message' => 'RCON connection successful',
                'status' => $status
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}