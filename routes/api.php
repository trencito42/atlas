<?php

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
Route::get('/server-players', [\App\Http\Controllers\Api\ServerPlayersController::class, 'index'])->name('server-players');

// API routes that require Sanctum token authentication
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications/count', [\App\Http\Controllers\Api\NotificationController::class, 'count']);
});

// Web-based API routes (use session auth for web requests)
Route::middleware(['web', 'auth'])->group(function () {
    // Minecraft account linking
    Route::prefix('minecraft')->name('api.minecraft.')->group(function () {
        Route::post('/link', [\App\Http\Controllers\Api\MinecraftLinkController::class, 'linkAccount'])->name('link');
        Route::post('/auto-link', [\App\Http\Controllers\Api\MinecraftLinkController::class, 'autoLink'])->name('auto-link');
        Route::delete('/unlink', [\App\Http\Controllers\Api\MinecraftLinkController::class, 'unlinkAccount'])->name('unlink');
        Route::get('/stats', [\App\Http\Controllers\Api\MinecraftLinkController::class, 'getStats'])->name('stats');
        Route::get('/status', [\App\Http\Controllers\Api\MinecraftLinkController::class, 'status'])->name('status');
    });
});

// Public UUID lookup (doesn't require auth)
Route::post('/minecraft/lookup-uuid', [\App\Http\Controllers\Api\MinecraftLinkController::class, 'lookupUuid'])->middleware('throttle:20,1');

// Forum stats API for lazy loading
Route::get('/forum-stats/{forum}', [\App\Http\Controllers\Api\ForumStatsController::class, 'getForumStats']);
Route::post('/forum-stats', [\App\Http\Controllers\Api\ForumStatsController::class, 'getMultipleForumStats']);
Route::get('/link-preview', \App\Http\Controllers\Api\LinkPreviewController::class);
    
Route::get('/servers', [\App\Http\Controllers\Api\ServerApiController::class, 'index']);

// Plan Player Statistics
Route::get('/plan/player/{uuid}', function ($uuid) {
    try {
        $service = new \App\Services\Plan\PlanDatabaseService();
        $stats = $service->getPlayerDetailedStats($uuid);
        
        if (empty($stats)) {
            return response()->json(['error' => 'Player not found'], 404);
        }
        
        return response()->json($stats);
    } catch (\Exception $e) {
        return response()->json(['error' => 'Failed to fetch player statistics'], 500);
    }
})->name('api.plan.player');
