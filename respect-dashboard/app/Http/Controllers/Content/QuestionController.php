<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Concerns\DeletesInBulk;
use App\Http\Controllers\Controller;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Questions of a quiz or a satisfaction survey. Access follows the parent:
 * a question can only be read or changed when its quiz/survey belongs to the
 * current factory context.
 */
abstract class QuestionController extends Controller
{
    use DeletesInBulk;

    /** Most questions saved in one go. */
    public const MAX_BATCH = 50;

    public function __construct(protected readonly FactoryContext $context) {}

    /** @return class-string<Model> the quiz/survey model */
    abstract protected function parentModel(): string;

    /** @return class-string<Model> the question model */
    abstract protected function model(): string;

    /** Column on the question that points to its parent. */
    abstract protected function parentKey(): string;

    /** Request field carrying the parent id. */
    abstract protected function parentField(): string;

    abstract protected function view(): string;

    /** View variable carrying the parent id. */
    abstract protected function viewParentVariable(): string;

    /** @return array<int, string> option columns */
    abstract protected function options(): array;

    protected function extraRules(): array
    {
        return [];
    }

    protected function fillExtra(Model $question, array $input): void {}

    /** Called for each question about to be created in a batch; throw a ValidationException to refuse. */
    protected function checkNew(array $question, int $index): void {}

    /** Called before an existing question is changed; throw a ValidationException to refuse. */
    protected function checkUpdate(Model $question, array $input): void {}

    protected function row(Model $question): array
    {
        return $question->only(['id', 'questions', ...$this->options()]);
    }

    public function page(int $parent): View
    {
        $item = $this->findParent($parent);

        return view($this->view(), [
            $this->viewParentVariable() => $parent,
            'parentItem' => $item,
            'locked' => $this->parentLocked($item),
            'totalUser' => $this->model()::query()->where($this->parentKey(), $parent)->count(),
            'verified' => 0,
            'notVerified' => 0,
            'userDuplicates' => 0,
        ]);
    }

    /** DataTables rows of one quiz/survey. */
    public function show(Request $request, int $parent): JsonResponse
    {
        $this->findParent($parent);

        return DataTable::of($this->model()::query()->where($this->parentKey(), $parent))
            ->sortable(['sl' => 'id', 'questions', ...$this->options()])
            ->searchable(['id', 'questions', ...$this->options()])
            ->transform(fn (Model $question) => $this->row($question))
            ->respond($request);
    }

    public function store(Request $request): JsonResponse
    {
        $optionRules = [];
        foreach ($this->options() as $index => $option) {
            $optionRules[$option] = [$index < 2 ? 'required' : 'nullable', 'string', 'max:255'];
        }

        $input = $request->validate([
            'id' => ['required', 'integer'],
            'question' => ['required', 'string', 'max:1000'],
            $this->parentField() => ['required', 'integer'],
        ] + $optionRules + $this->extraRules());

        $this->findEditableParent($input[$this->parentField()]);

        $isNew = (int) $input['id'] === -1;
        $class = $this->model();
        $question = $isNew ? new $class : $this->find($input['id']);
        if (! $isNew) {
            $this->checkUpdate($question, $input);
        }

        $question->questions = $input['question'];
        foreach ($this->options() as $option) {
            $question->{$option} = $input[$option] ?? null;
        }
        $question->{$this->parentKey()} = $input[$this->parentField()];
        $this->fillExtra($question, $input);
        $question->save();

        return response()->json($isNew ? 'Created' : 'Updated');
    }

    /**
     * Several new questions at once (the panel's "Add another question"). Every question is checked first and they
     * are saved together, so a mistake in one leaves nothing behind.
     */
    public function storeMany(Request $request): JsonResponse
    {
        $rules = [
            $this->parentField() => ['required', 'integer'],
            'questions' => ['required', 'array', 'min:1', 'max:'.self::MAX_BATCH],
            'questions.*' => ['array'],
            'questions.*.question' => ['required', 'string', 'max:1000'],
        ];
        foreach ($this->options() as $index => $option) {
            $rules['questions.*.'.$option] = [$index < 2 ? 'required' : 'nullable', 'string', 'max:255'];
        }
        foreach ($this->extraRules() as $field => $fieldRules) {
            $rules['questions.*.'.$field] = $fieldRules;
        }

        $input = $request->validate($rules);
        $parentId = $input[$this->parentField()];
        $this->findEditableParent($parentId);

        $questions = array_values($input['questions']);
        foreach ($questions as $index => $data) {
            $this->checkNew($data, $index);
        }

        DB::transaction(function () use ($questions, $parentId) {
            $class = $this->model();
            foreach ($questions as $data) {
                $question = new $class;
                $question->questions = $data['question'];
                foreach ($this->options() as $option) {
                    $question->{$option} = $data[$option] ?? null;
                }
                $question->{$this->parentKey()} = $parentId;
                $this->fillExtra($question, $data);
                $question->save();
            }
        });

        return response()->json(['created' => count($questions)]);
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->find($id));
    }

    public function destroy(int $id): Response
    {
        $question = $this->find($id);
        $this->findEditableParent($question->{$this->parentKey()});
        $question->delete();

        return response()->noContent();
    }

    /** Is the quiz/survey one a super admin posted, which a factory's own admins may only read? */
    protected function parentLocked(Model $parent): bool
    {
        return (bool) ($parent->by_platform ?? false) && ! $this->context->canAccessAll();
    }

    /** The quiz/survey, for changing its questions. */
    protected function findEditableParent(int|string $id): Model
    {
        $parent = $this->findParent($id);
        abort_if($this->parentLocked($parent), 403, 'This was sent by the Super Admin. Only a super admin can change its questions.');

        return $parent;
    }

    protected function findParent(int|string $id): Model
    {
        return $this->context->scopeContent($this->parentModel()::query())->findOrFail($id);
    }

    /** A question whose quiz/survey belongs to the current context. */
    protected function find(int|string $id): Model
    {
        $parentIds = $this->context->scopeContent($this->parentModel()::query())->select('id')->toBase();

        return $this->model()::query()->whereIn($this->parentKey(), $parentIds)->findOrFail($id);
    }
}
