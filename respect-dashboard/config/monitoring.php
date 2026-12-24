<?php

/*
|--------------------------------------------------------------------------
| System health page
|--------------------------------------------------------------------------
|
| The "System health" page (permission `system.monitor`). `php artisan monitor:sample`, run every minute by the
| scheduler, records the server's usage for the charts and checks that the queue workers and the scheduler are
| alive. Live figures are read straight from the operating system when the page asks for them.
|
*/

$apiImages = rtrim((string) env('API_IMAGES_URL', ''), '/');

return [

    // Name shown for this machine and stored with every sample (one row per server when several share the database).
    'host' => env('MONITOR_HOST', gethostname() ?: 'server'),

    // The API's readiness probe. Defaults to the API that serves the grievance photos (API_IMAGES_URL).
    'api_health_url' => env('MONITOR_API_HEALTH_URL', $apiImages !== '' ? preg_replace('#/images$#', '', $apiImages).'/api/v1/health' : null),

    // How long the per-minute samples are kept.
    'retention_days' => (int) env('MONITOR_RETENTION_DAYS', 30),

    // Error groups not seen for this long are removed.
    'error_retention_days' => (int) env('MONITOR_ERROR_RETENTION_DAYS', 90),

    // The disk whose space is reported (the one the application and its uploads live on).
    'disk_path' => env('MONITOR_DISK_PATH', base_path()),

    // Amber at the first value, red at the second (percent; load is per CPU thread).
    'thresholds' => [
        'cpu' => [75, 90],
        'memory' => [80, 92],
        'disk' => [85, 95],
        'load' => [1.0, 1.5],
    ],

    // A queue whose check job has waited this long without a worker taking it is reported as stopped.
    'worker_stale_minutes' => 3,

    // The queues the dashboard's workers serve (docs/QUEUE-WORKERS.md).
    'queues' => [
        'push' => [
            'label' => 'Push queue',
            'purpose' => 'Push notifications to the app',
            'connection' => env('QUEUE_CONNECTION', 'database'),
            'queue' => 'push',
        ],
        'files' => [
            'label' => 'Excel queue',
            'purpose' => 'Excel downloads and uploads',
            'connection' => env('TASKS_QUEUE_CONNECTION', 'files'),
            'queue' => env('TASKS_QUEUE', 'files'),
        ],
    ],

];
