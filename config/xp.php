<?php

return [
    'per_post' => 5,
    'per_status_update' => 3,
    'per_like_received' => 2,
    'per_like_given' => 1,
    'per_status_like_received' => 2,
    'per_status_like_given' => 1,
    'per_daily_login' => 10,
    // New supporter-related settings
    'status_default_length' => 2000,
    // Maximum length for status replies (will be clamped by user maxStatusLength())
    'status_reply_max' => env('STATUS_REPLY_MAX', 500),
    // XP for receiving a best answer mark on a post
    'best_answer' => env('XP_BEST_ANSWER', 50),
    // Weekend global boost (e.g., 1.25). Set to 1 to disable.
    'weekend_global_xp_multiplier' => 1.00,
];
