<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * People of any accessible factory: the platform-wide user list, and the
 * edit / delete actions shared by the admin and employee screens.
 */
class UserController extends Controller
{
    use ManagesFactoryMembers;

    public function __construct(private readonly FactoryContext $context) {}

    /** Platform-wide user list. */
    public function page(): View
    {
        $members = fn () => User::query()->factoryMembers();

        return view('content.laravel-example.user-management', [
            'totalUser' => $members()->count(),
            'verified' => $members()->whereNotNull('email_verified_at')->count(),
            'notVerified' => $members()->whereNull('email_verified_at')->count(),
            'userDuplicates' => 0,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        return DataTable::of(User::query()->factoryMembers())
            ->sortable(['sl' => 'id', 'fake_id' => 'id', 'name', 'email', 'email_verified_at'])
            ->searchable(['name', 'email'])
            ->defaultOrder('roleId', 'asc')
            ->transform(fn (User $user) => $user->only(['id', 'name', 'email', 'email_verified_at']) + ['fake_id' => $user->id])
            ->respond($request);
    }

    /** Edit a person from the platform user list (name, email, phone). */
    public function store(Request $request): JsonResponse
    {
        $user = $this->findMember($request->input('id'));

        $input = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'userContact' => ['nullable', 'string', 'max:15'],
        ], $this->duplicateEmailMessage());

        $user->fill(['name' => $input['name'], 'email' => $input['email'], 'phone' => $input['userContact'] ?? $user->phone])->save();

        return response()->json('Updated');
    }

    /** Edit-form data for a person of an accessible factory. */
    public function edit(int $id): JsonResponse
    {
        return response()->json($this->findMember($id));
    }

    public function destroy(int $id): Response
    {
        $this->findMember($id)->delete();

        return response()->noContent();
    }
}
