<?php

namespace App\Jobs;

use App\Models\Server;
use App\Models\ServerPresence;
use App\Models\User;
use App\Notifications\GenericDatabaseNotification;
use App\Services\ServerQuery\QueryManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class DetectServerPlayers implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The server to check for players
     */
    protected $server;

    /**
     * Create a new job instance.
     */
    public function __construct(Server $server)
    {
        $this->server = $server;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Get server information using the QueryManager
            $queryManager = new QueryManager();
            $serverInfo = $queryManager->queryWithPlayers($this->server);
            
            if (!$serverInfo || empty($serverInfo['players_list'])) {
                // Mark all players as offline for this server
                // Also reset the notified_followers flag so they'll trigger notifications when they rejoin
                ServerPresence::where('server_id', $this->server->id)
                    ->where('is_online', true)
                    ->update(['is_online' => false, 'notified_followers' => false]);
                return;
            }
            
            // Process players
            $playersOnServer = collect($serverInfo['players_list']);
            $currentTime = now();
            $steamIDs = $playersOnServer->pluck('steamid')->filter()->values()->all();
            
            // Mark existing players who are no longer online as offline
            // Also reset the notified_followers flag so they'll trigger notifications when they rejoin
            ServerPresence::where('server_id', $this->server->id)
                ->where('is_online', true)
                ->whereNotIn('steam_id', $steamIDs)
                ->update(['is_online' => false, 'notified_followers' => false]);
                
            // Process each player
            foreach ($playersOnServer as $player) {
                if (empty($player['steamid']) || empty($player['name'])) {
                    continue;
                }
                
                // Find user by Steam ID
                $user = User::where('steam_id', $player['steamid'])->first();
                
                if (!$user) {
                    // Skip players we can't match to users
                    continue;
                }
                
                // Check if we already have a presence record
                $presence = ServerPresence::firstOrNew([
                    'user_id' => $user->id,
                    'server_id' => $this->server->id,
                    'steam_id' => $player['steamid'],
                ]);
                
                $isNew = !$presence->exists;
                
                // Update presence data
                $presence->player_name = $player['name'];
                $presence->is_online = true;
                $presence->last_seen_at = $currentTime;
                
                if ($isNew) {
                    $presence->first_seen_at = $currentTime;
                    $presence->notified_followers = false;
                }
                
                $presence->save();
                
                // If this is a new presence and we haven't notified followers yet
                if (($isNew || !$presence->notified_followers) && $this->server->name) {
                    $this->notifyFollowers($user, $this->server);
                    $presence->notified_followers = true;
                    $presence->save();
                }
            }
        } catch (\Exception $e) {
            Log::error('Error detecting server players: ' . $e->getMessage(), [
                'server_id' => $this->server->id,
                'exception' => $e,
            ]);
        }
    }
    
    /**
     * Notify followers that a user has joined a server
     */
    protected function notifyFollowers(User $user, Server $server): void
    {
        // Get all followers of this user
        $followers = $user->followers;
        
        if ($followers->isEmpty()) {
            return;
        }
        
        // Create notification data
        $notificationData = [
            'message' => $user->name . ' is now playing on ' . $server->name,
            'url' => route('servers.show', $server->id),
            'category' => 'server_join',
            'user_id' => $user->id,
            'icon' => 'sports_esports', // Material icon for gaming
            'server_id' => $server->id
        ];
        
        // Send notification to all followers
        try {
            Notification::send($followers, new GenericDatabaseNotification($notificationData));
        } catch (\Throwable $e) {
            Log::error('Failed to send server join notifications: ' . $e->getMessage());
        }
    }
}
