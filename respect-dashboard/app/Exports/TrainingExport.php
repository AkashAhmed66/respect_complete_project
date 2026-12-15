<?php

namespace App\Exports;

use App\Models\HappyResponses;
use App\Models\NotificationQueue;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * "Attendees" of one published item: every person of the factory, with
 * Yes/No for whether they saw it (notice, tips, training) or answered it
 * (quiz, happiness).
 */
class TrainingExport extends TitledSheetExport
{
    public function __construct(
        private readonly int $factoryId,
        private readonly int $contentId,
        private readonly string $type,
        private readonly string $heading,
    ) {}

    public function collection(): Collection
    {
        $users = User::query()->factoryMembers()->where('factory_id', $this->factoryId)->orderBy('id')->get();

        $attended = (match ($this->type) {
            'quiz' => SurveyResponse::query()->where('survey_id', $this->contentId),
            'happiness' => HappyResponses::query()->where('survey_id', $this->contentId),
            default => NotificationQueue::query()->where('type', $this->type)->where('not_id', $this->contentId),
        })->whereIn('user_id', $users->pluck('id'))->distinct()->pluck('user_id')->flip();

        foreach ($users as $user) {
            $user->status = $attended->has($user->id) ? 'Yes' : 'No';
        }

        return $users;
    }

    protected function sheetHeading(): string
    {
        return $this->heading;
    }

    protected function columns(): array
    {
        return ['Name', 'Email', 'Phone', 'Factory Name', 'Designation', 'Company Id', 'Department', 'Gender', 'Status'];
    }

    protected function values(mixed $user): array
    {
        return [$user->name, $user->email, $user->phone, $user->factory_name, $user->designation, $user->companyId, $user->department, $user->gender, $user->status];
    }
}
