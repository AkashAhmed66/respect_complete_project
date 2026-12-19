<?php

/*
|--------------------------------------------------------------------------
| Background work: Excel downloads and uploads, and push notifications
|--------------------------------------------------------------------------
|
| Nothing heavy runs inside a web request. The request records what was asked for and answers at once; a queue
| worker (see docs/QUEUE-WORKERS.md) does the work, and the page shows its progress.
|
*/

return [

    // Where generated downloads and uploaded files wait for the worker (any disk in config/filesystems.php).
    // It must be a disk the web server AND the queue workers can both read: on one server the default is fine,
    // on several servers use a shared one (s3, NFS).
    'disk' => env('TASKS_DISK', 'local'),

    // Finished tasks, their files and their entries in the progress panel are deleted after this many hours.
    'retention_hours' => (int) env('TASKS_RETENTION_HOURS', 24),

    // A task still "processing" after this many minutes belongs to a worker that died: it is marked failed.
    'stale_after_minutes' => (int) env('TASKS_STALE_AFTER_MINUTES', 120),

    // How many unfinished downloads/uploads one person may have at the same time.
    'max_active_per_user' => (int) env('TASKS_MAX_ACTIVE_PER_USER', 5),

    'files' => [
        // Excel files take minutes and plenty of memory, so they use their own queue connection (config/queue.php)
        // whose retry_after is longer than the job timeout, and their own queue name.
        'connection' => env('TASKS_QUEUE_CONNECTION', 'files'),
        'queue' => env('TASKS_QUEUE', 'files'),
        'timeout' => (int) env('TASKS_TIMEOUT', 1800),   // seconds one file may take
        'memory' => env('TASKS_MEMORY', '1024M'),        // raised for the job when php-cli allows less
    ],

    'export' => [
        // More rows than this are refused with a message that asks for narrower filters (20,000 rows take about
        // 25 seconds and 220 MB; 50,000 about a minute and 550 MB).
        'max_rows' => (int) env('TASKS_EXPORT_MAX_ROWS', 50000),
        // Grievance photos embedded in the workbook. Every photo still has its link; embedding thousands makes the
        // file huge and slow, so only the newest grievances get a picture in the cell.
        'embedded_photos' => (int) env('TASKS_EXPORT_PHOTOS', 300),
    ],

    'import' => [
        'max_rows' => (int) env('TASKS_IMPORT_MAX_ROWS', 50000),
        'max_kb' => (int) env('TASKS_IMPORT_MAX_KB', 10240),
        // Rows saved per insert, and rows checked per pass.
        'batch' => 500,
        // Problems listed back to the person; the rest are only counted.
        'max_reported_errors' => 200,
    ],

    'push' => [
        // null = the default queue connection (QUEUE_CONNECTION).
        'connection' => env('PUSH_QUEUE_CONNECTION'),
        'queue' => env('PUSH_QUEUE', 'push'),
        // Devices per Firebase call and per queued job: the most Firebase accepts in one multicast.
        'chunk' => 500,
    ],

];
