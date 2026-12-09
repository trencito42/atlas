<?php

return [
    // Define the permission hierarchy for UI grouping
    'hierarchy' => [
        'forum',
        'category',
        'moderation',
        'user_features',
        'profile',
        'chat',
        'status',
        'social',
        'servers',
        'content',
        'marketplace',
        'admin',
    ],

    'forum' => [
        'create_topics',
        'create_posts',
        'edit_own_posts',
        'delete_own_posts',
        'create_polls',
        'vote_in_polls',
        'upload_attachments',
        'create_drafts',
        'can_like_posts',
        'can_like_own_posts',
        'best_answer_own_topics',
        'bypass_min_content_length',
    ],

    'category' => [
        'access_category_*',
        'moderate_category_*',
    ],
    
    'moderation' => [
        'reply_in_locked_topics',
        'move_posts',
        'delete_posts',
        'edit_posts',
        'lock_topics',
        'pin_topics',
        'merge_topics',
        'split_topics',
        'edit_warnings',
        'ban_users',
        'warn_users',
        'best_answer_any_topic',
    ],

    'user_features' => [
        'send_private_messages',
        'create_group_messages',
        'can_mention_users',
        'can_report_content',
        'view_member_list',
        'search_forums',
        'view_online_users',
        'view_member_profiles',
    ],

    'profile' => [
        'upload_avatars',
        'upload_covers',
        'can_edit_membertitle',
        'can_edit_signature',
        'can_use_html_signature',
        'bypass_language_filter',
    ],

    'chat' => [
        'view_chat',
        'send_chat',
        'moderate_chat',
        'create_chat_rooms',
        'manage_chat_rooms',
        'delete_any_chat',
        'join_private_rooms',
        'can_like_chat_messages',
        'can_like_own_chat_messages',
        'pm_add_participants',
        'pm_max_participants',
    ],
    
    'social' => [
        'follow_users',
        'follow_topics',
    ],

    'status' => [
        'create_status_updates',
        'delete_status_updates',
        'delete_own_status_updates',
        'delete_status_update_replies',
        'delete_own_status_update_replies',
        'can_like_status_replies',
        'can_like_own_status_replies',
    ],

    'servers' => [
        'add_servers',
        'edit_servers',
        'vote_servers',
    ],
    
    'content' => [
        'upload_media',
        'create_albums',
        'comment_media',
        'rate_content',
        'mark_best_answer',
    ],
    
    'marketplace' => [
        'use_marketplace',
        'use_cosmetics',
    ],
    
    'admin' => [
        'access_admin_panel',
        'manage_users',
        'manage_groups',
        'manage_forums',
        'view_site_logs',
        'manage_settings',
        'manage_addons',
        'edit_user_profiles',
        'impersonate_users',
        'view_user_ips',
        'upload_cosmetics',
        'manage_cosmetics',
        'manage_achievements',
        'grant_achievements',
        'assign_roles',
        'assign_groups',
        'manage_users',
        'bypass_site_ban',
    ],
    
    'cosmetic' => [
        'use_cosmetics',
        'gift_cosmetics',
        'create_cosmetics',
        'manage_marketplace',
    ],

    'hierarchy' => [
        'default_priority' => 50,
        'Member' => 10,
        'Moderator' => 50,
        'Administrator' => 100,
    ],
];

