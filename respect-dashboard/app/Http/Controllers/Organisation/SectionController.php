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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Sections inside a department. Access follows the department's factory. */
class SectionController extends Controller
{
    use DeletesInBulk;

    public function __construct(private readonly FactoryContext $context) {}

    public function page(int $department): View
    {
        $this->department($department);

        return view('content.section.section-management', [
            'departmentId' => $department,
            'totalUser' => Section::query()->where('departmentId', $department)->count(),
            'verified' => 0,
            'notVerified' => 0,
            'userDuplicates' => 0,
        ]);
    }

    /** Every section of the departments the current context can see. */
    public function index(Request $request): JsonResponse
    {
        $departments = $this->context->scope(Department::query(), 'factoryId')->select('id')->toBase();

        return $this->table(Section::query()->whereIn('departmentId', $departments), $request);
    }

    /** DataTables rows of one department. */
    public function show(Request $request, int $department): JsonResponse
    {
        $this->department($department);

        return $this->table(Section::query()->where('departmentId', $department), $request);
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'departmentId' => [Rule::requiredIf((int) $request->input('id') === -1), 'nullable', 'integer'],
        ]);

        if ((int) $input['id'] !== -1) {
            $section = $this->find($input['id']);
            $section->name = $input['name'];
            $section->save();

            return response()->json('Updated');
        }

        $this->department($input['departmentId']);

        $exists = Section::query()->where('departmentId', $input['departmentId'])->where('name', $input['name'])->exists();
        if ($exists) {
            return response()->json(['message' => 'already exits'], 422);
        }

        $section = new Section;
        $section->name = $input['name'];
        $section->departmentId = $input['departmentId'];
        $section->save();

        return response()->json('Created');
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->find($id));
    }

    public function destroy(int $id): Response
    {
        $this->find($id)->delete();

        return response()->noContent();
    }

    private function department(int|string $id): Department
    {
        $department = Department::query()->findOrFail($id);
        abort_unless($this->context->canAccess($department->factoryId), 403);

        return $department;
    }

    private function find(int|string $id): Section
    {
        $section = Section::query()->findOrFail($id);
        $factoryId = Department::query()->whereKey($section->departmentId)->value('factoryId');
        abort_unless($this->context->canAccess($factoryId), 404);

        return $section;
    }

    private function table($query, Request $request): JsonResponse
    {
        return DataTable::of($query)
            ->sortable(['sl' => 'id', 'id', 'name'])
            ->searchable(['name'])
            ->transform(fn (Section $section) => $section->only(['id', 'name', 'departmentId']))
            ->respond($request);
    }
}
