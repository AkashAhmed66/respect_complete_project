<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use App\Support\DataTables\DataTable;
use App\Support\Security\DeletionConfirmation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Brand accounts: buyers who can look at (never change) the factories
 * listed on their account.
 */
class BrandController extends Controller
{
    public function page(): View
    {
        $brands = User::query()->brands()->count();

        return view('content.brand.brand-management', [
            'totalUser' => Factory::query()->count(),
            'verified' => 0,
            'notVerified' => 0,
            'userDuplicates' => 0,
            'factory_count' => $brands,
            'suspended_factory' => 0,
            'activated_factory' => $brands,
            'factories' => Factory::query()->orderBy('name')->get(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        return DataTable::of(User::query()->brands())
            ->sortable(['name', 'email', 'factories'])
            ->searchable(['name', 'email', 'factories'])
            ->transform(fn (User $brand) => $brand->only(['id', 'name', 'email', 'factories']))
            ->respond($request);
    }

    public function store(Request $request): JsonResponse
    {
        $isNew = (int) $request->input('id') === -1;
        $brand = $isNew ? null : $this->find($request->input('id'));

        $input = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($brand?->id)],
            'factories' => ['nullable', 'string', 'max:1000'],
        ], ['email.unique' => 'already exits']);

        if ($brand === null) {
            $brand = new User;
            $brand->roleId = Role::BRAND;
            $brand->password = User::DEFAULT_PASSWORD;
        }

        $brand->name = $input['name'];
        $brand->email = $input['email'];
        $brand->factories = $this->cleanFactoryList($input['factories'] ?? '');
        $brand->save();

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->find($id));
    }

    public function destroy(Request $request, int $id, DeletionConfirmation $confirmation): Response|JsonResponse
    {
        $brand = $this->find($id);

        if (! $confirmation->verify('brand', $id, $request->input('code'))) {
            return response()->json(['message' => 'The verification code is wrong or has expired.'], 422);
        }

        $brand->delete();

        return response()->noContent();
    }

    /** Deletes the brand accounts ticked in the table; the code mailed for exactly this selection is required. */
    public function destroyMany(Request $request, DeletionConfirmation $confirmation): JsonResponse
    {
        $input = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
            'code' => ['required', 'string'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $input['ids'])));

        if (! $confirmation->verify('brand', DeletionConfirmation::forMany($ids), $input['code'])) {
            return response()->json(['message' => 'The verification code is wrong or has expired.'], 422);
        }

        $deleted = User::query()->brands()->whereIn('id', $ids)->get()->each->delete()->count();

        return response()->json(['deleted' => $deleted, 'skipped' => count($ids) - $deleted, 'failed' => 0]);
    }

    private function find(int|string|null $id): User
    {
        return User::query()->brands()->findOrFail($id);
    }

    /** Keeps only ids of existing factories, in the stored "1,2,3" format. */
    private function cleanFactoryList(string $list): string
    {
        $ids = collect(explode(',', $list))->map(fn ($id) => trim($id))->filter(fn ($id) => ctype_digit($id));

        return Factory::query()->whereIn('id', $ids)->pluck('id')->implode(',');
    }
}
