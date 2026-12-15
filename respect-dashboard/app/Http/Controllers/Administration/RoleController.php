<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\SaveRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Roles and the permissions they grant. Built-in roles (ids shared with the
 * mobile API) can be edited but not deleted; the Super Admin role always has
 * every permission. Custom roles can be deleted once nobody holds them.
 */
class RoleController extends Controller
{
    public function index(): View
    {
        return view('content.roles.index', [
            'roles' => Role::query()->withCount(['users', 'permissions'])->orderBy('roleId')->get(),
            'permissionTotal' => Permission::query()->count(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Role);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $role = DB::transaction(function () use ($request) {
            $role = new Role;
            $role->roleId = Role::nextId();
            $role->roleName = $request->validated('name');
            $role->slug = $this->uniqueSlug($request->validated('name'));
            $role->description = $request->validated('description');
            $role->is_system = false;
            $role->save();

            $this->syncPermissions($role, $request->validated('permissions', []));

            return $role;
        });

        return redirect()->route('roles.index')->with('success', "Role \"{$role->name}\" created.");
    }

    public function edit(Role $role): View
    {
        return $this->form($role);
    }

    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->isLocked(), 403, 'This role always has every permission.');

        DB::transaction(function () use ($request, $role) {
            $role->roleName = $request->validated('name');
            $role->description = $request->validated('description');
            $role->save();

            $this->syncPermissions($role, $request->validated('permissions', []));
        });

        return redirect()->route('roles.index')->with('success', "Role \"{$role->name}\" saved.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->with('error', 'Built-in roles cannot be deleted.');
        }
        if ($role->users()->exists()) {
            return back()->with('error', "\"{$role->name}\" is still given to {$role->users()->count()} account(s). Move them to another role first.");
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', "Role \"{$role->name}\" deleted.");
    }

    private function form(Role $role): View
    {
        return view('content.roles.form', [
            'role' => $role,
            'groups' => Permission::query()->orderBy('id')->get()->groupBy('group'),
            'granted' => $role->exists ? $role->permissionNames() : old('permissions', []),
        ]);
    }

    /** @param array<int, string> $names */
    private function syncPermissions(Role $role, array $names): void
    {
        $role->permissions()->sync(Permission::query()->whereIn('name', $names)->pluck('id'));
        $role->forgetPermissionCache();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        for ($i = 2; Role::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
