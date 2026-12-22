<?php

namespace App\Exports;

use App\Models\HappyResponses;
use App\Models\NotificationQueue;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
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
        /** Who the item went to when that is not one whole factory (HasAudience::audience()). */
        private readonly ?array $audience = null,
    ) {}

    public static function fromPayload(array $args): static
    {
        return new static((int) $args['factory_id'], (int) $args['content_id'], (string) $args['type'], (string) $args['heading'], $args['audience'] ?? null);
    }

    /** How many people the file will hold. */
    public static function countFor(int $factoryId, ?array $audience = null): int
    {
        return self::membersOf($factoryId, $audience)->count();
    }

    /** The people an item went to: a whole factory, or the listed factories and departments. */
    private static function membersOf(int $factoryId, ?array $audience): Builder
    {
        $members = User::query()->factoryMembers();
        if ($audience === null) {
            return $members->where('factory_id', $factoryId);
        }

        return $members->where(function (Builder $any) use ($audience) {
            $any->whereRaw('1 = 0');
            foreach ($audience as $entry) {
                $any->orWhere(function (Builder $one) use ($entry) {
                    if ((int) $entry['factory_id'] === 0) {
                        $one->where('factory_id', '>', 0);

                        return;
                    }
                    $one->where('factory_id', $entry['factory_id']);
                    if (! ($entry['all'] ?? false)) {
                        $names = array_values(array_filter(array_map('trim', explode(',', (string) ($entry['departments'] ?? '')))));
                        $names === [] ? $one->whereRaw('1 = 0') : $one->whereIn('department', $names);
                    }
                });
            }
        });
    }

    public function collection(): Collection
    {
        $members = fn () => self::membersOf($this->factoryId, $this->audience);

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
