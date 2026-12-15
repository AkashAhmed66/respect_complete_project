<?php

use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Legacy data has factory admins (role 2) sitting on factory 0 with a list
 * of factories: the old code treated them as super admins. They keep that
 * access through an editable "Group Admin" role instead of a hidden rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')->where('roleId', 2)->where('factory_id', 0);
        if (! $users->exists()) {
            return;
        }

        app(PermissionSynchronizer::class)->sync();

        $roleId = ((int) DB::table('roles')->max('roleId')) + 1;
        DB::table('roles')->insert([
            'roleId' => $roleId,
            'roleName' => 'Group Admin',
            'slug' => 'group-admin',
            'description' => 'Manages every factory, like a super admin, without role management.',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissionIds = DB::table('permissions')->where('name', '!=', 'roles.manage')->pluck('id');
        DB::table('permission_role')->insert(
            $permissionIds->map(fn ($id) => ['role_id' => $roleId, 'permission_id' => $id])->all()
        );

        $users->update(['roleId' => $roleId]);
    }

    public function down(): void
    {
        $role = DB::table('roles')->where('slug', 'group-admin')->first();
        if ($role) {
            DB::table('users')->where('roleId', $role->roleId)->update(['roleId' => 2]);
            DB::table('roles')->where('roleId', $role->roleId)->delete();
        }
    }
};
