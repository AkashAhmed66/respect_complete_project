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

    public static function fromPayload(array $args): static
    {
        return new static((int) $args['factory_id'], (int) $args['content_id'], (string) $args['type'], (string) $args['heading']);
    }

    /** How many people the file will hold. */
    public static function countFor(int $factoryId): int
    {
        return User::query()->factoryMembers()->where('factory_id', $factoryId)->count();
    }

    public function collection(): Collection
    {
        $members = fn () => User::query()->factoryMembers()->where('factory_id', $this->factoryId);

        $users = $this->loadByIds(User::query(), $members()->orderBy('id')->pluck('id')->all());

        // Who has seen or answered it: read in SQL against the factory's people, not by listing their ids.
        $attended = (match ($this->type) {
            'quiz' => SurveyResponse::query()->where('survey_id', $this->contentId),
            'happiness' => HappyResponses::query()->where('survey_id', $this->contentId),
            default => NotificationQueue::query()->where('type', $this->type)->where('not_id', $this->contentId),
        })->whereIn('user_id', $members()->select('id'))->distinct()->pluck('user_id')->flip();

        foreach ($users as $user) {
            $user->status = $attended->has($user->id) ? 'Yes' : 'No';
        }
        $this->beginWriting($users->count());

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
