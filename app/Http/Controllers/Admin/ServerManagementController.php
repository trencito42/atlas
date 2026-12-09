<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Services\RconService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ServerManagementController extends Controller
{
    /**
     * Display server console interface
     */
    public function console(Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('access_server_console')) {
            abort(403, 'You do not have permission to access server console.');
        }

        // Check if server has RCON enabled
        if (! $server->rcon_enabled || ! $server->rcon_password) {
            return redirect()->back()->with('error', 'RCON is not enabled for this server.');
        }

        return view('admin.servers.console', compact('server'));
    }

    /**
     * Execute RCON command
     */
    public function executeCommand(Request $request, Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('access_server_console')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $request->validate([
            'command' => 'required|string|max:500',
        ]);

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $response = $rcon->command($request->command);
            $rcon->disconnect();

            // Log command execution
            Log::info('RCON command executed', [
                'server_id' => $server->id,
                'server_name' => $server->name,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'command' => $request->command,
                'response_length' => strlen($response),
            ]);

            return response()->json([
                'success' => true,
                'response' => $response,
                'timestamp' => now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            Log::error('RCON command failed', [
                'server_id' => $server->id,
                'error' => $e->getMessage(),
                'command' => $request->command,
            ]);

            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get server status
     */
    public function getStatus(Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('view_server_logs')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $status = $rcon->getStatus();
            $players = $rcon->getPlayers();
            $rcon->disconnect();

            // Update server status in database
            $server->update([
                'last_rcon_check' => now(),
                'rcon_status' => $status['online'] ? 'online' : 'offline',
            ]);

            return response()->json([
                'success' => true,
                'status' => $status,
                'players' => $players,
                'timestamp' => now()->format('H:i:s'),
                'debug' => [
                    'raw_status' => $status['response'] ?? null,
                    'raw_players' => $players['response'] ?? null,
                ],
            ]);

        } catch (\Exception $e) {
            // Update server as offline
            $server->update([
                'last_rcon_check' => now(),
                'rcon_status' => 'offline',
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->format('H:i:s'),
            ]);
        }
    }

    /**
     * Restart server
     */
    public function restart(Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('manage_servers')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->restart();
            $rcon->disconnect();

            Log::info('Server restart initiated', [
                'server_id' => $server->id,
                'server_name' => $server->name,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Server restart initiated',
                'timestamp' => now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Change map
     */
    public function changeMap(Request $request, Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('manage_servers')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $request->validate([
            'map' => 'required|string|max:50|alpha_dash',
        ]);

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->changeMap($request->map);
            $rcon->disconnect();

            Log::info('Map change initiated', [
                'server_id' => $server->id,
                'server_name' => $server->name,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'map' => $request->map,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Map change to {$request->map} initiated",
                'timestamp' => now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Kick player
     */
    public function kickPlayer(Request $request, Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('manage_servers')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $request->validate([
            'player_id' => 'required|string|max:50',
            'reason' => 'nullable|string|max:200',
        ]);

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->kickPlayer($request->player_id, $request->reason ?: 'Kicked by admin');
            $rcon->disconnect();

            Log::info('Player kicked', [
                'server_id' => $server->id,
                'server_name' => $server->name,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'player_id' => $request->player_id,
                'reason' => $request->reason,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Player {$request->player_id} kicked",
                'timestamp' => now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send message to all players
     */
    public function sayToAll(Request $request, Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('access_server_console')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $request->validate([
            'message' => 'required|string|max:200',
        ]);

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->sayToAll($request->message);
            $rcon->disconnect();

            Log::info('Admin message sent to all players', [
                'server_id' => $server->id,
                'server_name' => $server->name,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'message' => $request->message,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Message sent to all players',
                'timestamp' => now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test RCON connection
     */
    public function testConnection(Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $result = RconService::testConnection(
            $server->ip,
            $server->rcon_port ?: 27015,
            $server->rcon_password
        );

        return response()->json($result);
    }

    /**
     * Get server information (detailed)
     */
    public function getServerInfo(Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('access_server_console')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->getServerInfo();
            $rcon->disconnect();

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Restart round
     */
    public function restartRound(Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('manage_servers')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->restartRound();
            $rcon->disconnect();

            // Log the action
            \Log::info('Server round restarted', [
                'server_id' => $server->id,
                'server_name' => $server->name,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Round restarted',
                'timestamp' => now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Pause/unpause server
     */
    public function pauseServer(Request $request, Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('manage_servers')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $pause = $request->boolean('pause', true);

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->pauseServer($pause);
            $rcon->disconnect();

            // Log the action
            \Log::info('Server '.($pause ? 'paused' : 'unpaused'), [
                'server_id' => $server->id,
                'server_name' => $server->name,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Server '.($pause ? 'paused' : 'unpaused'),
                'timestamp' => now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get available maps
     */
    public function getMaps(Server $server)
    {
        // Check permissions
        if (! auth()->user()->hasRole('Admin') && ! auth()->user()->hasGroupPermission('access_server_console')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        try {
            $rcon = new RconService(
                $server->ip,
                $server->rcon_port ?: 27015,
                $server->rcon_password
            );

            $rcon->connect();
            $result = $rcon->getMaps();
            $rcon->disconnect();

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
