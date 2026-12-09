<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', \App\Http\Controllers\HomeController::class)->name('home');

// Banned user page
Route::get('/banned', [\App\Http\Controllers\BanController::class, 'show'])->name('banned');

// Admin Maintenance Routes (Accessible during maintenance mode)
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/maintenance', [\App\Http\Controllers\Admin\MaintenanceController::class, 'index'])->name('maintenance');
    Route::post('/maintenance/enable', [\App\Http\Controllers\Admin\MaintenanceController::class, 'enable'])->name('maintenance.enable');
    Route::post('/maintenance/disable', [\App\Http\Controllers\Admin\MaintenanceController::class, 'disable'])->name('maintenance.disable');
    Route::get('/maintenance/emergency-disable', [\App\Http\Controllers\Admin\MaintenanceController::class, 'emergencyDisable'])->name('maintenance.emergency-disable');
    Route::get('/maintenance/status', [\App\Http\Controllers\Admin\MaintenanceController::class, 'status'])->name('maintenance.status');
    Route::post('/maintenance/extend', [\App\Http\Controllers\Admin\MaintenanceController::class, 'extend'])->name('maintenance.extend');
});

// Admin System Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin/system')->name('admin.system.')->group(function () {
    Route::get('/logs', [\App\Http\Controllers\Admin\AdminSystemController::class, 'logs'])->name('logs');
    Route::get('/mail-logs', [\App\Http\Controllers\Admin\AdminSystemController::class, 'mailLogs'])->name('mail-logs');
    Route::get('/mail-logs/{id}', [\App\Http\Controllers\Admin\AdminSystemController::class, 'mailLogShow'])->name('mail-logs.show');
    Route::get('/settings', [\App\Http\Controllers\Admin\AdminSystemController::class, 'settings'])->name('settings');
    Route::put('/settings', [\App\Http\Controllers\Admin\AdminSystemController::class, 'updateSettings'])->name('settings.update');
    Route::get('/sync', [\App\Http\Controllers\Admin\AdminSystemController::class, 'sync'])->name('sync');
    Route::post('/maintenance/disable', [\App\Http\Controllers\Admin\AdminSystemController::class, 'disableMaintenance'])->name('maintenance.disable');
});

// Removed advanced logging routes for performance

// Admin URL Shortener Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('url-shortener', \App\Http\Controllers\Admin\UrlShortenerController::class)->parameters(['url-shortener' => 'shortenedUrl']);
    Route::post('/url-shortener/{shortenedUrl}/toggle', [\App\Http\Controllers\Admin\UrlShortenerController::class, 'toggle'])->name('url-shortener.toggle');
});

// Admin Subscription Management Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin/subscriptions')->name('admin.subscriptions.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'store'])->name('store');
    Route::get('/{plan}/edit', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'edit'])->name('edit');
    Route::patch('/{plan}', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'update'])->name('update');
    Route::delete('/{plan}', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'destroy'])->name('destroy');
    Route::get('/active', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'subscriptions'])->name('active');
    Route::get('/transactions', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'transactions'])->name('transactions');
    Route::post('/subscription/{subscription}/extend', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'extendSubscription'])->name('extend');
    Route::post('/subscription/{subscription}/cancel', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'cancelSubscription'])->name('cancel');
    Route::get('/gift', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'giftForm'])->name('gift');
    Route::post('/gift', [\App\Http\Controllers\Admin\AdminSubscriptionController::class, 'giftSubscription'])->name('gift.process');
});

// Admin Mail Log Management Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin/mail-logs')->name('admin.mail-logs.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\MailLogController::class, 'index'])->name('index');
    Route::get('/{mailLog}', [\App\Http\Controllers\Admin\MailLogController::class, 'show'])->name('show');
    Route::post('/{mailLog}/bounce', [\App\Http\Controllers\Admin\MailLogController::class, 'markAsBounced'])->name('bounce');
    Route::post('/{mailLog}/resend', [\App\Http\Controllers\Admin\MailLogController::class, 'resend'])->name('resend');
    Route::post('/bulk-resend', [\App\Http\Controllers\Admin\MailLogController::class, 'bulkResend'])->name('bulk-resend');
    Route::post('/cleanup', [\App\Http\Controllers\Admin\MailLogController::class, 'cleanup'])->name('cleanup');
});

