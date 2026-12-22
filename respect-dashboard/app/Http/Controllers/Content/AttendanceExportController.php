<?php

namespace App\Http\Controllers\Content;

use App\Exports\TrainingExport;
use App\Http\Controllers\Controller;
use App\Models\Happiness;
use App\Models\Notice;
use App\Models\Survey;
use App\Models\Tips;
use App\Models\Training;
use App\Services\Tasks\TaskLauncher;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The "Attendees" download offered on every content list. */
class AttendanceExportController extends Controller
{
    /** type in the URL => [model, permission needed to see it] */
    private const TYPES = [
        'notice' => [Notice::class, 'notices.view'],
        'tips' => [Tips::class, 'tips.view'],
        'training' => [Training::class, 'trainings.view'],
        'quiz' => [Survey::class, 'quizzes.view'],
        'happiness' => [Happiness::class, 'surveys.view'],
    ];

    public function __invoke(Request $request, FactoryContext $context, TaskLauncher $tasks, int $id, string $type, string $heading, string $fileName): JsonResponse|RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        [$model, $permission] = self::TYPES[$type];
        abort_unless(request()->user()->can($permission), 403);

        $item = $context->scopeContent($model::query())->findOrFail($id);

        // An item sent to several factories (or to everyone) has the people of all of them as attendees; inside one
        // factory, only that factory's.
        $audience = null;
        if ($item->isTargeted() || (int) $item->factory_id === 0) {
            $audience = $context->isPlatform()
                ? $item->audience()
                : collect($item->audience())->filter(fn ($entry) => $entry['factory_id'] === 0 || $entry['factory_id'] === $context->id())
                    ->map(fn ($entry) => $entry['factory_id'] === 0 ? ['factory_id' => $context->id(), 'departments' => null, 'all' => true] : $entry)->values()->all();
        }

        return $tasks->export(
            $request, 'attendees.export', $heading,
            (str($fileName)->slug('_')->limit(80, '')->value() ?: 'attendees').'.xlsx',
            TrainingExport::class,
            ['factory_id' => (int) $item->factory_id, 'content_id' => $item->id, 'type' => $type, 'heading' => $heading, 'audience' => $audience],
            TrainingExport::countFor((int) $item->factory_id, $audience),
        );
    }
}
