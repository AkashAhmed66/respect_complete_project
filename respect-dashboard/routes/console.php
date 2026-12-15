<?php

use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Support\Facades\Artisan;

Artisan::command('permissions:sync', function (PermissionSynchronizer $synchronizer) {
    $synchronizer->sync();
    $this->info('Permissions synchronised.');
})->purpose('Write the permission catalogue (config/permissions.php) to the database');
