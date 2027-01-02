<?php

declare(strict_types=1);

// Fallbacks for values not saved on the plugin's settings page.
return [
    'client_id' => env('XENFORO_CLIENT_ID'),
    'client_secret' => env('XENFORO_CLIENT_SECRET'),
    'redirect' => env('XENFORO_REDIRECT_URI'),
    'base_url' => rtrim((string) env('XENFORO_BASE_URL', ''), '/'),
    'api_key' => env('XENFORO_API_KEY'),
    'api_user' => env('XENFORO_API_USER'),
    'name' => env('XENFORO_NAME'),
    'webhook_secret' => env('XENFORO_WEBHOOK_SECRET'),
    'forum_key' => env('XENFORO_FORUM_KEY'),
    'require_xenforo' => (bool) env('TRACKER_REQUIRE_XENFORO', false),
    'bell_alerts' => (bool) env('XENFORO_BELL_ALERTS', true),
    // Whether event threads get Open/Full/Cancelled/Completed prefixes at all.
    // Null until chosen: then prefix IDs already set up keep working (ForumThreadPrefix::enabled)
    'use_prefixes' => env('XENFORO_USE_PREFIXES') === null ? null : (bool) env('XENFORO_USE_PREFIXES'),
    // Thread prefix ids for event threads; 0 leaves the prefix alone.
    'prefixes' => [
        'open' => (int) env('XENFORO_PREFIX_OPEN', 0),
        'full' => (int) env('XENFORO_PREFIX_FULL', 0),
        'cancelled' => (int) env('XENFORO_PREFIX_CANCELLED', 0),
        'completed' => (int) env('XENFORO_PREFIX_COMPLETED', 0),
    ],
    // OAuth paths, so different XenForo setups can be supported. These default
    // to the standard XenForo 2.3 endpoints.
    'authorize_path' => env('XENFORO_AUTHORIZE_PATH', '/index.php?oauth2/authorize'),
    'token_path' => env('XENFORO_TOKEN_PATH', '/index.php?api/oauth2/token'),
    'me_path' => env('XENFORO_ME_PATH', '/api/me'),
];
