<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Support\Collection;

/** The platform-wide user list (people of every factory) as the list shows it, for the search that was typed. */
class PlatformUsersExport extends TitledSheetExport
{
    /** @param  array<int, int>  $ids  the people the list showed, in its order */
    public function __construct(private readonly array $ids) {}

    public static function fromPayload(array $args): static
    {
        return new static(array_map('intval', $args['ids']));
    }

    public function collection(): Collection
    {
        $people = $this->loadByIds(User::query()->with(['role', 'factory:id,name']), $this->ids);
        $this->beginWriting($people->count());

        return $people;
    }

    protected function sheetHeading(): string
    {
        return 'Users';
    }

    protected function columns(): array
    {
        return ['Name', 'Email', 'Phone', 'Role', 'Factory', 'Verified'];
    }

    protected function values(mixed $user): array
    {
        return [$user->name, $user->email, $user->phone, $user->role?->name, $user->factory?->name, $user->email_verified_at ? 'Yes' : 'No'];
    }
}
