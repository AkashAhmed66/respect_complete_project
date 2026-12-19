<?php

namespace App\Http\Controllers\People;

use App\Exports\UsersExport;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use App\Services\Tasks\TaskLauncher;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A factory's employees (they sign in to the mobile app, not the dashboard). New accounts get
 * the Employee role, or another app-only role the signed-in user may give (Role::assignableBy()).
 */
class EmployeeController extends Controller
{
    use ManagesFactoryMembers;

    public function __construct(
        private readonly FactoryContext $context,
        private readonly TaskLauncher $tasks,
    ) {}

    public function page(): View
    {
        $factoryId = $this->context->id();

        return view('content.factory_employee.factory-employee-management', [
            'totalUser' => User::query()->factoryMembers()->where('factory_id', $factoryId)->count(),
            'verified' => 0,
            'notVerified' => 0,
            'userDuplicates' => 0,
            'factoryId' => $factoryId,
            'departments' => Department::query()->where('factoryId', $factoryId)->get(),
            'roles' => $this->assignableRoles(dashboard: false),
            'designations' => User::query()->factoryMembers()->where('factory_id', $factoryId)
                ->whereNotNull('designation')->where('designation', '!=', '')
                ->distinct()->orderBy('designation')->pluck('designation'),
            'listedRoles' => Role::query()->whereIn('roleId', User::query()->factoryMembers()
                ->where('factory_id', $factoryId)->select('roleId'))->orderBy('roleId')->get(),
        ]);
    }

