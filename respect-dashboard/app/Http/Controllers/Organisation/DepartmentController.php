<?php

namespace App\Http\Controllers\Organisation;

use App\Http\Controllers\Concerns\DeletesInBulk;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Section;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Departments of a factory (employees, notices etc. are targeted by department name). */
class DepartmentController extends Controller
{
    use DeletesInBulk;

    public function __construct(private readonly FactoryContext $context) {}

    /** Departments of the current factory. */
    public function page(): View
    {
        return $this->pageFor((int) $this->context->id());
    }

    /** Departments of a given factory (from the factory list). */
    public function pageForFactory(int $factory): View
    {
        abort_unless($this->context->canAccess($factory), 403);

        return $this->pageFor($factory);
    }

    /** Every department the current context can see. */
    public function index(Request $request): JsonResponse
    {
        return $this->table($this->context->scope(Department::query(), 'factoryId'), $request);
    }

    /** DataTables rows of one factory. */
    public function show(Request $request, int $factory): JsonResponse
    {
        abort_unless($this->context->canAccess($factory), 403);

        return $this->table(Department::query()->where('factoryId', $factory), $request);
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:500'],
            'factoryId' => [Rule::requiredIf((int) $request->input('id') === -1), 'nullable', 'integer'],
        ]);

        if ((int) $input['id'] !== -1) {
            $department = $this->find($input['id']);
            $department->name = $input['name'];
            $department->save();

            return response()->json('Updated');
        }

        abort_unless($this->context->canAccess($input['factoryId']), 403);

        $exists = Department::query()->where('factoryId', $input['factoryId'])->where('name', $input['name'])->exists();
        if ($exists) {
            return response()->json(['message' => 'already exits'], 422);
        }

        $department = new Department;
        $department->name = $input['name'];
        $department->factoryId = $input['factoryId'];
        $department->save();

        return response()->json('Created');
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->find($id));
    }

    public function destroy(int $id): Response
    {
        $department = $this->find($id);

        DB::transaction(function () use ($department) {
            Section::query()->where('departmentId', $department->id)->delete();
            $department->delete();
        });

        return response()->noContent();
    }

    private function find(int|string $id): Department
    {
        $department = Department::query()->findOrFail($id);
        abort_unless($this->context->canAccess($department->factoryId), 404);

        return $department;
    }

    private function pageFor(int $factoryId): View
    {
        return view('content.department.department-management', [
            'factoryId' => $factoryId,
            'totalUser' => Department::query()->where('factoryId', $factoryId)->count(),
            'verified' => 0,
            'notVerified' => 0,
            'userDuplicates' => 0,
        ]);
    }

    private function table($query, Request $request): JsonResponse
    {
        return DataTable::of($query)
            ->sortable(['sl' => 'id', 'name'])
            ->searchable(['name'])
            ->transform(fn (Department $department) => $department->only(['id', 'name', 'factoryId']))
            ->respond($request);
    }
}
