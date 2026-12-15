<?php

use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Registers `tutorials.manage` (add, rename and delete tutorial videos) so it appears on the Roles page. Syncing is
 * safe to repeat: it adds missing permissions, gives Super Admin everything, and leaves edited roles alone.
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
