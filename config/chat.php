<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Chat System Settings
    |--------------------------------------------------------------------------
    |
    | These settings control various aspects of the chat system.
    |
    */

    // Default message fetch limit
    'message_limit' => 100,

    // Maximum length of chat messages
    'max_message_length' => 500,

    // Chat message rate limiting (messages per minute)
    'rate_limit' => 10,

    // Private Message settings
    'private_messages' => [
        // Default participant limit (can be overridden by group settings)
        'default_participant_limit' => 5,
        
        // Group-specific participant limits
        // Format: 'group_id' => limit
        'participant_limits' => [
            // Examples:
            // 1 => 10, // Admin group can add up to 10 participants
            // 2 => 5,  // Moderator group can add up to 5 participants
            // Default groups will use the default_participant_limit
        ],
    ],
];