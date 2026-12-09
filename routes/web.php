<?php

use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Admin\AdminSystemController;
use App\Http\Controllers\Admin\BadgeController;
use App\Http\Controllers\Admin\BrandingController;
use App\Http\Controllers\Admin\ChatRoomController;
use App\Http\Controllers\Admin\CosmeticAdminController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\LicenseController;
use App\Http\Controllers\Admin\MailLogController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MemberModerationController;
use App\Http\Controllers\Admin\MemberRoleController;
use App\Http\Controllers\Admin\MemberXpController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ServerManagementController;
use App\Http\Controllers\Admin\SidebarWidgetController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\UpdatesController;
use App\Http\Controllers\Admin\UrlShortenerController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\MinecraftLinkController;
use App\Http\Controllers\Api\UserSearchController;
use App\Http\Controllers\AppealController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\SteamController;
use App\Http\Controllers\BanController;
use App\Http\Controllers\BbcodeController;
use App\Http\Controllers\BestAnswerController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\CosmeticController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\FollowingController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MembersController;
use App\Http\Controllers\MentionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayPalController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostLikeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePublicController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\SimilarTopicsController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\StatusUpdateController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TopicController;
use App\Http\Controllers\UrlRedirectController;
use App\Http\Controllers\UserSubscriptionController;
use App\Http\Controllers\WebManifestController;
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

Route::get('/', HomeController::class)->name('home');

// Banned user page
Route::get('/banned', [BanController::class, 'show'])->name('banned');

// Admin Maintenance Routes (Accessible during maintenance mode)
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance');
    Route::post('/maintenance/enable', [MaintenanceController::class, 'enable'])->name('maintenance.enable');
    Route::post('/maintenance/disable', [MaintenanceController::class, 'disable'])->name('maintenance.disable');
    Route::get('/maintenance/emergency-disable', [MaintenanceController::class, 'emergencyDisable'])->name('maintenance.emergency-disable');
    Route::get('/maintenance/status', [MaintenanceController::class, 'status'])->name('maintenance.status');
    Route::post('/maintenance/extend', [MaintenanceController::class, 'extend'])->name('maintenance.extend');
});

// Admin System Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin/system')->name('admin.system.')->group(function () {
    Route::get('/logs', [AdminSystemController::class, 'logs'])->name('logs');
    Route::get('/mail-logs', [AdminSystemController::class, 'mailLogs'])->name('mail-logs');
    Route::get('/mail-logs/{id}', [AdminSystemController::class, 'mailLogShow'])->name('mail-logs.show');
    Route::get('/settings', [AdminSystemController::class, 'settings'])->name('settings');
    Route::put('/settings', [AdminSystemController::class, 'updateSettings'])->name('settings.update');
    Route::get('/sync', [AdminSystemController::class, 'sync'])->name('sync');
    Route::post('/maintenance/disable', [AdminSystemController::class, 'disableMaintenance'])->name('maintenance.disable');
});

// Removed advanced logging routes for performance

// Admin URL Shortener Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('url-shortener', UrlShortenerController::class)->parameters(['url-shortener' => 'shortenedUrl']);
    Route::post('/url-shortener/{shortenedUrl}/toggle', [UrlShortenerController::class, 'toggle'])->name('url-shortener.toggle');
});

// Admin Subscription Management Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin/subscriptions')->name('admin.subscriptions.')->group(function () {
    Route::get('/', [AdminSubscriptionController::class, 'index'])->name('index');
    Route::get('/create', [AdminSubscriptionController::class, 'create'])->name('create');
    Route::post('/', [AdminSubscriptionController::class, 'store'])->name('store');
    Route::get('/{plan}/edit', [AdminSubscriptionController::class, 'edit'])->name('edit');
    Route::patch('/{plan}', [AdminSubscriptionController::class, 'update'])->name('update');
    Route::delete('/{plan}', [AdminSubscriptionController::class, 'destroy'])->name('destroy');
    Route::get('/active', [AdminSubscriptionController::class, 'subscriptions'])->name('active');
    Route::get('/transactions', [AdminSubscriptionController::class, 'transactions'])->name('transactions');
    Route::post('/subscription/{subscription}/extend', [AdminSubscriptionController::class, 'extendSubscription'])->name('extend');
    Route::post('/subscription/{subscription}/cancel', [AdminSubscriptionController::class, 'cancelSubscription'])->name('cancel');
    Route::get('/gift', [AdminSubscriptionController::class, 'giftForm'])->name('gift');
    Route::post('/gift', [AdminSubscriptionController::class, 'giftSubscription'])->name('gift.process');
});

