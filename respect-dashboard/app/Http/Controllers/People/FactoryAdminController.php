<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admins of a factory. The list shows the factory's people with admins first
 * (as it always has); new accounts get the Factory Admin role, or another
 * role chosen by someone who may manage roles.
 */
class FactoryAdminController extends Controller
{
    use ManagesFactoryMembers;

    public function __construct(private readonly FactoryContext $context) {}

    public function page(int $factory): View
    {
        abort_unless($this->context->canAccess($factory), 403);

        return view('content.factory_admins.factory-admin-management', [
            'totalUser' => User::query()->factoryMembers()->where('factory_id', $factory)->count(),
            'verified' => 0,
            'notVerified' => 0,
            'userDuplicates' => 0,
            'factoryId' => $factory,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function index(Request $request, int $factory): JsonResponse
    {
        abort_unless($this->context->canAccess($factory), 403);

        return DataTable::of(User::query()->with('role')->factoryMembers()->where('factory_id', $factory))
            ->sortable(['sl' => 'id', 'name', 'email', 'phone'])
            ->searchable(['name', 'email', 'phone'])
            ->defaultOrder('roleId', 'asc')
            ->transform(fn (User $user) => $user->only(['id', 'name', 'phone', 'email', 'email_verified_at'])
                + ['role' => $user->roleId, 'role_name' => $user->role?->name, 'fake_id' => $user->id])
            ->respond($request);
    }

    public function store(Request $request, int $factory): JsonResponse
    {
        abort_unless($this->context->canAccess($factory), 403);
        $factoryModel = Factory::query()->findOrFail($factory);

        $isNew = (int) $request->input('id') === -1;
        $existing = $isNew ? null : $this->findMember($request->input('id'), $factory);

        $input = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existing?->id)],
            'userContact' => ['nullable', 'string', 'max:15'],
            'role' => ['nullable', 'integer', Rule::in($this->assignableRoles()->pluck('roleId'))],
        ], $this->duplicateEmailMessage());

        $user = $existing ?? $this->newMember(Role::FACTORY_ADMIN, $factoryModel);
        $user->fill([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['userContact'] ?? null,
        ]);
        if (isset($input['role'])) {
            $user->roleId = $input['role'];
        }
        $user->save();

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    /**
     * Roles that can be given to a factory's admins: dashboard roles bound to
     * one factory. Only offered to users who may manage roles.
     */
    private function assignableRoles()
    {
        if (! request()->user()?->can('roles.manage')) {
            return collect();
        }

        $crossFactory = Role::idsWithAnyPermission(['factories.access-all', 'factories.access-assigned']);

        return Role::query()->dashboardRoles()->whereNotIn('roleId', $crossFactory)->orderBy('roleId')->get();
    }
}
