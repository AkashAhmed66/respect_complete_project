<?php

namespace App\Http\Requests\Administration;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Role|null $role */
        $role = $this->route('role');

        // The Super Admin role always has every permission and is never edited.
        return (bool) $this->user()?->can('roles.manage') && ! $role?->isLocked();
    }

    public function rules(): array
    {
        /** @var Role|null $role */
        $role = $this->route('role');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'roleName')->ignore($role?->roleId, 'roleId')],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            /** @var Role|null $role */
            $role = $this->route('role');
            $permissions = $this->input('permissions', []);

            // Nobody can take away their own ability to manage roles.
            if ($role !== null && (int) $role->roleId === (int) $this->user()->roleId && ! in_array('roles.manage', $permissions, true)) {
                $validator->errors()->add('permissions', 'You cannot remove "Manage roles" from your own role.');
            }

            if (in_array('factories.access-all', $permissions, true) && in_array('factories.access-assigned', $permissions, true)) {
                $validator->errors()->add('permissions', 'Choose either "Enter any factory" or "Enter assigned factories", not both.');
            }
        }];
    }

    public function messages(): array
    {
        return ['name.unique' => 'A role with this name already exists.'];
    }
}
