<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CMS Mode
    |--------------------------------------------------------------------------
    | Options:
    | - 'monolithic': Direct HTML rendering via Liquid template engine.
    | - 'headless': Pure API responses for Node.js frontend.
    | - 'hybrid': Allows both web Liquid rendering and /api/v1 headless access.
    */
    'mode' => env('CMS_MODE', 'hybrid'),

    /*
    |--------------------------------------------------------------------------
    | Active Theme
    |--------------------------------------------------------------------------
    */
    'active_theme' => env('CMS_ACTIVE_THEME', 'default'),
    'themes_path' => base_path('themes'),
    'modules_path' => base_path('modules'),

    /*
    |--------------------------------------------------------------------------
    | Headless & ISR Settings
    |--------------------------------------------------------------------------
    */
    'headless' => [
        'frontend_url' => env('CMS_HEADLESS_FRONTEND_URL', 'http://localhost:3000'),
        'webhook_url' => env('CMS_HEADLESS_WEBHOOK_URL', null),
        'webhook_secret' => env('CMS_HEADLESS_WEBHOOK_SECRET', env('APP_KEY')),
        'preview_ttl_minutes' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Security & Sandbox
    |--------------------------------------------------------------------------
    */
    'theme_allowed_extensions' => [
        'liquid', 'html', 'json', 'css', 'js',
        'png', 'jpg', 'jpeg', 'webp', 'svg', 'gif',
        'woff', 'woff2', 'ttf', 'eot', 'ico',
    ],

    'theme_forbidden_extensions' => [
        'php', 'phtml', 'phar', 'sh', 'exe', 'bat', 'cmd',
        'pl', 'py', 'cgi', 'htaccess', 'env', 'config',
    ],
];