// Admin Mail Log Management Routes
Route::middleware(['auth', 'role:Admin'])->prefix('admin/mail-logs')->name('admin.mail-logs.')->group(function () {
    Route::get('/', [MailLogController::class, 'index'])->name('index');
    Route::get('/{mailLog}', [MailLogController::class, 'show'])->name('show');
    Route::post('/{mailLog}/bounce', [MailLogController::class, 'markAsBounced'])->name('bounce');
    Route::post('/{mailLog}/resend', [MailLogController::class, 'resend'])->name('resend');
    Route::post('/bulk-resend', [MailLogController::class, 'bulkResend'])->name('bulk-resend');
    Route::post('/cleanup', [MailLogController::class, 'cleanup'])->name('cleanup');
});

Route::post('/bbcode/preview', [BbcodeController::class, 'preview'])->name('bbcode.preview');

Route::get('/servers', [ServerController::class, 'index'])->name('servers.index');
Route::get('/servers/create', [ServerController::class, 'create'])->name('servers.create')->middleware(['auth', 'verified']);
Route::post('/servers', [ServerController::class, 'store'])->name('servers.store')->middleware(['auth', 'verified']);
Route::get('/servers/{server}', [ServerController::class, 'show'])->name('servers.show');
Route::get('/servers/{server}/edit', [ServerController::class, 'edit'])->name('servers.edit')->middleware(['auth', 'verified']);
Route::put('/servers/{server}', [ServerController::class, 'update'])->name('servers.update')->middleware(['auth', 'verified']);
Route::delete('/servers/{server}', [ServerController::class, 'destroy'])->name('servers.destroy')->middleware(['auth', 'verified']);
Route::get('/forums', [ForumController::class, 'index'])->name('forums.index')->middleware(['check.banned']);
Route::get('/forums/{forum}', [ForumController::class, 'show'])->name('forums.show')->middleware(['check.banned']);
Route::get('/topics/create', [TopicController::class, 'create'])->name('topics.create')->middleware(['auth', 'verified', 'site.ban.enforce', 'group.permission:create_topics']);
Route::get('/forums/{forum}/topics/create', [TopicController::class, 'create'])->name('forums.topics.create')->middleware(['auth', 'verified', 'site.ban.enforce', 'group.permission:create_topics']);
Route::post('/topics', [TopicController::class, 'store'])->name('topics.store')->middleware(['auth', 'verified', 'site.ban.enforce', 'group.permission:create_topics']);
Route::get('/topics/{topic}', [TopicController::class, 'show'])->name('topics.show')->middleware(['check.banned']);
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show')->middleware(['check.banned']);
Route::get('/topics/{topic}/edit', [TopicController::class, 'edit'])->name('topics.edit')->middleware('auth');
Route::put('/topics/{topic}', [TopicController::class, 'update'])->name('topics.update')->middleware('auth');
Route::delete('/topics/{topic}', [TopicController::class, 'destroy'])->name('topics.destroy')->middleware('auth');

// Moderator routes
Route::middleware(['auth', 'role:Admin|Moderator'])->group(function () {
    Route::post('/topics/{topic}/move', [TopicController::class, 'move'])->name('topics.move');
    Route::post('/topics/{topic}/lock', [TopicController::class, 'lock'])->name('topics.lock');
    Route::post('/topics/{topic}/unlock', [TopicController::class, 'unlock'])->name('topics.unlock');
    Route::post('/topics/{topic}/pin', [TopicController::class, 'pin'])->name('topics.pin');
    Route::post('/topics/{topic}/unpin', [TopicController::class, 'unpin'])->name('topics.unpin');
});
Route::post('/posts', [PostController::class, 'store'])->name('posts.store')->middleware(['auth', 'site.ban.enforce', 'group.permission:create_posts']);
Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit')->middleware('auth');
Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update')->middleware('auth');
Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy')->middleware('auth');

