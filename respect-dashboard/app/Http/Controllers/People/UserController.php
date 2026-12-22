<?php

namespace App\Http\Controllers\People;

use App\Exports\PlatformUsersExport;
use App\Http\Controllers\Concerns\DeletesInBulk;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Tasks\TaskLauncher;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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
    use DeletesInBulk, ManagesFactoryMembers;

    public function __construct(
        private readonly FactoryContext $context,
        private readonly TaskLauncher $tasks,
    ) {}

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

    /** The platform user list (with its search) as an Excel file, built in the background. */
    public function export(Request $request): JsonResponse|RedirectResponse
    {
        $query = User::query()->factoryMembers();
        if (($search = trim((string) $request->input('search', ''))) !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'LIKE', $like)->orWhere('email', 'LIKE', $like));
        }
        $max = (int) config('tasks.export.max_rows');
        $ids = $query->orderBy('roleId')->orderByDesc('id')->limit($max + 1)->pluck('id')->all();

        return $this->tasks->export(
            $request, 'users.export', 'Users', 'users-'.now()->format('Y-m-d').'.xlsx',
            PlatformUsersExport::class, ['ids' => array_slice($ids, 0, $max)], count($ids),
        );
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

    /** Nobody deletes their own account by ticking it in a list. */
    protected function protectedFromBulkDelete(Request $request): array
    {
        return [(int) $request->user()->id];
    }
}
