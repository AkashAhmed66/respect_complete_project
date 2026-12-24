<?php

use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('permissions:sync', function (PermissionSynchronizer $synchronizer) {
    $synchronizer->sync();
    $this->info('Permissions synchronised.');
})->purpose('Write the permission catalogue (config/permissions.php) to the database');

// Finished downloads/uploads and their files are kept for a day (config/tasks.php); this needs the cron entry that
// runs `php artisan schedule:run` every minute (docs/QUEUE-WORKERS.md).
Schedule::command('tasks:prune')->hourly()->withoutOverlapping();

// Phones are subscribed to their Firebase topics (and signed-out ones unsubscribed) within a minute of logging in, changing
// department or logging out. Until then they still get the per-device push, so no notification is missed.
Schedule::command('push:sync-topics')->everyMinute()->withoutOverlapping();

// System health page: a usage sample each minute for its charts, and proof that the scheduler and the queue workers
// are alive (config/monitoring.php).
Schedule::command('monitor:sample')->everyMinute()->withoutOverlapping();
