<?php

namespace App\Http\Controllers\People;

use App\Exports\UsersExport;
use App\Http\Controllers\Controller;
use App\Imports\DeleteUser;
use App\Imports\UsersImport;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\HeadingRowImport;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * A factory's employees (they sign in to the mobile app, not the dashboard). New accounts get
 * the Employee role, or another app-only role the signed-in user may give (Role::assignableBy()).
 */
class EmployeeController extends Controller
{
    use ManagesFactoryMembers;

    public function __construct(private readonly FactoryContext $context) {}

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
        ]);
    }

    /** DataTables rows of one factory's people. */
    public function index(Request $request, int $factory): JsonResponse
    {
        abort_unless($this->context->canAccess($factory), 403);

        return DataTable::of(User::query()->with('role')->factoryMembers()->where('factory_id', $factory))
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

    /** Create employees of the current factory from an Excel/CSV file (all rows or none). */
    public function import(Request $request): RedirectResponse
    {
        $fileCheck = Validator::make($request->all(), [
            'excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'excel.required' => 'Please choose a file to upload.',
            'excel.file' => 'The upload failed. Please try again.',
            'excel.mimes' => 'Invalid file type. Please upload an Excel (.xlsx, .xls) or CSV file.',
            'excel.max' => 'The file is too large (maximum 10 MB).',
        ]);
        if ($fileCheck->fails()) {
            return redirect()->back()->with('import_error', $fileCheck->errors()->first('excel'));
        }

        $factory = $this->context->factory();
        if ($factory === null) {
            return redirect()->back()->with('import_error', 'Choose a factory first: employees are imported into the factory you are working in.');
        }

        $file = $request->file('excel');
        $log = ['user_id' => $request->user()->id, 'file_name' => $file->getClientOriginalName()];

        try {
            $headings = $this->readingExcel(fn () => (new HeadingRowImport)->toArray($file))[0][0] ?? [];
            $missing = array_diff(['name', 'email', 'phone'], $headings);
            if ($missing) {
                return redirect()->back()->with('import_error',
                    'Invalid file format: missing column(s) '.implode(', ', $missing).'. Please use the sample file.');
            }

            Log::info('User import started.', $log);
            DB::transaction(fn () => $this->readingExcel(fn () => Excel::import(new UsersImport($factory), $file)));
            Log::info('User import completed successfully.', $log);

            return redirect()->back()->with('success', 'Users Imported Successfully');
        } catch (ExcelValidationException $e) {
            $importErrors = $this->groupImportFailures($e);
            Log::error('User import failed due to row validation errors.', $log + ['errors' => $importErrors]);

            return redirect()->back()->with([
                'import_error' => 'Import failed. No rows were imported. Please fix the following and upload again:',
                'import_errors' => $importErrors,
            ]);
        } catch (Throwable $e) {
            Log::error('User import failed.', $log + ['message' => $e->getMessage(), 'exception' => $e::class]);

            return redirect()->back()->with([
                'import_error' => 'Import failed. No rows were imported. The file could not be read or contains invalid data.',
            ]);
        }
    }

    /** Delete the current factory's employees listed (by email) in an Excel/CSV file. */
    public function deleteFromFile(Request $request): RedirectResponse
    {
        $request->validate(['excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']]);

        $this->readingExcel(fn () => Excel::import(new DeleteUser((int) $this->context->id()), $request->file('excel')));

        return redirect()->back()->with('success', 'Users Deleted Successfully');
    }

    public function export(): BinaryFileResponse
    {
        return Excel::download(new UsersExport((int) $this->context->id()), 'users.xlsx');
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        $path = public_path('samples/employees-sample.xlsx');
        abort_unless(is_file($path), 404, 'File not found');

        return response()->download($path);
    }

    /** @return array<int, array{row: int, data: string, errors: array<int, string>}> */
    private function groupImportFailures(ExcelValidationException $e): array
    {
        $grouped = [];
        foreach ($e->failures() as $failure) {
            $row = $failure->row();
            $grouped[$row] ??= [
                'row' => $row,
                'data' => collect($failure->values())
                    ->map(function ($value, $key) {
                        $value = is_array($value) ? implode(', ', $value) : $value;

                        return $key.': '.(($value === null || $value === '') ? '—' : $value);
                    })
                    ->implode(' | '),
                'errors' => [],
            ];
            array_push($grouped[$row]['errors'], ...$failure->errors());
        }
        ksort($grouped);

        return array_values($grouped);
    }

    /**
     * PhpSpreadsheet calls file_exists() on paths inside the zip; under
     * open_basedir (production) that warns, and Laravel would turn the warning
     * into an exception although the read is correct. Ignore just that warning.
     */
    private function readingExcel(callable $read): mixed
    {
        $previous = set_error_handler(function ($level, $message, ...$rest) use (&$previous) {
            if (str_contains($message, 'open_basedir restriction in effect')) {
                return true;
            }

            return $previous ? $previous($level, $message, ...$rest) : false;
        });

        try {
            return $read();
        } finally {
            restore_error_handler();
        }
    }
}
