<?php

namespace App\Http\Controllers\Organisation;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\Session;
use App\Models\User;
use App\Services\Media\ImageStore;
use App\Support\DataTables\DataTable;
use App\Support\Security\DeletionConfirmation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Factories (tenants) on the platform. */
class FactoryController extends Controller
{
    public function __construct(private readonly ImageStore $images) {}

    public function page(): View
    {
        $total = Factory::query()->count();
        $suspended = Factory::query()->where('suspand', 1)->count();

        return view('content.factory.factory-management', [
            'factory_count' => $total,
            'suspended_factory' => $suspended,
            'activated_factory' => $total - $suspended,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        return DataTable::of(Factory::query()->withWorkerCount())
            ->sortable(['name', 'location', 'workers_count', 'time_zone', 'ticketAccess', 'id'])
            ->searchable(['id', 'name', 'location'])
            ->defaultOrder('created_at')
            ->transform(fn (Factory $factory) => $factory->only([
                'id', 'name', 'suspand', 'location', 'workers_count', 'time_zone', 'ticketAccess', 'imageUrl',
            ]))
            ->respond($request);
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:500'],
            'location' => ['required', 'string', 'max:500'],
            'time_zone' => ['required', 'string', Rule::in(timezone_identifiers_list())],
            'ticketAccess' => ['required', Rule::in(['0', '1'])],
            'image' => ImageStore::RULES,
        ]);

        $isNew = (int) $input['id'] === -1;
        $factory = $isNew ? new Factory : Factory::query()->findOrFail($input['id']);

        $factory->name = $input['name'];
        $factory->location = $input['location'];
        $factory->time_zone = $input['time_zone'];
        $factory->ticketAccess = $input['ticketAccess'];
        $factory->imageUrl = $this->images->storeOr($request->file('image'), $factory->imageUrl);
        $factory->save();

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json(Factory::query()->findOrFail($id));
    }

    /** Emails a code to the signed-in user; the delete request must carry it. */
    public function sendDeletionCode(Request $request, DeletionConfirmation $confirmation): JsonResponse
    {
        $input = $request->validate([
            'type' => ['nullable', Rule::in(['factory', 'brand'])],
            'id' => ['required_without:ids', 'integer'],
            'ids' => ['required_without:id', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
        ]);
        $type = $input['type'] ?? 'factory';

        if (isset($input['ids'])) {
            return $this->sendCodeForMany($request, $confirmation, $type, array_values(array_unique($input['ids'])));
        }

        if ($type === 'brand') {
            abort_unless($request->user()->can('brands.manage'), 403);
            User::query()->brands()->findOrFail($input['id']);
        } else {
            Factory::query()->findOrFail($input['id']);
        }

        $confirmation->send($type, (int) $input['id'], $request->user()->email);

        return response()->json(['sent' => true, 'email' => $request->user()->email]);
    }

    /** One code for deleting several rows of the table at once; it names how many, and works only for that selection. */
    private function sendCodeForMany(Request $request, DeletionConfirmation $confirmation, string $type, array $ids): JsonResponse
    {
        if ($type === 'brand') {
            abort_unless($request->user()->can('brands.manage'), 403);
            $found = User::query()->brands()->whereIn('id', $ids)->count();
        } else {
            $found = Factory::query()->whereIn('id', $ids)->count();
        }
        abort_unless($found === count($ids), 404);

        $what = 'deleting '.count($ids).' '.($type === 'brand' ? 'brand accounts' : 'factories');
        $confirmation->send($type, DeletionConfirmation::forMany($ids), $request->user()->email, $what);

        return response()->json(['sent' => true, 'email' => $request->user()->email]);
    }

    /** Deletes the factories ticked in the table; the code mailed for exactly this selection is required. */
    public function destroyMany(Request $request, DeletionConfirmation $confirmation): JsonResponse
    {
        $input = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
            'code' => ['required', 'string'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $input['ids'])));

        if (! $confirmation->verify('factory', DeletionConfirmation::forMany($ids), $input['code'])) {
            return response()->json(['message' => 'The verification code is wrong or has expired.'], 422);
        }

        $deleted = 0;
        foreach (Factory::query()->whereIn('id', $ids)->get() as $factory) {
            DB::transaction(function () use ($factory) {
                $this->removeFromFactoryLists($factory->id);
                $factory->delete();
            });
            $deleted++;
        }

        return response()->json(['deleted' => $deleted, 'skipped' => count($ids) - $deleted, 'failed' => 0]);
    }

    public function destroy(Request $request, int $id, DeletionConfirmation $confirmation): Response|JsonResponse
    {
        $factory = Factory::query()->findOrFail($id);

        if (! $confirmation->verify('factory', $id, $request->input('code'))) {
            return response()->json(['message' => 'The verification code is wrong or has expired.'], 422);
        }

        DB::transaction(function () use ($factory) {
            $this->removeFromFactoryLists($factory->id);
            $factory->delete();
        });

        return response()->noContent();
    }

    public function suspend(int $id): RedirectResponse|JsonResponse
    {
        $factory = Factory::query()->findOrFail($id);
        $factory->suspand = 1;
        $factory->save();

        // Sign everyone of the factory out of the dashboard.
        $members = User::query()->factoryMembers()->where('factory_id', $id)->select('id')->toBase();
        Session::query()->whereIn('user_id', $members)->delete();

        return $this->done('Organization suspended.');
    }

    public function unsuspend(int $id): RedirectResponse|JsonResponse
    {
        $factory = Factory::query()->findOrFail($id);
        $factory->suspand = 0;
        $factory->save();

        return $this->done('Organization reactivated.');
    }

    /** Drops the factory from every account's list of factories (brands, group admins). */
    private function removeFromFactoryLists(int $factoryId): void
    {
        User::query()->whereNotNull('factories')->where('factories', '!=', '')
            ->each(function (User $user) use ($factoryId) {
                $remaining = array_values(array_diff($user->assignedFactoryIds(), [$factoryId]));
                if (count($remaining) !== count($user->assignedFactoryIds())) {
                    $user->forceFill(['factories' => implode(',', $remaining)])->save();
                }
            });
    }

    private function done(string $message): RedirectResponse|JsonResponse
    {
        return request()->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->back()->with('success', $message);
    }
}