Route::post('/bbcode/preview', [\App\Http\Controllers\BbcodeController::class, 'preview'])->name('bbcode.preview');

Route::get('/servers', [\App\Http\Controllers\ServerController::class, 'index'])->name('servers.index');
Route::get('/servers/create', [\App\Http\Controllers\ServerController::class, 'create'])->name('servers.create')->middleware(['auth', 'verified']);
Route::post('/servers', [\App\Http\Controllers\ServerController::class, 'store'])->name('servers.store')->middleware(['auth', 'verified']);
Route::get('/servers/{server}', [\App\Http\Controllers\ServerController::class, 'show'])->name('servers.show');
Route::get('/servers/{server}/edit', [\App\Http\Controllers\ServerController::class, 'edit'])->name('servers.edit')->middleware(['auth', 'verified']);
Route::put('/servers/{server}', [\App\Http\Controllers\ServerController::class, 'update'])->name('servers.update')->middleware(['auth', 'verified']);
Route::delete('/servers/{server}', [\App\Http\Controllers\ServerController::class, 'destroy'])->name('servers.destroy')->middleware(['auth', 'verified']);
Route::get('/forums', [\App\Http\Controllers\ForumController::class, 'index'])->name('forums.index')->middleware(['check.banned']);
Route::get('/forums/{forum}', [\App\Http\Controllers\ForumController::class, 'show'])->name('forums.show')->middleware(['check.banned']);
Route::get('/topics/create', [\App\Http\Controllers\TopicController::class, 'create'])->name('topics.create')->middleware(['auth', 'verified', 'site.ban.enforce', 'group.permission:create_topics']);
Route::get('/forums/{forum}/topics/create', [\App\Http\Controllers\TopicController::class, 'create'])->name('forums.topics.create')->middleware(['auth', 'verified', 'site.ban.enforce', 'group.permission:create_topics']);
Route::post('/topics', [\App\Http\Controllers\TopicController::class, 'store'])->name('topics.store')->middleware(['auth', 'verified', 'site.ban.enforce', 'group.permission:create_topics']);
Route::get('/topics/{topic}', [\App\Http\Controllers\TopicController::class, 'show'])->name('topics.show')->middleware(['check.banned']);
Route::get('/posts/{post}', [\App\Http\Controllers\PostController::class, 'show'])->name('posts.show')->middleware(['check.banned']);
Route::get('/topics/{topic}/edit', [\App\Http\Controllers\TopicController::class, 'edit'])->name('topics.edit')->middleware('auth');
Route::put('/topics/{topic}', [\App\Http\Controllers\TopicController::class, 'update'])->name('topics.update')->middleware('auth');
Route::delete('/topics/{topic}', [\App\Http\Controllers\TopicController::class, 'destroy'])->name('topics.destroy')->middleware('auth');

// Moderator routes
Route::middleware(['auth', 'role:Admin|Moderator'])->group(function () {
    Route::post('/topics/{topic}/move', [\App\Http\Controllers\TopicController::class, 'move'])->name('topics.move');
    Route::post('/topics/{topic}/lock', [\App\Http\Controllers\TopicController::class, 'lock'])->name('topics.lock');
    Route::post('/topics/{topic}/unlock', [\App\Http\Controllers\TopicController::class, 'unlock'])->name('topics.unlock');
    Route::post('/topics/{topic}/pin', [\App\Http\Controllers\TopicController::class, 'pin'])->name('topics.pin');
    Route::post('/topics/{topic}/unpin', [\App\Http\Controllers\TopicController::class, 'unpin'])->name('topics.unpin');
});
Route::post('/posts', [\App\Http\Controllers\PostController::class, 'store'])->name('posts.store')->middleware(['auth', 'site.ban.enforce', 'group.permission:create_posts']);
Route::get('/posts/{post}/edit', [\App\Http\Controllers\PostController::class, 'edit'])->name('posts.edit')->middleware('auth');
Route::put('/posts/{post}', [\App\Http\Controllers\PostController::class, 'update'])->name('posts.update')->middleware('auth');
Route::delete('/posts/{post}', [\App\Http\Controllers\PostController::class, 'destroy'])->name('posts.destroy')->middleware('auth');

