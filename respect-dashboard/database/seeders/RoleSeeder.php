<?php

namespace Database\Seeders;

use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** The four built-in roles and their default permissions. */
class RoleSeeder extends Seeder
{
    public function run(PermissionSynchronizer $synchronizer): void
    {
        foreach (config('permissions.system_roles') as $roleId => $role) {
            DB::table('roles')->updateOrInsert(['roleId' => $roleId], ['roleName' => $role['name']]);
        }

        $synchronizer->sync();
    }
}
