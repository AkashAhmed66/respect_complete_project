<?php

namespace App\Http\Controllers\People;

use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Shared by the employee, factory admin and platform user screens: a person
 * can only be read or changed when they belong to a factory the signed-in
 * user can access (or the current factory, when none is given).
 *
 * @property-read \App\Support\Tenancy\FactoryContext $context
 */
trait ManagesFactoryMembers
{
    protected function findMember(int|string|null $id, ?int $factoryId = null): User
    {
        $user = User::query()->factoryMembers()->findOrFail($id);

        abort_unless($this->context->canAccess($user->factory_id), 404);
        abort_if($factoryId !== null && (int) $user->factory_id !== $factoryId, 404);

        return $user;
    }

    protected function newMember(int $roleId, Factory $factory): User
    {
        $user = new User;
        $user->roleId = $roleId;
        $user->factory_id = $factory->id;
        $user->factory_name = $factory->name;
        $user->password = User::DEFAULT_PASSWORD;

        return $user;
    }

    /**
     * Roles the signed-in user may pick on the form: dashboard roles for admins,
     * app-only roles for employees (see Role::assignableBy()).
     *
     * @return Collection<int, Role>
     */
    protected function assignableRoles(bool $dashboard): Collection
    {
        return Role::assignableBy(request()->user(), $dashboard);
    }

    /**
     * The role to store, or null to keep the current one. `$picked` has already been
     * checked against assignableRoles(); a new account without a pick gets `$default`.
     * Nobody changes their own role, nor the role of someone whose current role they
     * could not give themselves.
     */
    protected function roleToSave(?User $existing, ?int $picked, int $default): ?int
    {
        $actor = request()->user();

        if ($existing === null) {
            $roleId = $picked ?? $default;
            if (! Role::query()->find($roleId)?->isAssignableBy($actor)) {
                throw ValidationException::withMessages(['role' => 'You cannot give this role.']);
            }

            return $roleId;
        }

        if ($picked === null || $picked === (int) $existing->roleId) {
            return null;
        }
        if ($existing->is($actor)) {
            throw ValidationException::withMessages(['role' => 'You cannot change your own role.']);
        }
        if (! $existing->role?->isAssignableBy($actor)) {
            throw ValidationException::withMessages(['role' => 'You cannot change the role of this person.']);
        }

        return $picked;
    }

    /** @return array<string, string> */
    protected function duplicateEmailMessage(): array
    {
        return ['email.unique' => 'already exits'];
    }
}
