<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MinecraftAccountLinkingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MinecraftLinkController extends Controller
{
    private $linkingService;

    public function __construct(MinecraftAccountLinkingService $linkingService)
    {
        $this->linkingService = $linkingService;
    }

    /**
     * Link user's Minecraft account
     */
    public function linkAccount(Request $request): JsonResponse
    {
        $request->validate([
            'minecraft_uuid' => 'required|string|size:36',
        ]);

        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Authentication required'], 401);
        }

        $canLink = $this->linkingService->canLinkAccount($user);
        if (!$canLink['can_link']) {
            return response()->json([
                'error' => 'Cannot link account',
                'reasons' => $canLink['reasons']
            ], 400);
        }

        $result = $this->linkingService->linkAccount($user, $request->minecraft_uuid);

        if ($result['success']) {
            return response()->json([
                'message' => $result['message'],
                'user' => [
                    'minecraft_uuid' => $user->fresh()->minecraft_uuid,
                    'minecraft_username' => $user->fresh()->minecraft_username,
                ]
            ]);
        }

        return response()->json(['error' => $result['error']], 400);
    }

    /**
     * Auto-link by username
     */
    public function autoLink(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Authentication required'], 401);
        }

        // Try auto-linking by username
        $success = $this->linkingService->autoLinkByUsername($user);

        if ($success) {
            return response()->json([
                'message' => 'Minecraft account auto-linked successfully! Your account has been connected.',
                'user' => [
                    'minecraft_uuid' => $user->fresh()->minecraft_uuid,
                    'minecraft_username' => $user->fresh()->minecraft_username,
                ]
            ]);
        }

        // If auto-link fails, provide helpful UUID lookup info
        return response()->json([
            'error' => 'Auto-link failed - no matching Minecraft account found',
            'help' => [
                'message' => 'Please enter your Minecraft UUID manually. You can find it by:',
                'methods' => [
                    '1. Check the Plan web interface at your server',
                    '2. Use UUID lookup at https://mcuuid.net/',
                    '3. Use command /plan player <your_username> in game'
                ]
            ]
        ], 404);
    }

    /**
     * Unlink Minecraft account
     */
    public function unlinkAccount(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Authentication required'], 401);
        }

        if (!$user->minecraft_uuid) {
            return response()->json(['error' => 'No Minecraft account linked'], 400);
        }

        $success = $this->linkingService->unlinkAccount($user);

        if ($success) {
            return response()->json(['message' => 'Minecraft account unlinked successfully']);
        }

        return response()->json(['error' => 'Failed to unlink account'], 400);
    }

    /**
     * Unlink user's Minecraft account (Web route)
     */
    public function unlinkAccountWeb(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('profile.edit')->withErrors(['minecraft' => 'Authentication required']);
        }

        if (!$user->minecraft_uuid) {
            return redirect()->route('profile.edit')->withErrors(['minecraft' => 'No Minecraft account linked']);
        }

        $success = $this->linkingService->unlinkAccount($user);

        if ($success) {
            return redirect()->route('profile.edit')->with('status', 'Minecraft account unlinked successfully!');
        }

        return redirect()->route('profile.edit')->withErrors(['minecraft' => 'Failed to unlink account']);
    }

    /**
     * Get user's Minecraft statistics
     */
    public function getStats(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Authentication required'], 401);
        }

        if (!$user->minecraft_uuid) {
            return response()->json(['error' => 'No Minecraft account linked'], 400);
        }

        $stats = $this->linkingService->getUserMinecraftStats($user);

        return response()->json(['stats' => $stats]);
    }

    /**
     * Look up Minecraft UUID by username
     */
    public function lookupUuid(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'username' => 'required|string|min:3|max:16'
            ]);

            $username = $request->input('username');
        
            // Try to find in Plan database first
            $planService = new \App\Services\Plan\PlanDatabaseService();
            if ($planService->hasData()) {
                $conn = $planService->getConnection();
                // Try exact match first, then case-insensitive
                $player = $conn->table('plan_users')
                    ->where('name', $username)
                    ->first();
                
                if (!$player) {
                    // Try case-insensitive search
                    $player = $conn->table('plan_users')
                        ->whereRaw('LOWER(name) = LOWER(?)', [$username])
                        ->first();
                }
                
                if ($player) {
                    return response()->json([
                        'username' => $player->name,
                        'uuid' => $player->uuid,
                        'source' => 'Plan Database',
                        'last_seen' => isset($player->last_seen) && $player->last_seen ? date('Y-m-d H:i:s', $player->last_seen / 1000) : null
                    ]);
                }
            }

            // Fallback to Mojang API (optional - requires internet)
            try {
                $response = @file_get_contents("https://api.mojang.com/users/profiles/minecraft/{$username}");
                if ($response) {
                    $data = json_decode($response, true);
                    if (isset($data['id'])) {
                        // Format UUID with dashes
                        $uuid = substr($data['id'], 0, 8) . '-' . 
                                substr($data['id'], 8, 4) . '-' . 
                                substr($data['id'], 12, 4) . '-' . 
                                substr($data['id'], 16, 4) . '-' . 
                                substr($data['id'], 20, 12);
                        
                        return response()->json([
                            'username' => $data['name'],
                            'uuid' => $uuid,
                            'source' => 'Mojang API'
                        ]);
                    }
                }
            } catch (\Exception $e) {
                // Silently fail - Mojang API might be down
            }

            return response()->json(['error' => 'Player not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Invalid request: ' . $e->getMessage()], 400);
        }
    }

    /**
     * Check linking status
     */
    public function status(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Authentication required'], 401);
        }

        $canLink = $this->linkingService->canLinkAccount($user);

        return response()->json([
            'is_linked' => !empty($user->minecraft_uuid),
            'minecraft_uuid' => $user->minecraft_uuid,
            'minecraft_username' => $user->minecraft_username,
            'linked_at' => $user->minecraft_linked_at?->toISOString(),
            'can_link' => $canLink['can_link'],
            'link_reasons' => $canLink['reasons'],
        ]);
    }
}