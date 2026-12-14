<?php

return [
    /*
    | Legacy (pre-v1) routes, kept only so already-installed app versions keep working. They are
    | unauthenticated by design – turn them off (LEGACY_API_ENABLED=false) once old apps are retired.
    */
    'legacy' => [
        'enabled' => (bool) env('LEGACY_API_ENABLED', true),
        'sunset' => env('LEGACY_API_SUNSET', '2027-06-30'),
    ],

    'tokens' => [
        // Sanctum token lifetime comes from config/sanctum.php (SANCTUM_EXPIRATION, minutes).
        'name' => 'respect-mobile',
    ],

    'images' => [
        // Public URL prefix of the folder that holds uploaded images (shared with the dashboard).
        'url' => env('IMAGE_BASE_URL'),
        'disk_path' => env('IMAGE_DISK_PATH'),
    ],

    'uploads' => [
        'max_kb' => 5120,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    'pagination' => [
        'default' => 20,
        'max' => 50,
    ],

    'cache' => [
        // Seconds. Public content pages are cached per (factory, department, page); per-user flags are
        // never cached. The dashboard writes straight to the database, so this is a time-based cache.
        'content_ttl' => (int) env('CONTENT_CACHE_TTL', 60),
        'factory_ttl' => (int) env('FACTORY_CACHE_TTL', 300),
    ],

    'tickets' => [
        'topics' => [
            'ChildLabor', 'ForcedLabor', 'HarassmentAbuse', 'Discrimination', 'WorkingHours',
            'WagesBenefits', 'HealthSafety', 'Food', 'Dormitory', 'Environment', 'Others',
        ],
        'auto_reply' => 'We are in the process of addressing your grievance, thank you.',
    ],

    'badges' => ['notice', 'tips', 'quiz', 'survey', 'ticket', 'training', 'more'],

    // Requests per minute. Tunable per environment without a deploy (e.g. raised for load tests).
    'rate_limits' => [
        'login' => (int) env('RATE_LIMIT_LOGIN', 10),
        'api' => (int) env('RATE_LIMIT_API', 120),
        'uploads' => (int) env('RATE_LIMIT_UPLOADS', 10),
        'legacy' => (int) env('RATE_LIMIT_LEGACY', 240),
    ],

    'idempotency_ttl' => 86400,
];
