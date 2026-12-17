<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\Media\ImageStore;
use App\Services\Notifications\NotificationBadges;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Content a factory publishes to its workers (notices, tips, trainings,
 * quizzes, satisfaction surveys). Every module works the same way:
 *
 *   GET    {module}-management     the page
 *   GET    {module}-list           DataTables rows of the current factory
 *   POST   {module}-list           create (id = -1) or update (id = n)
 *   GET    {module}-list/{id}/edit the row, to fill the edit form
 *   DELETE {module}-list/{id}
 *
 * Records always belong to the current factory context; the platform view
 * (factory 0) sees all of them and publishes to every factory. Publishing
 * (and editing) stamps `date` with "now" in the factory's timezone, which is
 * when the mobile app shows it. New content is pushed to its audience and
 * raises their unread badge; deleting it lowers the badge again.
 */
abstract class ContentController extends Controller
{
    public function __construct(
        protected readonly FactoryContext $context,
        protected readonly ImageStore $images,
        protected readonly FirebaseService $push,
        protected readonly NotificationBadges $badges,
    ) {}

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function view(): string;

    /** Validation rules for create/update (`id` and `image` are added). */
    abstract protected function rules(): array;

    /** Copy the validated input onto the record. */
    abstract protected function fill(Model $item, array $input): void;

    /** One DataTables row. */
    abstract protected function row(Model $item): array;

    /** Figures shown on the page, besides `departments` and `total_user`. */
    abstract protected function pageData(): array;

    /** Screen the mobile app opens from the push notification, or null for no push. */
    abstract protected function pushScreen(): ?string;

    /** Unread-badge counter raised for the audience (see NotificationBadges). */
    abstract protected function badgeCounter(): string;

    /** @return array<int|string, string> */
    protected function sortable(): array
    {
        return ['sl' => 'id', 'title', 'date', 'author', 'departments'];
    }

    /** @return array<int, string> */
    protected function searchable(): array
    {
        return ['id', 'title', 'date', 'author', 'departments'];
    }

    /** Picture used when none is uploaded, or null when the module has no picture. */
    protected function defaultImage(): ?string
    {
        return null;
    }

    protected function created(Model $item): void {}

    protected function deleting(Model $item): void {}

    public function page(): View
    {
        return view($this->view(), $this->pageData() + [
            'departments' => Department::query()->where('factoryId', $this->context->id())->get(),
            'total_user' => $this->factoryMemberCount(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        return DataTable::of($this->query())
            ->sortable($this->sortable())
            ->searchable($this->searchable())
            ->transform(fn (Model $item) => $this->row($item))
            ->respond($request);
    }

    public function store(Request $request): JsonResponse
    {
        $rules = $this->rules() + ['id' => ['required', 'integer']];
        if ($this->defaultImage() !== null) {
            $rules['image'] = ImageStore::RULES;
        }
        $input = $request->validate($rules);

        $isNew = (int) $input['id'] === -1;
        $item = $isNew ? $this->newItem() : $this->find($input['id']);

        $this->fill($item, $input);
        $item->date = $this->context->now();
        if ($this->defaultImage() !== null) {
            $item->imageUrl = $this->images->storeOr($request->file('image'), $item->imageUrl ?: $this->defaultImage());
        }

        DB::transaction(function () use ($item, $isNew) {
            $item->save();
            if ($isNew) {
                $this->created($item);
                $this->badges->published($this->badgeCounter(), $item->factory_id, $item->departments);
            }
        });

        if ($isNew && ($screen = $this->pushScreen())) {
            $this->push->pushNotification($screen, $item);
        }

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->find($id));
    }

    public function destroy(int $id): Response
    {
        $item = $this->find($id);

        DB::transaction(function () use ($item) {
            $this->deleting($item);
            $item->delete();
            $this->badges->withdrawn($this->badgeCounter(), $item->factory_id, $item->departments);
        });

        return response()->noContent();
    }

    protected function query(): Builder
    {
        return $this->context->scope($this->model()::query());
    }

    protected function find(int|string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    protected function newItem(): Model
    {
        $class = $this->model();
        $item = new $class;
        $item->factory_id = $this->context->id();

        return $item;
    }

    protected function factoryMemberCount(): int
    {
        return User::query()->factoryMembers()->where('factory_id', $this->context->id())->count();
    }

    /** Latest item published in the current factory (for the "seen by" figures). */
    protected function latestInFactory(): ?Model
    {
        return $this->model()::query()->where('factory_id', $this->context->id())->latest()->first();
    }

    protected function countInFactory(): int
    {
        return $this->model()::query()->where('factory_id', $this->context->id())->count();
    }
}
