<?php

use App\Models\Role;
use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * System health gets its own group on the Roles page, split in two:
 *  - system.monitor (moved from "Administration"): open the page;
 *  - system.manage (new): resolve errors, retry or delete failed jobs.
 * Roles that could already open the page keep doing everything they could before, so they get system.manage too.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        app(PermissionSynchronizer::class)->sync();

        $monitor = DB::table('permissions')->where('name', 'system.monitor')->value('id');
        $manage = DB::table('permissions')->where('name', 'system.manage')->value('id');
        if (! $monitor || ! $manage) {
            return;
        }

        $relation = (new Role)->permissions();
        [$table, $roleColumn, $permissionColumn] = [$relation->getTable(), $relation->getForeignPivotKeyName(), $relation->getRelatedPivotKeyName()];
        $roles = DB::table($table)->where($permissionColumn, $monitor)->pluck($roleColumn);
        foreach ($roles as $role) {
            DB::table($table)->insertOrIgnore([$roleColumn => $role, $permissionColumn => $manage]);
        }
    }

    public function down(): void
    {
        // The permission catalogue is the source of truth; nothing to undo.
    }
};
