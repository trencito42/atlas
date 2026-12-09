<?php
// This file contains comprehensive descriptions for all permissions in the system

return [
    // General Permissions
    'create_topics' => 'User can create new topics in accessible categories',
    'create_posts' => 'User can reply and post in topics',
    'edit_posts' => 'Can edit own posts (or any if also has moderator permissions)',
    'delete_posts' => 'Can delete own posts (or any if also has moderator permissions)',
    'create_polls' => 'User can add polls when creating topics',
    'vote_in_polls' => 'User can vote in topic polls',
    'upload_attachments' => 'User can upload attachments to topics and posts',
    'create_drafts' => 'User can create and save topic drafts',
    'can_mention_users' => 'Can tag/mention other users (@username) in posts and statuses',
    'can_like_own_posts' => 'User can like their own posts',
    'best_answer_own_topics' => 'User can mark best answers in their own topics',
    'best_answer_any_topic' => 'User can mark best answers in any topic',
    'bypass_min_content_length' => 'User can post content shorter than the minimum required length',
    
    // Moderation Permissions
    'reply_in_locked_topics' => 'Can reply in topics that have been locked',
    'move_posts' => 'Moderator tool: Can move posts between topics',
    'lock_topics' => 'Moderator tool: Can lock topics to prevent further replies',
    'pin_topics' => 'Moderator tool: Can pin topics to the top of categories',
    'merge_topics' => 'Moderator tool: Can merge multiple topics together',
    'split_topics' => 'Moderator tool: Can split topics into separate discussions',
    'moderate_category_*' => 'Has all moderation permissions in all categories (or specific ones)',
    'ban_users' => 'Can ban users from the forum',
    'warn_users' => 'Can issue warnings to users',
    'edit_warnings' => 'Can edit or delete warnings issued to users',
    
    // Access Permissions
    'access_category_*' => 'Can view and access all categories (or specific ones)',
    'view_member_list' => 'Can view the forum member directory',
    'search_forums' => 'Can use the forum search functionality',
    'view_online_users' => 'Can see which users are currently online',
    'view_member_profiles' => 'Can view user profile pages',
    'view_user_ips' => 'Can view IP addresses of users (for moderation)',
    'access_admin_panel' => 'Can access the admin control panel',
    'access_mod_panel' => 'Can access the moderator control panel',
    
    // Server Management Permissions
    'access_server_console' => 'Can access server console and execute RCON commands',
    'manage_servers' => 'Can restart, stop, start servers and view detailed logs',
    'view_server_logs' => 'Can view server logs and real-time console output',
    
    // User Profile Permissions
    'upload_avatars' => 'Can upload custom avatar images',
    'upload_covers' => 'Can upload profile cover images',
    'can_edit_membertitle' => 'Can edit their custom Member Title in profile settings',
    'can_edit_signature' => 'Can add and edit profile signature',
    'can_use_html_signature' => 'Can use limited HTML tags in signature',
    'bypass_language_filter' => 'User content bypasses profanity filters',
    
    // Communication Permissions
    'send_private_messages' => 'Can use the private messaging system',
    'create_group_messages' => 'Can create group conversations with multiple users',
    'attach_files_messages' => 'Can attach files to private messages',
    'view_chat' => 'Can view the community chat system',
    'send_chat' => 'Can send messages in community chat',
    'moderate_chat' => 'Can moderate chat (delete messages, timeout users)',
    'create_chat_rooms' => 'Can create new chat rooms',
    'manage_chat_rooms' => 'Can manage existing chat rooms (edit, delete)',
    'can_report_content' => 'Can report inappropriate content to moderators',
    'can_like_chat_messages' => 'Can like messages in the community chat',
    'can_like_own_chat_messages' => 'Can like their own messages in chat',
    'pm_add_participants' => 'Can add new participants to private message conversations',
    'pm_max_participants' => 'Maximum number of participants allowed in a private message conversation',
    
    // Server & Community Permissions
    'add_servers' => 'Can submit game servers to the server list',
    'edit_servers' => 'Can edit submitted server information',
    'vote_servers' => 'Can vote for servers in the server list',
    
    // Content & Media Permissions
    'upload_media' => 'Can upload images and videos to the media gallery',
    'create_albums' => 'Can create media albums',
    'comment_media' => 'Can comment on media uploads',
    'rate_content' => 'Can rate forum content (stars, likes, etc.)',
    'mark_best_answer' => 'Can mark posts as best answers in help topics',
    'follow_users' => 'Can follow other community members',
    'follow_topics' => 'Can follow topics to receive notifications',
    
    // Admin Permissions
    'manage_users' => 'Can manage user accounts (admin)',
    'manage_groups' => 'Can manage user groups and permissions (admin)',
    'manage_forums' => 'Can manage forum categories and structure (admin)',
    'view_site_logs' => 'Can view system and activity logs (admin)',
    'manage_settings' => 'Can change site configuration settings (admin)',
    'manage_addons' => 'Can manage site extensions and addons (admin)',
    'edit_user_profiles' => 'Can edit any user\'s profile information (admin)',
    'impersonate_users' => 'Can log in as other users for support (admin)',
    'bypass_site_ban' => 'User can access the site even when banned (for staff members)',
    
    // Cosmetics & Marketplace Permissions
    'use_marketplace' => 'Can access and purchase from the cosmetics marketplace',
    'use_cosmetics' => 'Can equip and use purchased cosmetics',
    'upload_cosmetics' => 'Can upload custom cosmetic items (admin)',
    'manage_cosmetics' => 'Can manage the cosmetics system (admin)',
    
    // Achievement System Permissions
    'manage_achievements' => 'Can create and manage achievements (admin)',
    'grant_achievements' => 'Can manually grant achievements to users (admin)',
    'view_achievements' => 'Can view the achievements showcase page',
    
    // Status Updates
    'create_status_updates' => 'Can post status updates on their profile',
    'delete_status_updates' => 'Can delete any status updates (admin/mod)',
    'delete_own_status_updates' => 'Can delete their own status updates',
    'delete_status_update_replies' => 'Can delete any status update replies (admin/mod)',
    'delete_own_status_update_replies' => 'Can delete their own status update replies',
    'can_like_status_replies' => 'Can like replies to status updates',
    'can_like_own_status_replies' => 'Can like their own replies to status updates',
];