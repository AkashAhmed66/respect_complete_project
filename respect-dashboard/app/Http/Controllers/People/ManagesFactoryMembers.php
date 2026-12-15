<?php

namespace App\Http\Controllers\People;

use App\Models\Factory;
use App\Models\User;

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

    /** @return array<string, string> */
    protected function duplicateEmailMessage(): array
    {
        return ['email.unique' => 'already exits'];
    }
}
