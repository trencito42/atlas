<?php

namespace App\Providers;

use App\Models\Conversation;
use App\Models\Forum;
use App\Models\Post;
use App\Models\StatusUpdate;
use App\Models\StatusUpdateReply;
use App\Models\Topic;
use App\Models\User;
use App\Policies\ConversationPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Conversation::class => ConversationPolicy::class,
    ];

    public function boot(): void
    {
        // Generic group permission gate
        Gate::define('group-permission', function (User $user, string $permission) {
            return $user->hasGroupPermission($permission);
        });

        // Forum access gates
        Gate::define('access-forum', function (User $user, Forum $forum) {
            return $user->hasGroupPermission('access_category_*')
                || $user->hasGroupPermission('access_category_'.$forum->id);
        });

        Gate::define('moderate-forum', function (User $user, Forum $forum) {
            return $user->hasGroupPermission('moderate_category_*')
                || $user->hasGroupPermission('moderate_category_'.$forum->id);
        });

        // Topic/Post creation
        Gate::define('create-topic', fn (User $u, Forum $f) => $u->hasGroupPermission('create_topics') && Gate::forUser($u)->allows('access-forum', $f));
        Gate::define('create-post', fn (User $u, Topic $t) => $u->hasGroupPermission('create_posts') && Gate::forUser($u)->allows('access-forum', $t->forum));

        // Moderator tools
        Gate::define('lock-topic', fn (User $u, Topic $t) => $u->hasGroupPermission('lock_topics') || Gate::forUser($u)->allows('moderate-forum', $t->forum));
        Gate::define('move-posts', fn (User $u, Topic $t) => $u->hasGroupPermission('move_posts') || Gate::forUser($u)->allows('moderate-forum', $t->forum));
        Gate::define('delete-post', fn (User $u, Post $p) => $u->hasGroupPermission('delete_posts') || Gate::forUser($u)->allows('moderate-forum', $p->topic->forum));
        Gate::define('edit-post', fn (User $u, Post $p) => $u->hasGroupPermission('edit_posts') || ($u->id === $p->user_id));

        // Status updates delete permissions
        Gate::define('delete-status-update', function (User $u, StatusUpdate $s) {
            if ($s->user_id === $u->id) {
                return $u->hasGroupPermission('delete_own_status_updates');
            }

            return $u->hasGroupPermission('delete_status_updates');
        });
        Gate::define('delete-status-reply', function (User $u, StatusUpdateReply $r) {
            if ($r->user_id === $u->id) {
                return $u->hasGroupPermission('delete_own_status_update_replies');
            }

            return $u->hasGroupPermission('delete_status_update_replies');
        });

        // Chat moderation
        // Chat access
        Gate::define('view-chat', fn (User $u) => $u->hasGroupPermission('view_chat'));
        Gate::define('send-chat', fn (User $u) => $u->hasGroupPermission('send_chat'));
        Gate::define('moderate-chat', fn (User $u) => $u->hasGroupPermission('moderate_chat'));
        Gate::define('create-chat-room', fn (User $u) => $u->hasGroupPermission('create_chat_rooms') || $u->hasGroupPermission('moderate_chat'));

        // Draft system
        Gate::define('manage-drafts', fn (User $u) => $u->hasGroupPermission('create_drafts') || $u->hasGroupPermission('create_topics'));
    }
}