// Best Answer
Route::middleware(['auth'])->group(function () {
    Route::post('/posts/{post}/best', [\App\Http\Controllers\BestAnswerController::class, 'mark'])->name('posts.best.mark');
    Route::delete('/posts/{post}/best', [\App\Http\Controllers\BestAnswerController::class, 'unmark'])->name('posts.best.unmark');
});
Route::get('/members', [\App\Http\Controllers\MembersController::class, 'index'])->name('members.index');
Route::get('/groups/{slug}', [\App\Http\Controllers\GroupController::class, 'show'])->name('groups.show');

// Messaging system
Route::middleware('auth')->group(function () {
    Route::get('/conversations', [\App\Http\Controllers\ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/conversations/create', [\App\Http\Controllers\ConversationController::class, 'create'])->middleware('site.ban.enforce')->name('conversations.create');
    Route::post('/conversations', [\App\Http\Controllers\ConversationController::class, 'store'])->middleware('site.ban.enforce')->name('conversations.store');
    Route::get('/conversations/{conversation}', [\App\Http\Controllers\ConversationController::class, 'show'])->name('conversations.show');
    Route::post('/conversations/{conversation}/reply', [\App\Http\Controllers\ConversationController::class, 'reply'])->middleware('site.ban.enforce')->name('conversations.reply');
    Route::post('/conversations/{conversation}/leave', [\App\Http\Controllers\ConversationController::class, 'leave'])->name('conversations.leave');
    Route::delete('/conversations/{conversation}', [\App\Http\Controllers\ConversationController::class, 'destroy'])->name('conversations.destroy');

    // Conversation participants management
    Route::post('/conversations/{conversation}/participants', [\App\Http\Controllers\ConversationController::class, 'addParticipant'])
        ->middleware(['site.ban.enforce', 'can:add-participant,conversation'])->name('conversations.participants.add');
    Route::delete('/conversations/{conversation}/participants/{user}', [\App\Http\Controllers\ConversationController::class, 'removeParticipant'])
        ->middleware(['site.ban.enforce', 'can:removeParticipant,conversation,user'])->name('conversations.participants.remove');

    // Notifications
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.readAll');
});

// Shoutbox Chat
Route::get('/chat/messages', [\App\Http\Controllers\ChatController::class, 'index'])->name('chat.messages.index');
Route::post('/chat/messages', [\App\Http\Controllers\ChatController::class, 'store'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.store');
Route::delete('/chat/messages/{message}', [\App\Http\Controllers\ChatController::class, 'destroy'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.destroy');
Route::delete('/chat/messages', [\App\Http\Controllers\ChatController::class, 'prune'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.prune');
Route::post('/chat/messages/{message}/like', [\App\Http\Controllers\ChatController::class, 'toggleLike'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.like');
Route::get('/chat/messages/{message}/likes', [\App\Http\Controllers\ChatController::class, 'getLikes'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.likes');
Route::get('/chat/rooms', [\App\Http\Controllers\ChatController::class, 'rooms'])->name('chat.rooms.index');
Route::post('/chat/rooms', [\App\Http\Controllers\ChatController::class, 'createRoom'])->middleware(['auth', 'site.ban.enforce'])->name('chat.rooms.store');

// Draft autosave endpoints
Route::middleware(['auth', 'site.ban.enforce'])->group(function () {
    Route::get('/drafts', [\App\Http\Controllers\DraftController::class, 'show'])->name('drafts.show');
    Route::post('/drafts', [\App\Http\Controllers\DraftController::class, 'upsert'])->name('drafts.upsert');
    Route::delete('/drafts', [\App\Http\Controllers\DraftController::class, 'destroy'])->name('drafts.destroy');
});

// Mentions
Route::get('/mentions/search', [\App\Http\Controllers\MentionController::class, 'search'])->middleware(['auth'])->name('mentions.search');

// Post Likes
Route::middleware(['auth', 'site.ban.enforce', 'throttle:60,1'])->group(function () {
    Route::post('/posts/{post}/like', [\App\Http\Controllers\PostLikeController::class, 'store'])->name('posts.like');
    Route::delete('/posts/{post}/like', [\App\Http\Controllers\PostLikeController::class, 'destroy'])->name('posts.unlike');
});

// Status Updates
Route::middleware(['auth', 'site.ban.enforce', 'throttle:45,1'])->group(function () {
    Route::post('/status', [\App\Http\Controllers\StatusUpdateController::class, 'store'])->name('status.store');
    Route::post('/status/{status}/like', [\App\Http\Controllers\StatusUpdateController::class, 'like'])->name('status.like');
    Route::delete('/status/{status}/like', [\App\Http\Controllers\StatusUpdateController::class, 'unlike'])->name('status.unlike');
    Route::post('/status/{status}/reply', [\App\Http\Controllers\StatusUpdateController::class, 'reply'])->name('status.reply');
    Route::delete('/status/{status}', [\App\Http\Controllers\StatusUpdateController::class, 'destroy'])->name('status.destroy');
    Route::delete('/status/replies/{reply}', [\App\Http\Controllers\StatusUpdateController::class, 'destroyReply'])->name('status.replies.destroy');
    Route::post('/status/replies/{reply}/like', [\App\Http\Controllers\StatusUpdateController::class, 'likeReply'])->name('status.replies.like');
    Route::delete('/status/replies/{reply}/like', [\App\Http\Controllers\StatusUpdateController::class, 'unlikeReply'])->name('status.replies.unlike');
});

// Support pages
Route::get('/support', [\App\Http\Controllers\SupportController::class, 'help'])->name('support.help');
Route::get('/support/contact', [\App\Http\Controllers\SupportController::class, 'contact'])->name('support.contact');
Route::post('/support/contact', [\App\Http\Controllers\SupportController::class, 'submitContact'])->name('support.contact.submit');
Route::get('/support/rules', [\App\Http\Controllers\SupportController::class, 'rules'])->name('support.rules');

Route::view('/terms', 'terms')->name('terms');
Route::view('/privacy', 'privacy')->name('privacy');
Route::get('/profile/{username}', [\App\Http\Controllers\ProfilePublicController::class, 'show'])
    ->name('profile.public')
    ->middleware(['check.banned']);

Route::get('/profile/{username}/minecraft-stats', [\App\Http\Controllers\ProfilePublicController::class, 'getMinecraftStats'])
        ->name('profile.minecraft-stats')
        ->middleware(['check.banned']);

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Personalized Feed
// Feed merged into dashboard; keep legacy URL redirect
Route::get('/feed', function () {
    return redirect()->route('dashboard');
})->middleware(['auth'])->name('feed.index');

// Follow System
Route::middleware(['auth'])->group(function () {
    Route::post('/users/{user}/follow', [\App\Http\Controllers\FollowController::class, 'followUser'])->name('users.follow');
    Route::delete('/users/{user}/follow', [\App\Http\Controllers\FollowController::class, 'unfollowUser'])->name('users.unfollow');
    Route::post('/topics/{topic}/follow', [\App\Http\Controllers\FollowController::class, 'followTopic'])->name('topics.follow');
    Route::delete('/topics/{topic}/follow', [\App\Http\Controllers\FollowController::class, 'unfollowTopic'])->name('topics.unfollow');
    // Following overview pages
    Route::get('/following', [\App\Http\Controllers\FollowingController::class, 'index'])->name('following.index');
    Route::delete('/following/users/{user}', [\App\Http\Controllers\FollowingController::class, 'unfollowUser'])->name('following.users.unfollow');
    Route::delete('/following/topics/{topic}', [\App\Http\Controllers\FollowingController::class, 'unfollowTopic'])->name('following.topics.unfollow');
});

// Similar topics endpoint
Route::get('/topics/similar/search', [\App\Http\Controllers\SimilarTopicsController::class, 'index'])->name('topics.similar');

// Cosmetics Marketplace
Route::get('/cosmetics', [\App\Http\Controllers\CosmeticController::class, 'index'])->name('cosmetics.index');
Route::post('/cosmetics/{cosmetic}/equip', [\App\Http\Controllers\CosmeticController::class, 'equip'])->middleware(['auth'])->name('cosmetics.equip');
Route::post('/cosmetics/{cosmetic}/unequip', [\App\Http\Controllers\CosmeticController::class, 'unequip'])->middleware(['auth'])->name('cosmetics.unequip');

// Admin area
Route::middleware(['auth', 'admin.access'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/clear-cache', [AdminController::class, 'clearCache'])->name('clear-cache');
    Route::post('/run-scheduler', [AdminController::class, 'runScheduler'])->name('run-scheduler');
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::get('/servers', [AdminController::class, 'servers'])->name('servers.index');
    Route::post('/servers/{server}/ping', [AdminController::class, 'pingServer'])->name('servers.ping');

    // Server Management (RCON)
    Route::get('/servers/{server}/console', [\App\Http\Controllers\Admin\ServerManagementController::class, 'console'])->name('servers.console');
    Route::post('/servers/{server}/execute-command', [\App\Http\Controllers\Admin\ServerManagementController::class, 'executeCommand'])->name('servers.execute-command');
    Route::get('/servers/{server}/status', [\App\Http\Controllers\Admin\ServerManagementController::class, 'getStatus'])->name('servers.status');
    Route::get('/servers/{server}/info', [\App\Http\Controllers\Admin\ServerManagementController::class, 'getServerInfo'])->name('servers.info');
    Route::post('/servers/{server}/restart', [\App\Http\Controllers\Admin\ServerManagementController::class, 'restart'])->name('servers.restart');
    Route::post('/servers/{server}/restart-round', [\App\Http\Controllers\Admin\ServerManagementController::class, 'restartRound'])->name('servers.restart-round');
    Route::post('/servers/{server}/pause', [\App\Http\Controllers\Admin\ServerManagementController::class, 'pauseServer'])->name('servers.pause');
    Route::post('/servers/{server}/change-map', [\App\Http\Controllers\Admin\ServerManagementController::class, 'changeMap'])->name('servers.change-map');
    Route::get('/servers/{server}/maps', [\App\Http\Controllers\Admin\ServerManagementController::class, 'getMaps'])->name('servers.maps');
    Route::post('/servers/{server}/kick-player', [\App\Http\Controllers\Admin\ServerManagementController::class, 'kickPlayer'])->name('servers.kick-player');
    Route::post('/servers/{server}/say', [\App\Http\Controllers\Admin\ServerManagementController::class, 'sayToAll'])->name('servers.say');
    Route::get('/servers/{server}/test-connection', [\App\Http\Controllers\Admin\ServerManagementController::class, 'testConnection'])->name('servers.test-connection');

    Route::get('/topics', [AdminController::class, 'topics'])->name('topics');
    Route::get('/posts', [AdminController::class, 'posts'])->name('posts');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings/membertitle', [AdminController::class, 'updateMemberTitleSetting'])->name('settings.membertitle');
    Route::post('/settings/banned-words', [AdminController::class, 'updateBannedWords'])->name('settings.banned-words');

    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\Admin\AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/create', [\App\Http\Controllers\Admin\AdminNotificationController::class, 'create'])->name('notifications.create');
    Route::post('/notifications', [\App\Http\Controllers\Admin\AdminNotificationController::class, 'store'])->name('notifications.store');

    // Module manager (optional features)
    Route::get('/modules', [\App\Http\Controllers\Admin\ModuleController::class, 'index'])->name('modules.index');
    Route::post('/modules/{module}', [\App\Http\Controllers\Admin\ModuleController::class, 'update'])
        ->where('module', '[a-z][a-z0-9_.]*')->name('modules.update');

    // Attachment management
    Route::prefix('attachments')->name('attachments.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AttachmentController::class, 'index'])->name('index');
        Route::get('/{attachment}', [\App\Http\Controllers\Admin\AttachmentController::class, 'show'])->name('show');
        Route::post('/{attachment}/approve', [\App\Http\Controllers\Admin\AttachmentController::class, 'approve'])->name('approve');
        Route::post('/{attachment}/reject', [\App\Http\Controllers\Admin\AttachmentController::class, 'reject'])->name('reject');
        Route::delete('/{attachment}', [\App\Http\Controllers\Admin\AttachmentController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-action', [\App\Http\Controllers\Admin\AttachmentController::class, 'bulkAction'])->name('bulk-action');
        Route::get('/permissions/groups', [\App\Http\Controllers\Admin\AttachmentController::class, 'permissions'])->name('permissions');
        Route::put('/permissions/groups/{group}', [\App\Http\Controllers\Admin\AttachmentController::class, 'updatePermissions'])->name('permissions.update');
        Route::post('/cleanup', [\App\Http\Controllers\Admin\AttachmentController::class, 'cleanup'])->name('cleanup');
        Route::get('/storage/stats', [\App\Http\Controllers\Admin\AttachmentController::class, 'storage'])->name('storage');
    });

    // Forum management
    Route::get('/forums', [AdminController::class, 'forums'])->name('forums.index');
    Route::get('/forums/create', [AdminController::class, 'createForum'])->name('forums.create');
    Route::post('/forums', [AdminController::class, 'storeForum'])->name('forums.store');
    Route::post('/forums/{forum}/move/{direction}', [AdminController::class, 'moveForum'])->name('forums.move');
    Route::get('/forums/{forum}/edit', [AdminController::class, 'editForum'])->name('forums.edit');
    Route::put('/forums/{forum}', [AdminController::class, 'updateForum'])->name('forums.update');
    Route::delete('/forums/{forum}', [AdminController::class, 'destroyForum'])->name('forums.destroy');

    // Group management
    Route::resource('groups', \App\Http\Controllers\Admin\GroupController::class);
    Route::post('/groups/{group}/members', [\App\Http\Controllers\Admin\GroupController::class, 'addMember'])->name('groups.members.add');
    Route::delete('/groups/{group}/members/{user}', [\App\Http\Controllers\Admin\GroupController::class, 'removeMember'])->name('groups.members.remove');

    // Achievement management
    Route::resource('achievements', \App\Http\Controllers\Admin\AchievementController::class);
    Route::post('/achievements/{achievement}/award', [\App\Http\Controllers\Admin\AchievementController::class, 'award'])->name('achievements.award');
    Route::post('/achievements/{achievement}/revoke', [\App\Http\Controllers\Admin\AchievementController::class, 'revoke'])->name('achievements.revoke');
    Route::get('/achievements/{achievement}/recipients/search', [\App\Http\Controllers\Admin\AchievementController::class, 'searchRecipients'])->name('achievements.recipients.search');

    // Cosmetics management
    Route::resource('cosmetics', \App\Http\Controllers\Admin\CosmeticAdminController::class);
    Route::post('/achievements/resync', [\App\Http\Controllers\Admin\AchievementController::class, 'resyncAll'])->name('achievements.resync');

    // Level management
    Route::resource('levels', \App\Http\Controllers\Admin\LevelController::class);
    Route::post('/xp/settings/update', [\App\Http\Controllers\Admin\LevelController::class, 'updateXpSettings'])->name('xp.settings.update');

    // Sidebar manager
    Route::resource('sidebar', \App\Http\Controllers\Admin\SidebarWidgetController::class)->parameters([
        'sidebar' => 'sidebar',
    ]);

    // User management
    Route::get('/users/search', [AdminController::class, 'searchUsers'])->name('users.search');
    Route::post('/users/{user}/assign-role', [AdminController::class, 'assignRole'])->name('users.assign-role');
    Route::post('/users/{user}/remove-role', [AdminController::class, 'removeRole'])->name('users.remove-role');
    Route::post('/users/{user}/toggle-role', [AdminController::class, 'toggleRole'])->name('users.toggle-role');
    Route::post('/users/{user}/toggle-verification', [AdminController::class, 'toggleVerification'])->name('users.toggle-verification');
    Route::post('/users/{user}/member-title', [AdminController::class, 'updateMemberTitle'])->name('users.member-title');
    Route::post('/users/{user}/permissions', [AdminController::class, 'updateUserPermissions'])->name('users.permissions');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
    Route::post('/users/{user}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/ban', [AdminController::class, 'banUser'])->name('users.ban');
    Route::post('/users/{user}/unban', [AdminController::class, 'unbanUser'])->name('users.unban');
    Route::post('/users/{user}/xp-multiplier', [AdminController::class, 'setUserXpMultiplier'])->name('users.xp-multiplier.set');
    Route::delete('/users/{user}/xp-multiplier', [AdminController::class, 'removeUserXpMultiplier'])->name('users.xp-multiplier.remove');

    // API endpoints for admin actions
    Route::post('/cache/clear', [AdminController::class, 'clearCache'])->name('cache.clear');
    Route::post('/scheduler/run', [AdminController::class, 'runScheduler'])->name('scheduler.run');
    Route::post('/optimize', [AdminController::class, 'optimize'])->name('optimize');
    Route::post('/sync-achievements', [AdminController::class, 'syncAchievements'])->name('sync-achievements');

    // Badges management
    Route::get('/badges', [\App\Http\Controllers\Admin\BadgeController::class, 'index'])->name('badges.index');
    Route::post('/badges/import', [\App\Http\Controllers\Admin\BadgeController::class, 'importFromStorage'])->name('badges.import');
    Route::post('/badges/assign', [\App\Http\Controllers\Admin\BadgeController::class, 'assign'])->name('badges.assign');
    Route::post('/badges/revoke', [\App\Http\Controllers\Admin\BadgeController::class, 'revoke'])->name('badges.revoke');

    // Chat room management
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::resource('rooms', \App\Http\Controllers\Admin\ChatRoomController::class);
        Route::get('rooms/{room}/messages', [\App\Http\Controllers\Admin\ChatRoomController::class, 'messages'])->name('rooms.messages');
        Route::delete('rooms/{room}/messages', [\App\Http\Controllers\Admin\ChatRoomController::class, 'clearMessages'])->name('rooms.clearMessages');
        Route::delete('messages/{message}', [\App\Http\Controllers\Admin\ChatRoomController::class, 'deleteMessage'])->name('rooms.deleteMessage');
        Route::post('rooms/{room}/moderators', [\App\Http\Controllers\Admin\ChatRoomController::class, 'addModerator'])->name('rooms.addModerator');
        Route::delete('rooms/{room}/moderators/{user}', [\App\Http\Controllers\Admin\ChatRoomController::class, 'removeModerator'])->name('rooms.removeModerator');
    });

});

// Steam Authentication Routes
// Accept POST from login form (with Turnstile token) for redirect to Steam
Route::post('/auth/steam', [\App\Http\Controllers\Auth\SteamController::class, 'redirectToSteam'])->name('auth.steam');
// Also accept GET for direct linking from profile
Route::get('/auth/steam', [\App\Http\Controllers\Auth\SteamController::class, 'redirectToSteam'])->name('auth.steam.get');
Route::get('/stats', [\App\Http\Controllers\StatsController::class, 'index'])->name('stats.index');

Route::get('/auth/steam/callback', [\App\Http\Controllers\Auth\SteamController::class, 'handleSteamCallback'])->name('auth.steam.callback');
Route::post('/auth/steam/unlink', [\App\Http\Controllers\Auth\SteamController::class, 'unlinkSteam'])->name('auth.steam.unlink')->middleware('auth');

// Minecraft Authentication Routes
Route::post('/auth/minecraft/unlink', [\App\Http\Controllers\Api\MinecraftLinkController::class, 'unlinkAccountWeb'])->name('auth.minecraft.unlink')->middleware('auth');

Route::middleware('auth')->group(function () {

    // Appeals
    Route::middleware('auth')->group(function () {
        // Appeals routes
        Route::get('/appeals', [\App\Http\Controllers\AppealController::class, 'index'])->name('appeals.index');
        Route::get('/appeals/create', [\App\Http\Controllers\AppealController::class, 'create'])->name('appeals.create');
        Route::post('/appeals', [\App\Http\Controllers\AppealController::class, 'store'])->name('appeals.store');
        Route::get('/appeals/{appeal}', [\App\Http\Controllers\AppealController::class, 'show'])->name('appeals.show');
    });

    // Appeals admin
    Route::middleware(['auth', 'role:Admin|Moderator'])->group(function () {
        Route::get('/admin/appeals', [\App\Http\Controllers\AppealController::class, 'adminIndex'])->name('appeals.admin.index');
        Route::get('/admin/appeals/{appeal}', [\App\Http\Controllers\AppealController::class, 'show'])->name('appeals.admin.show');
        Route::post('/admin/appeals/{appeal}/status', [\App\Http\Controllers\AppealController::class, 'updateStatus'])->name('appeals.admin.update-status');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}/go', [\App\Http\Controllers\NotificationController::class, 'go'])->name('notifications.go');
});

require __DIR__.'/auth.php';

// Username autocomplete for the conversation participant picker
Route::get('/api/users/search', \App\Http\Controllers\Api\UserSearchController::class)
    ->middleware(['auth', 'throttle:60,1'])
    ->name('api.users.search');

// Global search routes
Route::get('/search', [\App\Http\Controllers\SearchController::class, 'index'])->name('search.index');
Route::get('/api/search', [\App\Http\Controllers\SearchController::class, 'search'])->name('api.search');

// Subscription routes for users
Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
    // Public routes
    Route::get('/plans', [\App\Http\Controllers\SubscriptionPlanController::class, 'index'])->name('plans');
    Route::get('/plans/{plan:slug}', [\App\Http\Controllers\SubscriptionPlanController::class, 'show'])->name('show');

    // PayPal IPN and return routes (no middleware needed)
    Route::post('/ipn', [\App\Http\Controllers\PayPalController::class, 'handleIPN'])->name('ipn');
    Route::get('/success', [\App\Http\Controllers\PayPalController::class, 'success'])->name('success');
    Route::get('/cancelled', [\App\Http\Controllers\PayPalController::class, 'cancel'])->name('cancelled');

    // Authenticated routes
    Route::middleware(['auth', 'verified', 'check.banned'])->group(function () {
        Route::get('/my', [\App\Http\Controllers\UserSubscriptionController::class, 'index'])->name('my');
        Route::get('/plans/{plan:slug}/checkout', [\App\Http\Controllers\SubscriptionPlanController::class, 'checkout'])->name('checkout');
        Route::post('/plans/{plan:slug}/purchase', [\App\Http\Controllers\UserSubscriptionController::class, 'purchase'])->name('purchase');
        Route::post('/cancel/{subscription}', [\App\Http\Controllers\UserSubscriptionController::class, 'cancel'])->name('cancel');
    });
});

// Attachment routes
Route::middleware(['auth', 'verified', 'check.banned'])->prefix('attachments')->name('attachments.')->group(function () {
    Route::post('/upload', [\App\Http\Controllers\AttachmentController::class, 'upload'])->name('upload');
    Route::get('/{attachment}/download', [\App\Http\Controllers\AttachmentController::class, 'download'])->name('download');
    Route::delete('/{attachment}', [\App\Http\Controllers\AttachmentController::class, 'destroy'])->name('delete');
    Route::get('/', [\App\Http\Controllers\AttachmentController::class, 'index'])->name('index');
});

// Shortened URL redirects (must be one of the last routes to avoid conflicts)
Route::get('/manifest.webmanifest', \App\Http\Controllers\WebManifestController::class)->name('pwa.manifest');

Route::get('/{keyword}', [\App\Http\Controllers\UrlRedirectController::class, 'redirect'])
    ->where('keyword', '[a-zA-Z0-9\-_]+')
    ->name('url.redirect');

// Fallback route to ensure 404s render with web middleware (session/auth available)
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
