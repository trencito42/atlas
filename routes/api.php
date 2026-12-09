<?php

use App\Http\Controllers\Api\ForumStatsController;
use App\Http\Controllers\Api\LinkPreviewController;
use App\Http\Controllers\Api\MinecraftLinkController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ServerApiController;
use App\Http\Controllers\Api\ServerPlayersController;
use App\Services\Plan\PlanDatabaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Server status API (public, no auth required)
Route::get('/server-players', [ServerPlayersController::class, 'index'])->name('server-players');

// API routes that require Sanctum token authentication
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications/count', [NotificationController::class, 'count']);
});

// Web-based API routes (use session auth for web requests)
Route::middleware(['web', 'auth'])->group(function () {
    // Minecraft account linking
    Route::prefix('minecraft')->name('api.minecraft.')->group(function () {
        Route::post('/link', [MinecraftLinkController::class, 'linkAccount'])->name('link');
        Route::post('/auto-link', [MinecraftLinkController::class, 'autoLink'])->name('auto-link');
        Route::delete('/unlink', [MinecraftLinkController::class, 'unlinkAccount'])->name('unlink');
        Route::get('/stats', [MinecraftLinkController::class, 'getStats'])->name('stats');
        Route::get('/status', [MinecraftLinkController::class, 'status'])->name('status');
    });
});

// Public UUID lookup (doesn't require auth)
Route::post('/minecraft/lookup-uuid', [MinecraftLinkController::class, 'lookupUuid'])->middleware('throttle:20,1');

// Forum stats API for lazy loading
Route::get('/forum-stats/{forum}', [ForumStatsController::class, 'getForumStats']);
Route::post('/forum-stats', [ForumStatsController::class, 'getMultipleForumStats']);
Route::get('/link-preview', LinkPreviewController::class);

Route::get('/servers', [ServerApiController::class, 'index']);

// Plan Player Statistics
Route::get('/plan/player/{uuid}', function ($uuid) {
    try {
        $service = new PlanDatabaseService;
        $stats = $service->getPlayerDetailedStats($uuid);

        if (empty($stats)) {
            return response()->json(['error' => 'Player not found'], 404);
        }

        return response()->json($stats);
    } catch (Exception $e) {
        return response()->json(['error' => 'Failed to fetch player statistics'], 500);
    }
})->name('api.plan.player');