// Best Answer
Route::middleware(['auth'])->group(function () {
    Route::post('/posts/{post}/best', [BestAnswerController::class, 'mark'])->name('posts.best.mark');
    Route::delete('/posts/{post}/best', [BestAnswerController::class, 'unmark'])->name('posts.best.unmark');
});
Route::get('/members', [MembersController::class, 'index'])->name('members.index');
Route::get('/groups/{slug}', [GroupController::class, 'show'])->name('groups.show');

// Messaging system
Route::middleware('auth')->group(function () {
    Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/conversations/create', [ConversationController::class, 'create'])->middleware('site.ban.enforce')->name('conversations.create');
    Route::post('/conversations', [ConversationController::class, 'store'])->middleware('site.ban.enforce')->name('conversations.store');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::post('/conversations/{conversation}/reply', [ConversationController::class, 'reply'])->middleware('site.ban.enforce')->name('conversations.reply');
    Route::post('/conversations/{conversation}/leave', [ConversationController::class, 'leave'])->name('conversations.leave');
    Route::delete('/conversations/{conversation}', [ConversationController::class, 'destroy'])->name('conversations.destroy');

    // Conversation participants management
    Route::post('/conversations/{conversation}/participants', [ConversationController::class, 'addParticipant'])
        ->middleware(['site.ban.enforce', 'can:add-participant,conversation'])->name('conversations.participants.add');
    Route::delete('/conversations/{conversation}/participants/{user}', [ConversationController::class, 'removeParticipant'])
        ->middleware(['site.ban.enforce', 'can:removeParticipant,conversation,user'])->name('conversations.participants.remove');

    // Notifications
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'readAll'])->name('notifications.readAll');
});

