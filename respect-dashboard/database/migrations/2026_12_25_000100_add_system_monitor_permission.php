<?php

use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Registers `system.monitor` (the System health page) so it appears on the Roles page. Super Admin gets it with
 * everything else; other roles only when someone ticks it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionSynchronizer::class)->sync();
        }
    }

    public function down(): void
    {
        // The permission catalogue is the source of truth; nothing to undo.
    }
};