    /** DataTables rows of one factory's people. */
    public function index(Request $request, int $factory): JsonResponse
    {
        abort_unless($this->context->canAccess($factory), 403);

        return DataTable::of($this->filtered($request, $factory)->with('role'))
            ->sortable(['sl' => 'id', 'name', 'email', 'phone', 'designation', 'companyId', 'department', 'section', 'gender'])
            ->searchable(['name', 'email', 'phone', 'companyId', 'designation', 'department'])
            ->defaultOrder('roleId', 'asc')
            ->transform(fn (User $user) => $user->only([
                'id', 'name', 'phone', 'email', 'designation', 'companyId', 'department', 'section', 'gender', 'email_verified_at',
            ]) + ['role' => $user->roleId, 'role_name' => $user->role?->name, 'fake_id' => $user->id])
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
            'designation' => ['nullable', 'string', 'max:100'],
            'companyId' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'section' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:10'],
            'role' => ['nullable', 'integer', Rule::in($this->assignableRoles(dashboard: false)->pluck('roleId'))],
        ], $this->duplicateEmailMessage());

        $roleId = $this->roleToSave($existing, $input['role'] ?? null, Role::EMPLOYEE);

        $user = $existing ?? $this->newMember(Role::EMPLOYEE, $factoryModel);
        if ($roleId !== null) {
            $user->roleId = $roleId;
        }
        $user->fill([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['userContact'] ?? null,
            'designation' => $input['designation'] ?? null,
            'companyId' => $input['companyId'] ?? null,
            'department' => $input['department'] ?? null,
            'section' => $input['section'] ?? null,
            'gender' => $input['gender'] ?? null,
        ])->save();

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    /** Set an employee's password (the employee change-password form). */
    public function changePassword(Request $request): RedirectResponse|JsonResponse
    {
        $input = $request->validate([
            'id' => ['required', 'integer'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
        ]);

        $user = $this->findMember($input['id']);
        $user->password = $input['password'];
        $user->save();

        return $request->expectsJson()
            ? response()->json(['message' => 'Password changed.'])
            : redirect()->back()->with('success', 'Password Changed Successfully');
    }

    /**
     * Create employees of the current factory from an Excel/CSV file (all rows or none). The file is only checked
     * for being a spreadsheet here; a queue worker reads it, checks every row and saves them, and the progress panel
     * shows how far it is (EmployeeImporter).
     */
    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $file = $this->uploadedSheet($request);
        if (! $file instanceof UploadedFile) {
            return $file;
        }

        $factory = $this->context->factory();
        if ($factory === null) {
            return $this->tasks->refuse($request, 'Choose a factory first: employees are imported into the factory you are working in.', 'import_error');
        }

        return $this->tasks->import($request, 'employees.import', 'Import employees into '.$factory->name, $file, $factory->id);
    }

    /** Delete the current factory's employees listed (by email) in an Excel/CSV file, in the background. */
    public function deleteFromFile(Request $request): JsonResponse|RedirectResponse
    {
        $file = $this->uploadedSheet($request);
        if (! $file instanceof UploadedFile) {
            return $file;
        }

        $factory = $this->context->factory();
        if ($factory === null) {
            return $this->tasks->refuse($request, 'Choose a factory first: employees are deleted from the factory you are working in.', 'import_error');
        }

        return $this->tasks->import($request, 'employees.delete', 'Delete employees of '.$factory->name, $file, $factory->id);
    }

    /** Every person on the current factory's employee list, as a spreadsheet built in the background. */
    public function export(Request $request): JsonResponse|RedirectResponse
    {
        $factory = $this->context->factory();
        if ($factory === null) {
            return $this->tasks->refuse($request, 'Choose a factory first: the employee list belongs to one factory.');
        }

        $name = 'employees-'.(Str::slug($factory->name) ?: $factory->id).'-'.now()->format('Y-m-d').'.xlsx';

        return $this->tasks->export(
            $request, 'employees.export', 'Employees of '.$factory->name, $name,
            UsersExport::class, ['factory_id' => $factory->id], UsersExport::countFor($factory),
        );
    }

    /** The uploaded spreadsheet, or the response that refuses it. */
    private function uploadedSheet(Request $request): UploadedFile|JsonResponse|RedirectResponse
    {
        $check = Validator::make($request->all(), [
            'excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:'.config('tasks.import.max_kb')],
        ], [
            'excel.required' => 'Please choose a file to upload.',
            'excel.file' => 'The upload failed. Please try again.',
            'excel.mimes' => 'Invalid file type. Please upload an Excel (.xlsx, .xls) or CSV file.',
            'excel.max' => 'The file is too large (maximum '.round(config('tasks.import.max_kb') / 1024).' MB).',
        ]);

        return $check->fails()
            ? $this->tasks->refuse($request, $check->errors()->first('excel'), 'import_error')
            : $request->file('excel');
    }

    /**
     * One factory's people narrowed by the list's filter bar. Text filters match anywhere in the
     * value; department, designation, gender and role must match exactly.
     */
    private function filtered(Request $request, int $factory): Builder
    {
        $filters = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'company_id' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:500'],
            'designation' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:10'],
            'role' => ['nullable', 'integer'],
        ]);
        $contains = fn (string $value) => '%'.addcslashes($value, '%_\\').'%';

        return User::query()->factoryMembers()->where('factory_id', $factory)
            ->when($filters['name'] ?? null, fn (Builder $q, $v) => $q->where('name', 'like', $contains($v)))
            ->when($filters['company_id'] ?? null, fn (Builder $q, $v) => $q->where('companyId', 'like', $contains($v)))
            ->when($filters['phone'] ?? null, fn (Builder $q, $v) => $q->where('phone', 'like', $contains($v)))
            ->when($filters['email'] ?? null, fn (Builder $q, $v) => $q->where('email', 'like', $contains($v)))
            ->when($filters['department'] ?? null, fn (Builder $q, $v) => $q->where('department', $v))
            ->when($filters['designation'] ?? null, fn (Builder $q, $v) => $q->where('designation', $v))
            ->when($filters['gender'] ?? null, fn (Builder $q, $v) => $q->where('gender', $v))
            ->when($filters['role'] ?? null, fn (Builder $q, $v) => $q->where('roleId', $v));
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        $path = public_path('samples/employees-sample.xlsx');
        abort_unless(is_file($path), 404, 'File not found');

        return response()->download($path);
    }
}