// Shoutbox Chat
Route::get('/chat/messages', [ChatController::class, 'index'])->name('chat.messages.index');
Route::post('/chat/messages', [ChatController::class, 'store'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.store');
Route::delete('/chat/messages/{message}', [ChatController::class, 'destroy'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.destroy');
Route::delete('/chat/messages', [ChatController::class, 'prune'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.prune');
Route::post('/chat/messages/{message}/like', [ChatController::class, 'toggleLike'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.like');
Route::get('/chat/messages/{message}/likes', [ChatController::class, 'getLikes'])->middleware(['auth', 'site.ban.enforce'])->name('chat.messages.likes');
Route::get('/chat/rooms', [ChatController::class, 'rooms'])->name('chat.rooms.index');
Route::post('/chat/rooms', [ChatController::class, 'createRoom'])->middleware(['auth', 'site.ban.enforce'])->name('chat.rooms.store');

// Draft autosave endpoints
Route::middleware(['auth', 'site.ban.enforce'])->group(function () {
    Route::get('/drafts', [DraftController::class, 'show'])->name('drafts.show');
    Route::post('/drafts', [DraftController::class, 'upsert'])->name('drafts.upsert');
    Route::delete('/drafts', [DraftController::class, 'destroy'])->name('drafts.destroy');
});

// Mentions
Route::get('/mentions/search', [MentionController::class, 'search'])->middleware(['auth'])->name('mentions.search');

// Post Likes
Route::middleware(['auth', 'site.ban.enforce', 'throttle:60,1'])->group(function () {
    Route::post('/posts/{post}/like', [PostLikeController::class, 'store'])->name('posts.like');
    Route::delete('/posts/{post}/like', [PostLikeController::class, 'destroy'])->name('posts.unlike');
});

// Status Updates
Route::middleware(['auth', 'site.ban.enforce', 'throttle:45,1'])->group(function () {
    Route::post('/status', [StatusUpdateController::class, 'store'])->name('status.store');
    Route::post('/status/{status}/like', [StatusUpdateController::class, 'like'])->name('status.like');
    Route::delete('/status/{status}/like', [StatusUpdateController::class, 'unlike'])->name('status.unlike');
    Route::post('/status/{status}/reply', [StatusUpdateController::class, 'reply'])->name('status.reply');
    Route::delete('/status/{status}', [StatusUpdateController::class, 'destroy'])->name('status.destroy');
    Route::delete('/status/replies/{reply}', [StatusUpdateController::class, 'destroyReply'])->name('status.replies.destroy');
    Route::post('/status/replies/{reply}/like', [StatusUpdateController::class, 'likeReply'])->name('status.replies.like');
    Route::delete('/status/replies/{reply}/like', [StatusUpdateController::class, 'unlikeReply'])->name('status.replies.unlike');
});

// Support pages
Route::get('/support', [SupportController::class, 'help'])->name('support.help');
Route::get('/support/contact', [SupportController::class, 'contact'])->name('support.contact');
Route::post('/support/contact', [SupportController::class, 'submitContact'])->name('support.contact.submit');
Route::get('/support/rules', [SupportController::class, 'rules'])->name('support.rules');

Route::view('/terms', 'terms')->name('terms');
Route::view('/privacy', 'privacy')->name('privacy');
Route::get('/profile/{username}', [ProfilePublicController::class, 'show'])
    ->name('profile.public')
    ->middleware(['check.banned']);

Route::get('/profile/{username}/minecraft-stats', [ProfilePublicController::class, 'getMinecraftStats'])
    ->name('profile.minecraft-stats')
    ->middleware(['check.banned']);

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Personalized Feed
// Feed merged into dashboard; keep legacy URL redirect
Route::get('/feed', function () {
    return redirect()->route('dashboard');
})->middleware(['auth'])->name('feed.index');

// Follow System
Route::middleware(['auth'])->group(function () {
    Route::post('/users/{user}/follow', [FollowController::class, 'followUser'])->name('users.follow');
    Route::delete('/users/{user}/follow', [FollowController::class, 'unfollowUser'])->name('users.unfollow');
    Route::post('/topics/{topic}/follow', [FollowController::class, 'followTopic'])->name('topics.follow');
    Route::delete('/topics/{topic}/follow', [FollowController::class, 'unfollowTopic'])->name('topics.unfollow');
    // Following overview pages
    Route::get('/following', [FollowingController::class, 'index'])->name('following.index');
    Route::delete('/following/users/{user}', [FollowingController::class, 'unfollowUser'])->name('following.users.unfollow');
    Route::delete('/following/topics/{topic}', [FollowingController::class, 'unfollowTopic'])->name('following.topics.unfollow');
});

// Similar topics endpoint
Route::get('/topics/similar/search', [SimilarTopicsController::class, 'index'])->name('topics.similar');

// Cosmetics Marketplace
Route::get('/cosmetics', [CosmeticController::class, 'index'])->name('cosmetics.index');
Route::post('/cosmetics/{cosmetic}/equip', [CosmeticController::class, 'equip'])->middleware(['auth'])->name('cosmetics.equip');
Route::post('/cosmetics/{cosmetic}/unequip', [CosmeticController::class, 'unequip'])->middleware(['auth'])->name('cosmetics.unequip');

// Admin area
Route::middleware(['auth', 'admin.access'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/clear-cache', [AdminController::class, 'clearCache'])->name('clear-cache');
    Route::post('/run-scheduler', [AdminController::class, 'runScheduler'])->name('run-scheduler');
    Route::get('/users', [MemberController::class, 'index'])->name('users.index');
    Route::get('/users/{user}/edit', [MemberController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [MemberController::class, 'update'])->name('users.update');
    Route::get('/servers', [AdminController::class, 'servers'])->name('servers.index');
    Route::post('/servers/{server}/ping', [AdminController::class, 'pingServer'])->name('servers.ping');

    // Server Management (RCON)
    Route::get('/servers/{server}/console', [ServerManagementController::class, 'console'])->name('servers.console');
    Route::post('/servers/{server}/execute-command', [ServerManagementController::class, 'executeCommand'])->name('servers.execute-command');
    Route::get('/servers/{server}/status', [ServerManagementController::class, 'getStatus'])->name('servers.status');
    Route::get('/servers/{server}/info', [ServerManagementController::class, 'getServerInfo'])->name('servers.info');
    Route::post('/servers/{server}/restart', [ServerManagementController::class, 'restart'])->name('servers.restart');
    Route::post('/servers/{server}/restart-round', [ServerManagementController::class, 'restartRound'])->name('servers.restart-round');
    Route::post('/servers/{server}/pause', [ServerManagementController::class, 'pauseServer'])->name('servers.pause');
    Route::post('/servers/{server}/change-map', [ServerManagementController::class, 'changeMap'])->name('servers.change-map');
    Route::get('/servers/{server}/maps', [ServerManagementController::class, 'getMaps'])->name('servers.maps');
    Route::post('/servers/{server}/kick-player', [ServerManagementController::class, 'kickPlayer'])->name('servers.kick-player');
    Route::post('/servers/{server}/say', [ServerManagementController::class, 'sayToAll'])->name('servers.say');
    Route::get('/servers/{server}/test-connection', [ServerManagementController::class, 'testConnection'])->name('servers.test-connection');

    Route::get('/topics', [AdminController::class, 'topics'])->name('topics');
    Route::get('/posts', [AdminController::class, 'posts'])->name('posts');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings/membertitle', [AdminController::class, 'updateMemberTitleSetting'])->name('settings.membertitle');
    Route::post('/settings/banned-words', [AdminController::class, 'updateBannedWords'])->name('settings.banned-words');

    // Notifications
    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/create', [AdminNotificationController::class, 'create'])->name('notifications.create');
    Route::post('/notifications', [AdminNotificationController::class, 'store'])->name('notifications.store');

    // Admin CP: overview and appearance
    Route::get('/health', SystemHealthController::class)->name('health');
    Route::get('/appearance/branding', [BrandingController::class, 'edit'])->name('appearance.branding');
    Route::put('/appearance/branding', [BrandingController::class, 'update'])->name('appearance.branding.update');
    Route::get('/appearance/themes', [ThemeController::class, 'index'])->name('appearance.themes');
    Route::post('/appearance/themes/preview/stop', [ThemeController::class, 'stopPreview'])->name('appearance.themes.preview.stop');
    Route::post('/appearance/themes/{theme}/activate', [ThemeController::class, 'activate'])->name('appearance.themes.activate')->where('theme', '[a-z0-9-]+');
    Route::post('/appearance/themes/{theme}/preview', [ThemeController::class, 'preview'])->name('appearance.themes.preview')->where('theme', '[a-z0-9-]+');
    Route::get('/system/license', [LicenseController::class, 'show'])->name('license');
    Route::put('/system/license', [LicenseController::class, 'update'])->name('license.update');
    Route::delete('/system/license', [LicenseController::class, 'destroy'])->name('license.destroy');
    Route::get('/system/updates', [UpdatesController::class, 'index'])->name('updates');
    Route::put('/system/updates/policy', [UpdatesController::class, 'policy'])->name('updates.policy');
    Route::post('/system/updates/{version}/apply', [UpdatesController::class, 'apply'])->name('updates.apply')->where('version', '\d+\.\d+\.\d+');
    Route::post('/system/updates/history/{update}/restore', [UpdatesController::class, 'restore'])->name('updates.restore');

    // Module manager (optional features)
    Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
    Route::post('/modules/{module}', [ModuleController::class, 'update'])
        ->where('module', '[a-z][a-z0-9_.]*')->name('modules.update');

    // Attachment management
    Route::prefix('attachments')->name('attachments.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\AttachmentController::class, 'index'])->name('index');
        Route::get('/{attachment}', [App\Http\Controllers\Admin\AttachmentController::class, 'show'])->name('show');
        Route::post('/{attachment}/approve', [App\Http\Controllers\Admin\AttachmentController::class, 'approve'])->name('approve');
        Route::post('/{attachment}/reject', [App\Http\Controllers\Admin\AttachmentController::class, 'reject'])->name('reject');
        Route::delete('/{attachment}', [App\Http\Controllers\Admin\AttachmentController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-action', [App\Http\Controllers\Admin\AttachmentController::class, 'bulkAction'])->name('bulk-action');
        Route::get('/permissions/groups', [App\Http\Controllers\Admin\AttachmentController::class, 'permissions'])->name('permissions');
        Route::put('/permissions/groups/{group}', [App\Http\Controllers\Admin\AttachmentController::class, 'updatePermissions'])->name('permissions.update');
        Route::post('/cleanup', [App\Http\Controllers\Admin\AttachmentController::class, 'cleanup'])->name('cleanup');
        Route::get('/storage/stats', [App\Http\Controllers\Admin\AttachmentController::class, 'storage'])->name('storage');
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
    Route::post('/groups/bulk', [App\Http\Controllers\Admin\GroupController::class, 'bulk'])->name('groups.bulk');
    Route::resource('groups', App\Http\Controllers\Admin\GroupController::class);
    Route::post('/groups/{group}/members', [App\Http\Controllers\Admin\GroupController::class, 'addMember'])->name('groups.members.add');
    Route::delete('/groups/{group}/members/{user}', [App\Http\Controllers\Admin\GroupController::class, 'removeMember'])->name('groups.members.remove');
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions');
    Route::put('/permissions', [PermissionController::class, 'update'])->name('permissions.update');

    // Achievement management
    Route::resource('achievements', AchievementController::class);
    Route::post('/achievements/{achievement}/award', [AchievementController::class, 'award'])->name('achievements.award');
    Route::post('/achievements/{achievement}/revoke', [AchievementController::class, 'revoke'])->name('achievements.revoke');
    Route::get('/achievements/{achievement}/recipients/search', [AchievementController::class, 'searchRecipients'])->name('achievements.recipients.search');

    // Cosmetics management
    Route::resource('cosmetics', CosmeticAdminController::class);
    Route::post('/achievements/resync', [AchievementController::class, 'resyncAll'])->name('achievements.resync');

    // Level management
    Route::resource('levels', LevelController::class);
    Route::post('/xp/settings/update', [LevelController::class, 'updateXpSettings'])->name('xp.settings.update');

    // Sidebar manager
    Route::resource('sidebar', SidebarWidgetController::class)->parameters([
        'sidebar' => 'sidebar',
    ]);

    // User management
    Route::get('/users/search', [MemberController::class, 'search'])->name('users.search');
    Route::post('/users/bulk', [MemberModerationController::class, 'bulk'])->name('users.bulk');
    Route::post('/users/{user}/assign-role', [MemberRoleController::class, 'assign'])->name('users.assign-role');
    Route::post('/users/{user}/remove-role', [MemberRoleController::class, 'remove'])->name('users.remove-role');
    Route::post('/users/{user}/toggle-role', [MemberRoleController::class, 'toggleAdmin'])->name('users.toggle-role');
    Route::post('/users/{user}/toggle-verification', [MemberModerationController::class, 'toggleVerification'])->name('users.toggle-verification');
    Route::post('/users/{user}/member-title', [MemberController::class, 'updateTitle'])->name('users.member-title');
    Route::post('/users/{user}/permissions', [MemberController::class, 'updatePermissions'])->name('users.permissions');
    Route::delete('/users/{user}', [MemberController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/toggle-status', [MemberController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/ban', [MemberModerationController::class, 'ban'])->name('users.ban');
    Route::post('/users/{user}/unban', [MemberModerationController::class, 'unban'])->name('users.unban');
    Route::post('/users/{user}/xp-multiplier', [MemberXpController::class, 'set'])->name('users.xp-multiplier.set');
    Route::delete('/users/{user}/xp-multiplier', [MemberXpController::class, 'remove'])->name('users.xp-multiplier.remove');

    // API endpoints for admin actions
    Route::post('/cache/clear', [AdminController::class, 'clearCache'])->name('cache.clear');
    Route::post('/scheduler/run', [AdminController::class, 'runScheduler'])->name('scheduler.run');
    Route::post('/optimize', [AdminController::class, 'optimize'])->name('optimize');
    Route::post('/sync-achievements', [AdminController::class, 'syncAchievements'])->name('sync-achievements');

    // Badges management
    Route::get('/badges', [BadgeController::class, 'index'])->name('badges.index');
    Route::post('/badges/import', [BadgeController::class, 'importFromStorage'])->name('badges.import');
    Route::post('/badges/assign', [BadgeController::class, 'assign'])->name('badges.assign');
    Route::post('/badges/revoke', [BadgeController::class, 'revoke'])->name('badges.revoke');

    // Chat room management
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::resource('rooms', ChatRoomController::class);
        Route::get('rooms/{room}/messages', [ChatRoomController::class, 'messages'])->name('rooms.messages');
        Route::delete('rooms/{room}/messages', [ChatRoomController::class, 'clearMessages'])->name('rooms.clearMessages');
        Route::delete('messages/{message}', [ChatRoomController::class, 'deleteMessage'])->name('rooms.deleteMessage');
        Route::post('rooms/{room}/moderators', [ChatRoomController::class, 'addModerator'])->name('rooms.addModerator');
        Route::delete('rooms/{room}/moderators/{user}', [ChatRoomController::class, 'removeModerator'])->name('rooms.removeModerator');
    });

});

// Steam Authentication Routes
// Accept POST from login form (with Turnstile token) for redirect to Steam
Route::post('/auth/steam', [SteamController::class, 'redirectToSteam'])->name('auth.steam');
// Also accept GET for direct linking from profile
Route::get('/auth/steam', [SteamController::class, 'redirectToSteam'])->name('auth.steam.get');
Route::get('/stats', [StatsController::class, 'index'])->name('stats.index');

Route::get('/auth/steam/callback', [SteamController::class, 'handleSteamCallback'])->name('auth.steam.callback');
Route::post('/auth/steam/unlink', [SteamController::class, 'unlinkSteam'])->name('auth.steam.unlink')->middleware('auth');

// Minecraft Authentication Routes
Route::post('/auth/minecraft/unlink', [MinecraftLinkController::class, 'unlinkAccountWeb'])->name('auth.minecraft.unlink')->middleware('auth');

Route::middleware('auth')->group(function () {

    // Appeals
    Route::middleware('auth')->group(function () {
        // Appeals routes
        Route::get('/appeals', [AppealController::class, 'index'])->name('appeals.index');
        Route::get('/appeals/create', [AppealController::class, 'create'])->name('appeals.create');
        Route::post('/appeals', [AppealController::class, 'store'])->name('appeals.store');
        Route::get('/appeals/{appeal}', [AppealController::class, 'show'])->name('appeals.show');
    });

    // Appeals admin
    Route::middleware(['auth', 'role:Admin|Moderator'])->group(function () {
        Route::get('/admin/appeals', [AppealController::class, 'adminIndex'])->name('appeals.admin.index');
        Route::get('/admin/appeals/{appeal}', [AppealController::class, 'show'])->name('appeals.admin.show');
        Route::post('/admin/appeals/{appeal}/status', [AppealController::class, 'updateStatus'])->name('appeals.admin.update-status');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}/go', [NotificationController::class, 'go'])->name('notifications.go');
});

require __DIR__.'/auth.php';

// Username autocomplete for the conversation participant picker
Route::get('/api/users/search', UserSearchController::class)
    ->middleware(['auth', 'throttle:60,1'])
    ->name('api.users.search');

// Global search routes
Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::get('/api/search', [SearchController::class, 'search'])->name('api.search');

// Subscription routes for users
Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
    // Public routes
    Route::get('/plans', [SubscriptionPlanController::class, 'index'])->name('plans');
    Route::get('/plans/{plan:slug}', [SubscriptionPlanController::class, 'show'])->name('show');

    // PayPal IPN and return routes (no middleware needed)
    Route::post('/ipn', [PayPalController::class, 'handleIPN'])->name('ipn');
    Route::get('/success', [PayPalController::class, 'success'])->name('success');
    Route::get('/cancelled', [PayPalController::class, 'cancel'])->name('cancelled');

    // Authenticated routes
    Route::middleware(['auth', 'verified', 'check.banned'])->group(function () {
        Route::get('/my', [UserSubscriptionController::class, 'index'])->name('my');
        Route::get('/plans/{plan:slug}/checkout', [SubscriptionPlanController::class, 'checkout'])->name('checkout');
        Route::post('/plans/{plan:slug}/purchase', [UserSubscriptionController::class, 'purchase'])->name('purchase');
        Route::post('/cancel/{subscription}', [UserSubscriptionController::class, 'cancel'])->name('cancel');
    });
});

// Attachment routes
Route::middleware(['auth', 'verified', 'check.banned'])->prefix('attachments')->name('attachments.')->group(function () {
    Route::post('/upload', [AttachmentController::class, 'upload'])->name('upload');
    Route::get('/{attachment}/download', [AttachmentController::class, 'download'])->name('download');
    Route::delete('/{attachment}', [AttachmentController::class, 'destroy'])->name('delete');
    Route::get('/', [AttachmentController::class, 'index'])->name('index');
});

// Shortened URL redirects (must be one of the last routes to avoid conflicts)
Route::get('/manifest.webmanifest', WebManifestController::class)->name('pwa.manifest');

Route::get('/{keyword}', [UrlRedirectController::class, 'redirect'])
    ->where('keyword', '[a-zA-Z0-9\-_]+')
    ->name('url.redirect');

// Fallback route to ensure 404s render with web middleware (session/auth available)
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
