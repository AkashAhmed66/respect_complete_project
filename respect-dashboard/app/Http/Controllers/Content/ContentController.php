<?php

namespace App\Http\Controllers\Content;

use App\Exports\ContentExport;
use App\Http\Controllers\Concerns\DeletesInBulk;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\Media\ImageStore;
use App\Services\Notifications\NotificationBadges;
use App\Services\Tasks\TaskLauncher;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use App\Support\Text\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
 *
 * Every list can be narrowed by the page's filter bar (author, department, publish date, plus a category for
 * tips and a status for quizzes and surveys) and downloaded as Excel with the same filters (export()).
 *
 * Quizzes and satisfaction surveys (startsAsDraft()) are different: they are saved as drafts, which
 * workers cannot see, and nothing is pushed until the admin publishes them with publish() once their
 * questions are in.
 */
abstract class ContentController extends Controller
{
    use DeletesInBulk;

    public function __construct(
        protected readonly FactoryContext $context,
        protected readonly ImageStore $images,
        protected readonly FirebaseService $push,
        protected readonly NotificationBadges $badges,
        protected readonly TaskLauncher $tasks,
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

    /** Does new content of this kind wait as a draft until it is published (quizzes, surveys)? */
    protected function startsAsDraft(): bool
    {
        return false;
    }

    /** How many questions the item has; a draft needs at least one before it can go live. */
    protected function questionCount(Model $item): int
    {
        return 1;
    }

    /** draft, live or ended (past its end date): the status column of quizzes and surveys. */
    protected function statusOf(Model $item): string
    {
        if ($this->isDraft($item)) {
            return 'draft';
        }
        $ended = $item->endDate && Carbon::parse($item->endDate)->lt(Carbon::parse($this->context->now()));

        return $ended ? 'ended' : 'live';
    }

    protected function isDraft(Model $item): bool
    {
        return (bool) ($item->draft ?? false);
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
        return DataTable::of($this->filtered($request))
            ->sortable($this->sortable())
            ->searchable($this->searchable())
            ->transform(fn (Model $item) => $this->row($item))
            ->respond($request);
    }

    public function store(Request $request): JsonResponse
    {
        // The description arrives from the editor as formatted text: keep the safe HTML, and check the readable text.
        $html = null;
        if (array_key_exists('description', $this->rules())) {
            $html = RichText::clean($request->input('description'));
            abort_if(strlen($html) > RichText::MAX_HTML, 422, 'The text is too long.');
            $request->merge(['description' => RichText::toPlain($html)]);
        }

        $rules = $this->rules() + ['id' => ['required', 'integer']];
        if ($this->defaultImage() !== null) {
            $rules['image'] = ImageStore::RULES;
        }
        $input = $request->validate($rules);

        $isNew = (int) $input['id'] === -1;
        $item = $isNew ? $this->newItem() : $this->find($input['id']);

        $this->fill($item, $input);
        if ($html !== null) {
            $item->description_html = $html;
        }
        $item->date = $this->context->now();
        if ($isNew && $this->startsAsDraft()) {
            $item->draft = true;
        }
        if ($this->defaultImage() !== null) {
            $item->imageUrl = $this->images->storeOr($request->file('image'), $item->imageUrl ?: $this->defaultImage());
        }

        // A draft is neither announced (badge, push) nor visible to workers until it is published.
        $announce = $isNew && ! $this->isDraft($item);

        DB::transaction(function () use ($item, $isNew, $announce) {
            $item->save();
            if ($isNew) {
                $this->created($item);
                if ($announce) {
                    $this->badges->published($this->badgeCounter(), $item->factory_id, $item->departments);
                }
            }
        });

        if ($announce && ($screen = $this->pushScreen())) {
            $this->push->pushNotification($screen, $item);
        }

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    /**
     * The list as an Excel file, narrowed by the same filters and search as the table, built in the background. The
     * ids of the rows the list shows are recorded now; the worker writes the file from them (contentExport()).
     */
    public function export(Request $request): JsonResponse|RedirectResponse
    {
        $query = $this->filtered($request);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '' && $this->searchable() !== []) {
            $query->where(function (Builder $q) use ($search) {
                foreach ($this->searchable() as $column) {
                    $q->orWhere($column, 'LIKE', '%'.addcslashes($search, '%_\\').'%');
                }
            });
        }

        $max = (int) config('tasks.export.max_rows');
        $ids = $query->orderByDesc('id')->limit($max + 1)->pluck('id')->all();

        return $this->tasks->export(
            $request, 'content.export.'.$this->exportFileName(), $this->exportHeading(),
            $this->exportFileName().'-'.now()->format('Y-m-d').'.xlsx',
            ContentExport::class,
            ['controller' => static::class, 'ids' => array_slice($ids, 0, $max), 'platform' => $this->context->isPlatform()],
            count($ids),
        );
    }

    /**
     * The spreadsheet of these items, built by a queue worker (ContentExport::fromPayload). The ids were already
     * limited to the person's factory and filters, so no request or signed-in user is needed here.
     *
     * @param  array<int, int>  $ids
     */
    public function contentExport(array $ids, bool $platform): ContentExport
    {
        $columns = $this->exportColumns();
        if ($platform) {
            $factories = Factory::query()->pluck('name', 'id');
            $columns = ['Factory' => fn (Model $item) => $factories[$item->factory_id] ?? 'All factories'] + $columns;
        }

        return new ContentExport(($this->model())::query(), $this->exportHeading(), $columns, $ids);
    }

    /** @return array<string, callable> spreadsheet heading => fn (Model): value */
    abstract protected function exportColumns(): array;

    abstract protected function exportHeading(): string;

    abstract protected function exportFileName(): string;

    /** "Production,       Finishing" as "Production, Finishing" (the stored separator is a comma and spaces). */
    protected function departmentList(Model $item): string
    {
        return implode(', ', array_filter(array_map('trim', explode(',', (string) $item->departments)), fn ($name) => $name !== ''));
    }

    protected function published(Model $item): ?string
    {
        return $item->date ? substr((string) $item->date, 0, 16) : null;
    }

    /** Does this kind of content have an author to filter by? (Satisfaction surveys do not.) */
    protected function hasAuthor(): bool
    {
        return true;
    }

    /**
     * The current context's items narrowed by the filter bar: author (contains), department (exactly), publish
     * date range (days in the factory's time zone, which is how `date` is stored) and, by kind, category or status.
     */
    protected function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'author' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,live,ended'],
        ]);

        $query = $this->query()
            ->when($this->hasAuthor() ? ($filters['author'] ?? null) : null, fn (Builder $q, string $author) => $q->where('author', 'like', '%'.addcslashes($author, '%_\\').'%'))
            ->when($filters['department'] ?? null, function (Builder $q, string $department) {
                // The stored list is comma separated with irregular spaces, so match whole names, not parts.
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $department);

                return $q->whereRaw(
                    "CONCAT(',', REGEXP_REPLACE(TRIM(departments), '[[:space:]]*,[[:space:]]*', ','), ',') LIKE ?",
                    ['%,'.$escaped.',%'],
                );
            })
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $day) => $q->where('date', '>=', $day.' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $day) => $q->where('date', '<=', $day.' 23:59:59'));

        $this->applyFilters($query, $filters);

        return $query;
    }

    /** Filters particular to one kind of content (tips: category, quizzes and surveys: status). */
    protected function applyFilters(Builder $query, array $filters): void {}

    /** Draft, live or ended (past its end date); only meaningful for content that has drafts and an end date. */
    protected function filterByStatus(Builder $query, ?string $status): void
    {
        if ($status === null) {
            return;
        }
        $now = Carbon::parse($this->context->now())->format('Y-m-d H:i:s');

        match ($status) {
            'draft' => $query->where('draft', true),
            'live' => $query->where('draft', false)->where(fn (Builder $q) => $q->whereNull('endDate')->orWhere('endDate', '>=', $now)),
            'ended' => $query->where('draft', false)->whereNotNull('endDate')->where('endDate', '<', $now),
        };
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->find($id));
    }

    /**
     * Make a draft live: it gets its publish time (when the app starts showing it), raises the audience's
     * unread badge and is pushed to them, exactly once. A draft needs at least one question.
     */
    public function publish(int $id): JsonResponse
    {
        abort_unless($this->startsAsDraft(), 404);

        $item = null;
        $published = DB::transaction(function () use ($id, &$item) {
            // Locked, so two clicks (or two admins) cannot publish, and announce, the same draft twice.
            $item = $this->query()->lockForUpdate()->findOrFail($id);
            if (! $this->isDraft($item)) {
                return false;
            }
            if ($this->questionCount($item) === 0) {
                throw ValidationException::withMessages(['draft' => 'Add at least one question before publishing.']);
            }

            $item->draft = false;
            $item->date = $this->context->now();
            $item->save();
            $this->badges->published($this->badgeCounter(), $item->factory_id, $item->departments);

            return true;
        });

        if ($published && ($screen = $this->pushScreen())) {
            $this->push->pushNotification($screen, $item);
        }

        return response()->json($published ? 'Published' : 'Already live');
    }

    public function destroy(int $id): Response
    {
        $item = $this->find($id);

        DB::transaction(function () use ($item) {
            $this->deleting($item);
            $item->delete();
            // A draft was never announced, so there is no badge to lower.
            if (! $this->isDraft($item)) {
                $this->badges->withdrawn($this->badgeCounter(), $item->factory_id, $item->departments);
            }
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
        return $this->model()::query()->where('factory_id', $this->context->id())
            ->when($this->startsAsDraft(), fn (Builder $query) => $query->where('draft', false))
            ->latest()->first();
    }

    protected function countInFactory(): int
    {
        return $this->model()::query()->where('factory_id', $this->context->id())->count();
    }
}
