<?php

namespace App\Http\Controllers\Content;

use App\Exports\TrainingExport;
use App\Http\Controllers\Controller;
use App\Models\Happiness;
use App\Models\Notice;
use App\Models\Survey;
use App\Models\Tips;
use App\Models\Training;
use App\Support\Tenancy\FactoryContext;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

    public function __invoke(FactoryContext $context, int $id, string $type, string $heading, string $fileName): BinaryFileResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        [$model, $permission] = self::TYPES[$type];
        abort_unless(request()->user()->can($permission), 403);

        $item = $context->scope($model::query())->findOrFail($id);

        return Excel::download(
            new TrainingExport((int) $item->factory_id, $item->id, $type, $heading),
            (str($fileName)->slug('_')->limit(80, '')->value() ?: 'attendees').'.xlsx',
        );
    }
}
