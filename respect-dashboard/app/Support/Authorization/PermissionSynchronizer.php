<?php

namespace App\Support\Authorization;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * Writes the permission catalogue (config/permissions.php) to the database
 * and keeps the built-in roles consistent:
 *  - new permissions are inserted, renamed labels updated, removed ones deleted;
 *  - built-in roles get their slug/description and, when they have no grants
 *    yet, their default permissions;
 *  - locked roles (`'*'`) always hold every permission.
 * Safe to run any number of times.
 */
class PermissionSynchronizer
{
    public function sync(): void
    {
        DB::transaction(function () {
            $this->syncCatalogue();
            $this->syncSystemRoles();
        });
    }

    /** @return array<string, array{group: string, label: string}> */
    public static function catalogue(): array
    {
        $catalogue = [];
        foreach (config('permissions.groups') as $group => $permissions) {
            foreach ($permissions as $name => $label) {
                $catalogue[$name] = ['group' => $group, 'label' => $label];
            }
        }

        return $catalogue;
    }

    private function syncCatalogue(): void
    {
        $catalogue = self::catalogue();

        foreach ($catalogue as $name => $attributes) {
            Permission::query()->updateOrCreate(['name' => $name], $attributes);
        }

        Permission::query()->whereNotIn('name', array_keys($catalogue))->delete();
    }

    private function syncSystemRoles(): void
    {
        $allIds = Permission::query()->pluck('id', 'name');

        foreach (config('permissions.system_roles') as $roleId => $definition) {
            $role = Role::query()->find($roleId);
            if ($role === null) {
                continue;
            }

            $role->forceFill([
                'slug' => $definition['slug'],
                'description' => $role->description ?? $definition['description'],
                'is_system' => true,
            ])->save();

            if ($definition['permissions'] === '*') {
                $role->permissions()->sync($allIds->values());
            } elseif (! $role->permissions()->exists()) {
                $role->permissions()->sync($allIds->only($definition['permissions'])->values());
            }
        }
    }
}
